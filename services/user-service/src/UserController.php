<?php

final class UserController
{
    private UserRepository $repo;

    public function __construct(UserRepository $repo)
    {
        $this->repo = $repo;
    }

    // ---------- Endpoint-et publike (kërkojnë përdorues të kyçur) ----------

    public function profile(Request $r): void
    {
        $user = ServiceAuth::requireUser($r);
        Response::success($this->profileData($this->requireUser($user['id'])));
    }

    public function updateProfile(Request $r): void
    {
        $user = ServiceAuth::requireUser($r);
        $current = $this->requireUser($user['id']);
        $data = Validator::validate($r->body, [
            'full_name'       => 'required|min:3|max:120',
            'phone'           => 'required|phone',
            'city'            => 'required|min:2|max:80',
            'address'         => 'max:200',
            'personal_number' => 'max:20',
            'birth_date'      => 'date',
            'household_size'  => 'integer|minval:1|maxval:30',
            'bio'             => 'max:500',
        ], [
            'full_name' => 'Emri i plotë', 'phone' => 'Telefoni', 'city' => 'Qyteti', 'address' => 'Adresa',
            'personal_number' => 'Numri personal', 'birth_date' => 'Data e lindjes', 'household_size' => 'Anëtarët e familjes', 'bio' => 'Rreth meje',
        ]);
        if ($data['birth_date'] !== null && $data['birth_date'] > date('Y-m-d', strtotime('-16 years'))) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['birth_date' => 'Data e lindjes nuk është e vlefshme.']);
        }
        // Fushat që mungojnë fare në kërkesë mbeten siç janë; fushat e dërguara bosh pastrohen.
        foreach (['address', 'personal_number', 'birth_date', 'bio', 'household_size'] as $field) {
            if (!array_key_exists($field, $r->body)) {
                $data[$field] = $current[$field];
            }
        }
        $data['household_size'] = $data['household_size'] !== null ? (int) $data['household_size'] : null;
        $this->repo->updateProfile($user['id'], $data);
        Response::success($this->profileData($this->requireUser($user['id'])), 'Profili u përditësua me sukses.');
    }

    public function submitVerification(Request $r): void
    {
        $user = ServiceAuth::requireUser($r, ['requester']);
        $profile = $this->requireUser($user['id']);
        if ($profile['verification_status'] === 'verified') {
            throw new ApiException('Llogaria juaj është tashmë e verifikuar.', 422);
        }
        if ($profile['verification_status'] === 'pending') {
            throw new ApiException('Kërkesa juaj për verifikim është tashmë në shqyrtim.', 422);
        }
        $data = Validator::validate($r->body, [
            'document_type'   => 'required|in:leternjoftim,pasaporte,leje_vozitjeje',
            'document_number' => 'required|min:5|max:30',
            'household_size'  => 'required|integer|minval:1|maxval:30',
            'monthly_income'  => 'required|numeric|minval:0|maxval:100000',
            'social_status'   => 'required|in:asistence_sociale,i_papune,pensionist,familje_njeprinderore,person_me_aftesi_te_kufizuara,tjeter',
            'notes'           => 'max:1000',
        ], [
            'document_type' => 'Lloji i dokumentit', 'document_number' => 'Numri i dokumentit', 'household_size' => 'Anëtarët e familjes',
            'monthly_income' => 'Të ardhurat mujore', 'social_status' => 'Statusi social', 'notes' => 'Shënimet',
        ]);
        $data['household_size'] = (int) $data['household_size'];
        $data['monthly_income'] = round((float) $data['monthly_income'], 2);

        $id = $this->repo->createVerification($user['id'], $data);
        $this->repo->setVerificationStatus($user['id'], 'pending');
        Response::created($this->repo->findVerification($id), 'Kërkesa për verifikim u dërgua. Kryqi i Kuq do ta shqyrtojë së shpejti.');
    }

    // ---------- Endpoint-et e brendshme (shërbim → shërbim) ----------

    public function internalCreate(Request $r): void
    {
        $data = Validator::validate($r->body, [
            'id'        => 'required|integer|minval:1',
            'full_name' => 'required|min:3|max:120',
            'email'     => 'required|email|max:150',
            'phone'     => 'phone',
            'city'      => 'required|min:2|max:80',
            'role'      => 'required|in:requester,donor,admin',
        ], ['id' => 'ID', 'full_name' => 'Emri i plotë', 'email' => 'Email-i', 'phone' => 'Telefoni', 'city' => 'Qyteti', 'role' => 'Roli']);
        $data['id'] = (int) $data['id'];
        $data['email'] = mb_strtolower($data['email']);

        if ($this->repo->find($data['id'])) {
            throw new ApiException('Ky profil ekziston tashmë.', 409);
        }
        try {
            $this->repo->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ApiException('Të dhënat e dërguara nuk janë valide.', 409, ['email' => 'Ky email është i regjistruar tashmë.']);
            }
            throw $e;
        }
        Response::created($this->profileData($this->requireUser($data['id'])), 'Profili u krijua.');
    }

    public function internalShow(Request $r): void
    {
        Response::success($this->profileData($this->requireUser($r->intParam('id'))));
    }

    public function internalList(Request $r): void
    {
        Response::success($this->repo->search([
            'role' => $r->queryParam('role'), 'verification_status' => $r->queryParam('verification_status'),
            'city' => $r->queryParam('city'), 'q' => $r->queryParam('q'),
        ]));
    }

    public function internalRole(Request $r): void
    {
        $id = $r->intParam('id');
        $this->requireUser($id);
        $data = Validator::validate($r->body, ['role' => 'required|in:requester,donor,admin'], ['role' => 'Roli']);
        $this->repo->updateRole($id, $data['role']);
        Response::success($this->requireUser($id), 'Roli u përditësua.');
    }

    public function internalVerifications(Request $r): void
    {
        Response::success($this->repo->listVerifications($r->queryParam('status')));
    }

    public function internalReviewVerification(Request $r): void
    {
        $id = $r->intParam('id');
        $verification = $this->repo->findVerification($id);
        if (!$verification) {
            throw new ApiException('Kërkesa për verifikim nuk u gjet.', 404);
        }
        $data = Validator::validate($r->body, [
            'status'   => 'required|in:' . implode(',', VERIFICATION_REVIEW_STATUSES),
            'note'     => 'max:500',
            'admin_id' => 'required|integer',
        ], ['status' => 'Vendimi', 'note' => 'Shënimi']);
        if ($verification['status'] !== 'pending') {
            throw new ApiException('Kjo kërkesë për verifikim është shqyrtuar tashmë.', 422);
        }
        if ($data['status'] === 'rejected' && $data['note'] === null) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['note' => 'Shënoni arsyen e refuzimit.']);
        }

        $this->repo->reviewVerification($id, $data['status'], $data['note'], (int) $data['admin_id']);
        $this->repo->setVerificationStatus((int) $verification['user_id'], $data['status'] === 'approved' ? 'verified' : 'rejected');
        if ($data['status'] === 'approved') {
            $this->repo->updateHousehold((int) $verification['user_id'], (int) $verification['household_size']);
        }

        // Kërkesat ekzistuese të personit marrin shenjën "i verifikuar" (nëse help-request-service është aktiv).
        try {
            ServiceClient::data('help-request', 'PUT', '/internal/users/' . $verification['user_id'] . '/verified', [
                'verified' => $data['status'] === 'approved' ? 1 : 0,
            ]);
        } catch (ApiException $e) {
            error_log('[user-service] sinkronizimi i verifikimit dështoi: ' . $e->getMessage());
        }

        Response::success($this->repo->findVerification($id), 'Verifikimi u përditësua.');
    }

    public function stats(Request $r): void
    {
        Response::success($this->repo->stats());
    }

    // ---------- Ndihmëse ----------

    private function requireUser(int $id): array
    {
        $user = $this->repo->find($id);
        if (!$user) {
            throw new ApiException('Profili nuk u gjet.', 404);
        }
        return $user;
    }

    private function profileData(array $user): array
    {
        $user['household_size'] = $user['household_size'] !== null ? (int) $user['household_size'] : null;
        $user['verification'] = $user['role'] === 'requester' ? $this->repo->latestVerification((int) $user['id']) : null;
        return $user;
    }
}
