<?php

final class DonationController
{
    private DonationRepository $repo;

    public function __construct(DonationRepository $repo)
    {
        $this->repo = $repo;
    }

    public function create(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['donor']);
        $data = Validator::validate($r->body, [
            'request_id'        => 'required|integer|minval:1',
            'type'              => 'required|in:material,financial',
            'amount'            => 'numeric|minval:1|maxval:50000',
            'items_description' => 'max:1000',
            'delivery_method'   => 'in:dropoff,pickup',
            'pickup_address'    => 'max:200',
            'message'           => 'max:500',
            'is_anonymous'      => 'in:0,1,true,false',
        ], [
            'request_id' => 'Kërkesa', 'type' => 'Lloji i donacionit', 'amount' => 'Shuma', 'items_description' => 'Përshkrimi i artikujve',
            'delivery_method' => 'Mënyra e dorëzimit', 'pickup_address' => 'Adresa për marrje', 'message' => 'Mesazhi',
        ]);
        $errors = [];
        if ($data['type'] === 'financial' && !$data['amount']) {
            $errors['amount'] = 'Shënoni shumën që dëshironi të dhuroni.';
        }
        if ($data['type'] === 'material') {
            if (!$data['items_description'] || mb_strlen($data['items_description']) < 5) {
                $errors['items_description'] = 'Përshkruani artikujt që do të dhuroni (së paku 5 karaktere).';
            }
            if (!$data['delivery_method']) {
                $errors['delivery_method'] = 'Zgjidhni mënyrën e dorëzimit.';
            } elseif ($data['delivery_method'] === 'pickup' && !$data['pickup_address']) {
                $errors['pickup_address'] = 'Shënoni adresën ku ekipi ynë t\'i marrë artikujt.';
            }
        }
        if ($errors) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, $errors);
        }

        $request = ServiceClient::data('help-request', 'GET', '/internal/requests/' . (int) $data['request_id']);
        if (!in_array($request['status'], ['approved', 'in_progress'], true)) {
            throw new ApiException('Kjo kërkesë nuk pranon më donacione.', 422);
        }
        $donor = ServiceClient::data('user', 'GET', '/internal/users/' . $user['id']);

        $id = $this->repo->create([
            'donor_id'          => $user['id'],
            'donor_name'        => $donor['full_name'],
            'request_id'        => (int) $request['id'],
            'request_title'     => $request['title'],
            'type'              => $data['type'],
            'amount'            => $data['type'] === 'financial' ? round((float) $data['amount'], 2) : null,
            'items_description' => $data['type'] === 'material' ? $data['items_description'] : null,
            'delivery_method'   => $data['type'] === 'material' ? $data['delivery_method'] : null,
            'pickup_address'    => $data['type'] === 'material' && $data['delivery_method'] === 'pickup' ? $data['pickup_address'] : null,
            'message'           => $data['message'],
            'is_anonymous'      => in_array($data['is_anonymous'], ['1', 'true'], true) ? 1 : 0,
        ]);

        ServiceClient::data('help-request', 'PUT', '/internal/requests/' . $request['id'] . '/status', [
            'status' => 'in_progress', 'only_if' => 'approved', 'note' => 'U regjistrua donacioni i parë.',
            'changed_by' => $user['id'], 'changed_by_role' => 'donor',
        ]);

        $donation = $this->repo->find($id);
        if ($donation['type'] === 'financial') {
            $donation['payment_instructions'] = BANK_INFO + ['reference' => 'DON-' . $id];
        }
        Response::created($donation, 'Faleminderit! Donacioni juaj u regjistrua dhe do të konfirmohet nga Kryqi i Kuq i Kosovës.');
    }

    public function mine(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['donor']);
        Response::success($this->repo->search(['donor_id' => $user['id']]));
    }

    public function show(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['donor', 'admin']);
        $donation = $this->requireDonation($r->intParam('id'));
        if ($user['role'] !== 'admin' && (int) $donation['donor_id'] !== $user['id']) {
            throw new ApiException('Nuk keni qasje në këtë donacion.', 403);
        }
        $donation['history'] = $this->repo->getHistory((int) $donation['id']);
        if ($donation['type'] === 'financial') {
            $donation['payment_instructions'] = BANK_INFO + ['reference' => 'DON-' . $donation['id']];
        }
        Response::success($donation);
    }

    public function cancel(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['donor']);
        $donation = $this->requireDonation($r->intParam('id'));
        if ((int) $donation['donor_id'] !== $user['id']) {
            throw new ApiException('Nuk keni qasje në këtë donacion.', 403);
        }
        if ($donation['status'] !== 'pledged') {
            throw new ApiException('Mund të anulohen vetëm donacionet që ende nuk janë konfirmuar.', 422);
        }
        $this->repo->changeStatus((int) $donation['id'], 'pledged', 'cancelled', 'Anuluar nga donatori.', $user['id'], 'donor');
        Response::success($this->repo->find((int) $donation['id']), 'Donacioni u anulua.');
    }

    public function summary(Request $r): void
    {
        Response::success($this->repo->summaryForRequest($r->intParam('id')));
    }

    public function internalList(Request $r): void
    {
        Response::success($this->repo->search([
            'status' => $r->queryParam('status'), 'type' => $r->queryParam('type'), 'q' => $r->queryParam('q'),
            'donor_id' => $r->queryParam('donor_id'), 'request_id' => $r->queryParam('request_id'),
        ]));
    }

    public function internalShow(Request $r): void
    {
        $donation = $this->requireDonation($r->intParam('id'));
        $donation['history'] = $this->repo->getHistory((int) $donation['id']);
        Response::success($donation);
    }

    public function internalStatus(Request $r): void
    {
        $donation = $this->requireDonation($r->intParam('id'));
        $data = Validator::validate($r->body, [
            'status'          => 'required|in:' . implode(',', DONATION_STATUSES),
            'note'            => 'max:500',
            'changed_by'      => 'required|integer',
            'changed_by_role' => 'required|in:admin,system',
        ], ['status' => 'Statusi', 'note' => 'Shënimi']);
        if ($donation['status'] === 'cancelled' && $data['status'] !== 'cancelled') {
            throw new ApiException('Një donacion i anuluar nuk mund të riaktivizohet.', 422);
        }
        if ($donation['status'] !== $data['status']) {
            $this->repo->changeStatus((int) $donation['id'], $donation['status'], $data['status'], $data['note'], (int) $data['changed_by'], $data['changed_by_role']);
        }
        Response::success($this->repo->find((int) $donation['id']), 'Statusi i donacionit u përditësua.');
    }

    public function internalSummary(Request $r): void
    {
        $this->summary($r);
    }

    public function stats(Request $r): void
    {
        Response::success($this->repo->stats());
    }

    private function requireDonation(int $id): array
    {
        $donation = $this->repo->find($id);
        if (!$donation) {
            throw new ApiException('Donacioni nuk u gjet.', 404);
        }
        return $donation;
    }
}
