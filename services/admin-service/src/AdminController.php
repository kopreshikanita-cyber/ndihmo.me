<?php

final class AdminController
{
    private AuditLog $audit;

    private const SERVICES = ['auth', 'user', 'help-request', 'donation', 'distribution'];

    public function __construct(AuditLog $audit)
    {
        $this->audit = $audit;
    }

    private function admin(Request $r): array
    {
        return ServiceAuth::requireUser($r, ['admin']);
    }

    public function dashboard(Request $r): void
    {
        $this->admin($r);
        $stats = $this->collectStats();
        $pending = $this->safe(fn () => ServiceClient::data('help-request', 'GET', '/internal/requests', null, ['status' => 'pending']), []);
        $pendingVerifications = $this->safe(fn () => ServiceClient::data('user', 'GET', '/internal/verifications', null, ['status' => 'pending']), []);
        $pendingDonations = $this->safe(fn () => ServiceClient::data('donation', 'GET', '/internal/donations', null, ['status' => 'pledged']), []);

        Response::success([
            'stats'                 => $stats,
            'pending_requests'      => array_slice($pending, 0, 5),
            'pending_verifications' => array_slice($pendingVerifications, 0, 5),
            'pending_donations'     => array_slice($pendingDonations, 0, 5),
            'unread_messages'       => $this->audit->unreadCount(),
        ]);
    }

    public function reports(Request $r): void
    {
        $this->admin($r);
        $s = $this->collectStats();
        $req = $s['requests'] ?? [];
        $total = (int) ($req['total'] ?? 0);
        $fulfilled = (int) ($req['by_status']['fulfilled'] ?? 0);
        Response::success([
            'generated_at'     => date('c'),
            'stats'            => $s,
            'fulfillment_rate' => $total ? round($fulfilled * 100 / $total, 1) : 0,
        ]);
    }

    private function collectStats(): array
    {
        $map = ['auth' => 'accounts', 'user' => 'users', 'help-request' => 'requests', 'donation' => 'donations', 'distribution' => 'distributions'];
        $out = ['unavailable' => []];
        foreach ($map as $service => $key) {
            try {
                $out[$key] = ServiceClient::data($service, 'GET', '/internal/stats');
            } catch (ApiException $e) {
                $out[$key] = null;
                $out['unavailable'][] = $service;
            }
        }
        return $out;
    }

    public function servicesHealth(Request $r): void
    {
        $this->admin($r);
        $result = [];
        foreach (array_merge(self::SERVICES, ['admin']) as $service) {
            $start = microtime(true);
            try {
                $res = ServiceClient::call($service, 'GET', '/health');
                $result[] = [
                    'service' => $service, 'url' => ServiceClient::url($service),
                    'status' => $res['body']['data']['status'] ?? 'unknown',
                    'database' => $res['body']['data']['database'] ?? null,
                    'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                ];
            } catch (ApiException $e) {
                $result[] = ['service' => $service, 'url' => ServiceClient::url($service), 'status' => 'down', 'error' => $e->getMessage(), 'latency_ms' => null];
            }
        }
        Response::success($result);
    }


    public function users(Request $r): void
    {
        $this->admin($r);
        $accounts = ServiceClient::data('auth', 'GET', '/internal/accounts', null, array_filter(['role' => $r->queryParam('role'), 'status' => $r->queryParam('status')]));
        $profiles = ServiceClient::data('user', 'GET', '/internal/users');
        $byId = array_column($profiles, null, 'id');
        $q = mb_strtolower((string) $r->queryParam('q', ''));

        $list = [];
        foreach ($accounts as $a) {
            $p = $byId[$a['id']] ?? [];
            $row = [
                'id' => (int) $a['id'], 'email' => $a['email'], 'role' => $a['role'], 'status' => $a['status'],
                'last_login_at' => $a['last_login_at'], 'created_at' => $a['created_at'],
                'full_name' => $p['full_name'] ?? '—', 'phone' => $p['phone'] ?? '', 'city' => $p['city'] ?? '',
                'verification_status' => $p['verification_status'] ?? null,
            ];
            if ($q !== '' && mb_strpos(mb_strtolower($row['full_name'] . ' ' . $row['email'] . ' ' . $row['city']), $q) === false) {
                continue;
            }
            $list[] = $row;
        }
        Response::success($list);
    }

    public function userDetail(Request $r): void
    {
        $this->admin($r);
        $id = $r->intParam('id');
        $profile = ServiceClient::data('user', 'GET', '/internal/users/' . $id);
        $activity = [];
        if ($profile['role'] === 'requester') {
            $activity['requests'] = $this->safe(fn () => ServiceClient::data('help-request', 'GET', '/internal/requests', null, ['user_id' => $id]), []);
        } elseif ($profile['role'] === 'donor') {
            $activity['donations'] = $this->safe(fn () => ServiceClient::data('donation', 'GET', '/internal/donations', null, ['donor_id' => $id]), []);
        }
        Response::success(['profile' => $profile, 'activity' => $activity]);
    }

    public function userStatus(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        if ($id === $admin['id']) {
            throw new ApiException('Nuk mund ta ndryshoni statusin e llogarisë suaj.', 422);
        }
        $data = ServiceClient::data('auth', 'PUT', "/internal/accounts/$id/status", ['status' => $r->input('status')]);
        $this->audit->record($admin, $data['status'] === 'blocked' ? 'user.block' : 'user.activate', 'user', $id);
        Response::success($data, $data['status'] === 'blocked' ? 'Përdoruesi u bllokua.' : 'Përdoruesi u aktivizua.');
    }

    public function userRole(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        if ($id === $admin['id']) {
            throw new ApiException('Nuk mund ta ndryshoni rolin tuaj.', 422);
        }
        $role = (string) $r->input('role', '');
        $data = ServiceClient::data('auth', 'PUT', "/internal/accounts/$id/role", ['role' => $role]);
        ServiceClient::data('user', 'PUT', "/internal/users/$id/role", ['role' => $role]);
        $this->audit->record($admin, 'user.role', 'user', $id, ['role' => $role]);
        Response::success($data, 'Roli u ndryshua.');
    }


    public function verifications(Request $r): void
    {
        $this->admin($r);
        Response::success(ServiceClient::data('user', 'GET', '/internal/verifications', null, array_filter(['status' => $r->queryParam('status')])));
    }

    public function reviewVerification(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        $data = ServiceClient::data('user', 'PUT', "/internal/verifications/$id", [
            'status' => $r->input('status'), 'note' => $r->input('note'), 'admin_id' => $admin['id'],
        ]);
        $this->audit->record($admin, 'verification.' . $data['status'], 'verification', $id, ['user_id' => $data['user_id'], 'note' => $r->input('note')]);
        Response::success($data, $data['status'] === 'approved' ? 'Personi u verifikua me sukses.' : 'Verifikimi u refuzua.');
    }

    public function requests(Request $r): void
    {
        $this->admin($r);
        $items = ServiceClient::data('help-request', 'GET', '/internal/requests', null, array_filter([
            'status' => $r->queryParam('status'), 'category' => $r->queryParam('category'),
            'q' => $r->queryParam('q'), 'urgency' => $r->queryParam('urgency'),
        ]));
        $profiles = array_column($this->safe(fn () => ServiceClient::data('user', 'GET', '/internal/users', null, ['role' => 'requester']), []), null, 'id');
        foreach ($items as &$item) {
            $item['verification_status'] = $profiles[$item['user_id']]['verification_status'] ?? null;
        }
        Response::success($items);
    }

    public function requestDetail(Request $r): void
    {
        $this->admin($r);
        $id = $r->intParam('id');
        $request = ServiceClient::data('help-request', 'GET', '/internal/requests/' . $id);
        $request['requester'] = $this->safe(fn () => ServiceClient::data('user', 'GET', '/internal/users/' . $request['user_id']), null);
        $request['donations'] = $this->safe(fn () => ServiceClient::data('donation', 'GET', '/internal/donations', null, ['request_id' => $id]), []);
        $request['distributions'] = $this->safe(fn () => ServiceClient::data('distribution', 'GET', '/internal/distributions', null, ['request_id' => $id]), []);
        Response::success($request);
    }

    public function requestStatus(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        $data = ServiceClient::data('help-request', 'PUT', "/internal/requests/$id/status", [
            'status' => $r->input('status'), 'note' => $r->input('note'),
            'changed_by' => $admin['id'], 'changed_by_role' => 'admin',
        ]);
        $this->audit->record($admin, 'request.' . $data['status'], 'request', $id, ['note' => $r->input('note')]);
        Response::success($data, 'Statusi i kërkesës u ndryshua.');
    }

    public function donations(Request $r): void
    {
        $this->admin($r);
        Response::success(ServiceClient::data('donation', 'GET', '/internal/donations', null, array_filter([
            'status' => $r->queryParam('status'), 'type' => $r->queryParam('type'),
            'q' => $r->queryParam('q'), 'request_id' => $r->queryParam('request_id'),
        ])));
    }

    public function donationStatus(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        $data = ServiceClient::data('donation', 'PUT', "/internal/donations/$id/status", [
            'status' => $r->input('status'), 'note' => $r->input('note'),
            'changed_by' => $admin['id'], 'changed_by_role' => 'admin',
        ]);
        $this->audit->record($admin, 'donation.' . $data['status'], 'donation', $id, ['note' => $r->input('note')]);
        Response::success($data, 'Statusi i donacionit u ndryshua.');
    }

   
    public function distributions(Request $r): void
    {
        $this->admin($r);
        Response::success(ServiceClient::data('distribution', 'GET', '/internal/distributions', null, array_filter([
            'status' => $r->queryParam('status'), 'q' => $r->queryParam('q'), 'request_id' => $r->queryParam('request_id'),
        ])));
    }

    public function createDistribution(Request $r): void
    {
        $admin = $this->admin($r);
        $body = $r->body;
        $body['created_by'] = $admin['id'];
        $data = ServiceClient::data('distribution', 'POST', '/internal/distributions', $body);
        $this->audit->record($admin, 'distribution.create', 'distribution', (int) $data['id'], ['request_id' => $data['request_id']]);
        Response::created($data, 'Shpërndarja u planifikua me sukses.');
    }

    public function distributionStatus(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        $res = ServiceClient::call('distribution', 'PUT', "/internal/distributions/$id/status", [
            'status' => $r->input('status'), 'note' => $r->input('note'), 'changed_by' => $admin['id'],
            'mark_request_fulfilled' => $r->input('mark_request_fulfilled', '1'),
        ]);
        if ($res['status'] >= 400) {
            throw new ApiException($res['body']['message'] ?? 'Gabim.', $res['status'], (array) ($res['body']['errors'] ?? []));
        }
        $this->audit->record($admin, 'distribution.' . $res['body']['data']['status'], 'distribution', $id, ['note' => $r->input('note')]);
        Response::success($res['body']['data'], $res['body']['message']);
    }

    public function auditLog(Request $r): void
    {
        $this->admin($r);
        Response::success($this->audit->latest());
    }

    public function messages(Request $r): void
    {
        $this->admin($r);
        Response::success($this->audit->messages($r->queryParam('status')));
    }

    public function markMessageRead(Request $r): void
    {
        $admin = $this->admin($r);
        $id = $r->intParam('id');
        if (!$this->audit->markRead($id)) {
            throw new ApiException('Mesazhi nuk u gjet.', 404);
        }
        $this->audit->record($admin, 'message.read', 'message', $id);
        Response::success(['id' => $id], 'Mesazhi u shënua si i lexuar.');
    }

    public function contact(Request $r): void
    {
        if (trim((string) $r->input('website', '')) !== '') {
            Response::success(null, 'Mesazhi u dërgua.'); // honeypot kundër spam-it
        }
        $data = Validator::validate($r->body, [
            'name'    => 'required|min:3|max:120',
            'email'   => 'required|email|max:150',
            'phone'   => 'phone',
            'subject' => 'required|min:3|max:150',
            'message' => 'required|min:10|max:3000',
        ], ['name' => 'Emri', 'email' => 'Email-i', 'phone' => 'Telefoni', 'subject' => 'Tema', 'message' => 'Mesazhi']);
        $data['ip'] = mb_substr((string) ($r->header('x-forwarded-for') ?? ''), 0, 45);
        $id = $this->audit->saveMessage($data);
        Response::created(['id' => $id], 'Faleminderit! Mesazhi juaj u dërgua. Do t\'ju kontaktojmë së shpejti.');
    }

    private function safe(callable $fn, $fallback)
    {
        try {
            return $fn();
        } catch (ApiException $e) {
            return $fallback;
        }
    }
}
