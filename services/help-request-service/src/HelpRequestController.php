<?php

final class HelpRequestController
{
    /** Fushat private që nuk dalin kurrë te vizitorët e tjerë. */
    private const PRIVATE_FIELDS = ['user_id', 'address', 'contact_phone', 'admin_note', 'reviewed_by', 'reviewed_at', 'updated_at'];

    private HelpRequestRepository $repo;

    public function __construct(HelpRequestRepository $repo)
    {
        $this->repo = $repo;
    }

    // ---------- Endpoint-et publike ----------

    public function categories(Request $r): void
    {
        Response::success($this->repo->categories());
    }

    public function publicStats(Request $r): void
    {
        $s = $this->repo->stats();
        $active = $s['by_status']['approved'] + $s['by_status']['in_progress'];
        $stats = [
            'active_requests'    => $active,
            'fulfilled_requests' => $s['by_status']['fulfilled'],
            'people_helped'      => $s['people_helped'],
            'cities'             => $s['cities'],
            'donations'          => 0,
            'donors'             => 0,
        ];
        try {
            $d = ServiceClient::data('donation', 'GET', '/internal/stats');
            $stats['donations'] = (int) ($d['total'] ?? 0) - (int) ($d['by_status']['cancelled'] ?? 0);
            $stats['donors'] = (int) ($d['unique_donors'] ?? 0);
        } catch (ApiException $e) {
            // Statistikat e donacioneve nuk janë kritike për faqen kryesore.
        }
        Response::success($stats);
    }

    public function index(Request $r): void
    {
        $perPage = min(MAX_PER_PAGE, max(1, (int) ($r->queryParam('per_page') ?: DEFAULT_PER_PAGE)));
        $page = max(1, (int) ($r->queryParam('page') ?: 1));
        $result = $this->repo->search([
            'statuses' => PUBLIC_REQUEST_STATUSES,
            'category' => $r->queryParam('category'), 'q' => $r->queryParam('q'), 'city' => $r->queryParam('city'),
            'urgency'  => $r->queryParam('urgency'), 'sort' => $r->queryParam('sort'),
        ], $page, $perPage);

        Response::success([
            'items' => array_map([$this, 'publicView'], $result['items']),
            'total' => $result['total'],
            'page'  => $page,
            'pages' => max(1, (int) ceil($result['total'] / $perPage)),
        ]);
    }

    public function show(Request $r): void
    {
        $user = ServiceAuth::user($r);
        $request = $this->requireRequest($r->intParam('id'));
        $isOwner = $user !== null && (int) $request['user_id'] === $user['id'];
        $isAdmin = $user !== null && $user['role'] === 'admin';

        $visible = in_array($request['status'], array_merge(PUBLIC_REQUEST_STATUSES, ['fulfilled']), true);
        if (!$visible && !$isOwner && !$isAdmin) {
            throw new ApiException('Kërkesa nuk u gjet.', 404);
        }

        $out = ($isOwner || $isAdmin) ? $request : $this->publicView($request);
        $out['is_owner'] = $isOwner;
        if ($isOwner || $isAdmin) {
            $out['history'] = $this->repo->getHistory((int) $request['id']);
        }
        try {
            $out['donation_summary'] = ServiceClient::data('donation', 'GET', '/requests/' . (int) $request['id'] . '/summary');
        } catch (ApiException $e) {
            $out['donation_summary'] = ['donations' => 0, 'donors' => 0, 'financial_total' => 0, 'material_count' => 0];
        }
        Response::success($out);
    }

    public function mine(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester']);
        Response::success($this->repo->byUser($user['id']));
    }

    public function create(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester']);
        $data = $this->validateContent($r->body);

        if ($this->repo->countByUser($user['id'], 'pending') >= MAX_PENDING_PER_USER) {
            throw new ApiException('Keni tashmë ' . MAX_PENDING_PER_USER . ' kërkesa në shqyrtim. Prisni që të shqyrtohen para se të dërgoni të reja.', 429);
        }

        $profile = ServiceClient::data('user', 'GET', '/internal/users/' . $user['id']);
        $data['user_id'] = $user['id'];
        $data['requester_name'] = $profile['full_name'];
        $data['requester_verified'] = $profile['verification_status'] === 'verified' ? 1 : 0;

        $id = $this->repo->create($data);
        Response::created($this->repo->find($id), 'Kërkesa u dërgua. Kryqi i Kuq do ta shqyrtojë dhe do ta publikojë pas aprovimit.');
    }

    public function update(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester']);
        $request = $this->requireOwned($r->intParam('id'), $user['id']);
        if (!in_array($request['status'], ['pending', 'rejected'], true)) {
            throw new ApiException('Kjo kërkesë nuk mund të ndryshohet më.', 422);
        }
        $data = $this->validateContent($r->body);
        $data['requester_name'] = $request['requester_name'];
        $this->repo->updateContent((int) $request['id'], $data, $request['status'], $user['id']);
        Response::success($this->repo->find((int) $request['id']),
            $request['status'] === 'rejected' ? 'Kërkesa u ridërgua për shqyrtim.' : 'Ndryshimet u ruajtën.');
    }

    public function cancel(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester']);
        $request = $this->requireOwned($r->intParam('id'), $user['id']);
        if (in_array($request['status'], ['fulfilled', 'closed'], true)) {
            throw new ApiException('Kjo kërkesë është tashmë e mbyllur.', 422);
        }
        $this->repo->changeStatus((int) $request['id'], $request['status'], 'closed', 'Mbyllur nga përdoruesi.', $user['id'], 'requester');
        Response::success($this->repo->find((int) $request['id']), 'Kërkesa u mbyll.');
    }

    // ---------- Endpoint-et e brendshme ----------

    public function internalList(Request $r): void
    {
        $result = $this->repo->search([
            'status' => $r->queryParam('status'), 'category' => $r->queryParam('category'), 'q' => $r->queryParam('q'),
            'urgency' => $r->queryParam('urgency'), 'user_id' => $r->queryParam('user_id'), 'city' => $r->queryParam('city'),
        ]);
        Response::success($result['items']);
    }

    public function internalShow(Request $r): void
    {
        $request = $this->requireRequest($r->intParam('id'));
        $request['history'] = $this->repo->getHistory((int) $request['id']);
        Response::success($request);
    }

    public function internalStatus(Request $r): void
    {
        $request = $this->requireRequest($r->intParam('id'));
        $data = Validator::validate($r->body, [
            'status'          => 'required|in:' . implode(',', REQUEST_STATUSES),
            'note'            => 'max:500',
            'only_if'         => 'in:' . implode(',', REQUEST_STATUSES),
            'changed_by'      => 'required|integer',
            'changed_by_role' => 'required|in:requester,donor,admin,system',
        ], ['status' => 'Statusi', 'note' => 'Shënimi']);

        // "only_if": ndryshimi bëhet vetëm nëse kërkesa është ende në atë status (p.sh. donacioni i parë e kalon nga approved në in_progress).
        if ($data['only_if'] !== null && $request['status'] !== $data['only_if']) {
            Response::success($request, 'Statusi nuk u ndryshua.');
        }
        if ($request['status'] === $data['status']) {
            Response::success($request, 'Statusi është i njëjtë.');
        }
        if (!in_array($data['status'], REQUEST_TRANSITIONS[$request['status']], true)) {
            throw new ApiException(sprintf('Kalimi nga "%s" në "%s" nuk lejohet.', $request['status'], $data['status']), 422);
        }
        if ($data['status'] === 'rejected' && $data['note'] === null) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['note' => 'Shënoni arsyen e refuzimit.']);
        }

        $this->repo->changeStatus((int) $request['id'], $request['status'], $data['status'], $data['note'], (int) $data['changed_by'], $data['changed_by_role']);
        Response::success($this->repo->find((int) $request['id']), 'Statusi i kërkesës u përditësua.');
    }

    public function internalVerified(Request $r): void
    {
        $userId = $r->intParam('id');
        $data = Validator::validate($r->body, ['verified' => 'required|in:0,1,true,false']);
        $flag = in_array($data['verified'], ['1', 'true'], true) ? 1 : 0;
        Response::success(['user_id' => $userId, 'updated' => $this->repo->setVerifiedForUser($userId, $flag)], 'Shenja e verifikimit u përditësua.');
    }

    public function stats(Request $r): void
    {
        Response::success($this->repo->stats());
    }

    // ---------- Ndihmëse ----------

    private function validateContent(array $body): array
    {
        $data = Validator::validate($body, [
            'category_id'    => 'required|integer|minval:1',
            'title'          => 'required|min:5|max:150',
            'description'    => 'required|min:20|max:3000',
            'quantity'       => 'max:150',
            'amount_needed'  => 'numeric|minval:1|maxval:50000',
            'urgency'        => 'required|in:' . implode(',', REQUEST_URGENCIES),
            'city'           => 'required|min:2|max:80',
            'address'        => 'required|min:3|max:200',
            'household_size' => 'required|integer|minval:1|maxval:30',
            'contact_phone'  => 'required|phone',
        ], [
            'category_id' => 'Kategoria', 'title' => 'Titulli', 'description' => 'Përshkrimi', 'quantity' => 'Sasia',
            'amount_needed' => 'Shuma e nevojshme', 'urgency' => 'Urgjenca', 'city' => 'Qyteti', 'address' => 'Adresa',
            'household_size' => 'Anëtarët e familjes', 'contact_phone' => 'Telefoni',
        ]);

        $category = $this->repo->findCategory((int) $data['category_id']);
        if (!$category) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['category_id' => 'Kategoria nuk ekziston.']);
        }
        if ($category['slug'] === 'financiare') {
            if ($data['amount_needed'] === null) {
                throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['amount_needed' => 'Shënoni shumën që ju nevojitet.']);
            }
            $data['quantity'] = null;
        } else {
            $data['amount_needed'] = null;
        }
        return [
            'category_id'    => (int) $data['category_id'],
            'title'          => $data['title'],
            'description'    => $data['description'],
            'quantity'       => $data['quantity'],
            'amount_needed'  => $data['amount_needed'] !== null ? round((float) $data['amount_needed'], 2) : null,
            'urgency'        => $data['urgency'],
            'city'           => $data['city'],
            'address'        => $data['address'],
            'household_size' => (int) $data['household_size'],
            'contact_phone'  => $data['contact_phone'],
        ];
    }

    private function requireRequest(int $id): array
    {
        $request = $this->repo->find($id);
        if (!$request) {
            throw new ApiException('Kërkesa nuk u gjet.', 404);
        }
        return $request;
    }

    private function requireOwned(int $id, int $userId): array
    {
        $request = $this->requireRequest($id);
        if ((int) $request['user_id'] !== $userId) {
            throw new ApiException('Nuk keni qasje në këtë kërkesë.', 403);
        }
        return $request;
    }

    private function publicView(array $request): array
    {
        return array_diff_key($request, array_flip(self::PRIVATE_FIELDS));
    }
}
