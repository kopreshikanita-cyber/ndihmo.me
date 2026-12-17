<?php

final class DistributionController
{
    private DistributionRepository $repo;

    public function __construct(DistributionRepository $repo)
    {
        $this->repo = $repo;
    }

    public function trackRequest(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester', 'admin']);
        $request = ServiceClient::data('help-request', 'GET', '/internal/requests/' . $r->intParam('id'));
        if ($user['role'] !== 'admin' && (int) $request['user_id'] !== $user['id']) {
            throw new ApiException('Nuk keni qasje në këtë kërkesë.', 403);
        }
        $items = $this->repo->search(['request_id' => $request['id']]);
        foreach ($items as &$item) {
            $item['logs'] = $this->repo->logs((int) $item['id']);
        }
        Response::success(['request_status' => $request['status'], 'distributions' => $items]);
    }

    public function trackDonation(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['donor', 'admin']);
        $donation = ServiceClient::data('donation', 'GET', '/internal/donations/' . $r->intParam('id'));
        if ($user['role'] !== 'admin' && (int) $donation['donor_id'] !== $user['id']) {
            throw new ApiException('Nuk keni qasje në këtë donacion.', 403);
        }
        $items = $this->repo->search(['donation_id' => $donation['id']]);
        foreach ($items as &$item) {
            $item['logs'] = $this->repo->logs((int) $item['id']);
            unset($item['volunteer_phone']);
        }
        Response::success([
            'donation_status' => $donation['status'],
            'donation_history' => $donation['history'] ?? [],
            'distributions' => $items,
        ]);
    }

    public function internalList(Request $r): void
    {
        Response::success($this->repo->search([
            'status' => $r->queryParam('status'), 'request_id' => $r->queryParam('request_id'),
            'donation_id' => $r->queryParam('donation_id'), 'q' => $r->queryParam('q'),
        ]));
    }

    public function internalShow(Request $r): void
    {
        $item = $this->requireDistribution($r->intParam('id'));
        $item['logs'] = $this->repo->logs((int) $item['id']);
        Response::success($item);
    }

    public function create(Request $r): void
    {
        $data = Validator::validate($r->body, [
            'request_id'      => 'required|integer|minval:1',
            'donation_id'     => 'integer|minval:1',
            'scheduled_date'  => 'required|date|future_or_today',
            'location'        => 'max:200',
            'volunteer_name'  => 'required|min:3|max:120',
            'volunteer_phone' => 'phone',
            'notes'           => 'max:1000',
            'created_by'      => 'required|integer',
        ], [
            'request_id' => 'Kërkesa', 'donation_id' => 'Donacioni', 'scheduled_date' => 'Data e shpërndarjes',
            'location' => 'Vendndodhja', 'volunteer_name' => 'Vullnetari / ekipi', 'volunteer_phone' => 'Telefoni i vullnetarit', 'notes' => 'Shënimet',
        ]);

        $request = ServiceClient::data('help-request', 'GET', '/internal/requests/' . (int) $data['request_id']);
        if (!in_array($request['status'], ['approved', 'in_progress'], true)) {
            throw new ApiException('Shpërndarja mund të planifikohet vetëm për kërkesa të aprovuara ose në realizim.', 422);
        }
        
        if ($data['donation_id']) {
            $donation = ServiceClient::data('donation', 'GET', '/internal/donations/' . (int) $data['donation_id']);
            if ((int) $donation['request_id'] !== (int) $request['id']) {
                throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['donation_id' => 'Donacioni nuk i përket kësaj kërkese.']);
            }
            if (!in_array($donation['status'], ['confirmed', 'received'], true)) {
                throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['donation_id' => 'Donacioni duhet të jetë i konfirmuar ose i pranuar.']);
            }
        }

        $id = $this->repo->create([
            'request_id'       => (int) $request['id'],
            'request_title'    => $request['title'],
            'beneficiary_name' => $request['requester_name'],
            'city'             => $request['city'],
            'donation_id'      => $data['donation_id'] ? (int) $data['donation_id'] : null,
            'scheduled_date'   => $data['scheduled_date'],
            'location'         => $data['location'] ?: $request['address'],
            'volunteer_name'   => $data['volunteer_name'],
            'volunteer_phone'  => $data['volunteer_phone'],
            'notes'            => $data['notes'],
            'created_by'       => (int) $data['created_by'],
        ]);

        ServiceClient::data('help-request', 'PUT', '/internal/requests/' . $request['id'] . '/status', [
            'status' => 'in_progress', 'only_if' => 'approved', 'note' => 'U planifikua shpërndarja e ndihmës.',
            'changed_by' => (int) $data['created_by'], 'changed_by_role' => 'admin',
        ]);

        Response::created($this->repo->find($id), 'Shpërndarja u planifikua me sukses.');
    }

    public function updateStatus(Request $r): void
    {
        $item = $this->requireDistribution($r->intParam('id'));
        $data = Validator::validate($r->body, [
            'status'                 => 'required|in:' . implode(',', DISTRIBUTION_STATUSES),
            'note'                   => 'max:500',
            'changed_by'             => 'required|integer',
            'mark_request_fulfilled' => 'in:0,1,true,false',
        ], ['status' => 'Statusi', 'note' => 'Shënimi']);

        if (in_array($item['status'], ['delivered', 'failed'], true)) {
            throw new ApiException('Kjo shpërndarje është përmbyllur dhe nuk mund të ndryshohet.', 422);
        }
        if ($item['status'] === $data['status']) {
            Response::success($item, 'Statusi është i njëjtë.');
        }
        $this->repo->changeStatus((int) $item['id'], $data['status'], $data['note'], (int) $data['changed_by']);

        $sync = [];
        if ($data['status'] === 'delivered') {
            // Donation Service: donacioni shënohet "i shpërndarë".
            if ($item['donation_id']) {
                ServiceClient::data('donation', 'PUT', '/internal/donations/' . $item['donation_id'] . '/status', [
                    'status' => 'distributed', 'note' => 'Ndihma iu dorëzua përfituesit.',
                    'changed_by' => (int) $data['changed_by'], 'changed_by_role' => 'system',
                ]);
                $sync[] = 'donacioni u shënua i shpërndarë';
            }
            
            if (!in_array($data['mark_request_fulfilled'], ['0', 'false'], true)) {
                ServiceClient::data('help-request', 'PUT', '/internal/requests/' . $item['request_id'] . '/status', [
                    'status' => 'fulfilled', 'note' => 'Ndihma u dorëzua me sukses.',
                    'changed_by' => (int) $data['changed_by'], 'changed_by_role' => 'system',
                ]);
                $sync[] = 'kërkesa u shënua e përmbushur';
            }
        }
        $updated = $this->repo->find((int) $item['id']);
        $updated['synced'] = $sync;
        Response::success($updated, 'Statusi i shpërndarjes u përditësua' . ($sync ? ' (' . implode(', ', $sync) . ').' : '.'));
    }

    /** GET /internal/stats */
    public function stats(Request $r): void
    {
        Response::success($this->repo->stats());
    }

    private function requireDistribution(int $id): array
    {
        $item = $this->repo->find($id);
        if (!$item) {
            throw new ApiException('Shpërndarja nuk u gjet.', 404);
        }
        return $item;
    }
}
