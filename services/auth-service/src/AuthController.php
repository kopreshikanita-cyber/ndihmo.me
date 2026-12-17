<?php

final class AuthController
{
    private AccountRepository $accounts;

    public function __construct(AccountRepository $accounts)
    {
        $this->accounts = $accounts;
    }

    public function register(Request $r): void
    {
        $data = Validator::validate($r->body, [
            'full_name'        => 'required|min:3|max:120',
            'email'            => 'required|email|max:150',
            'password'         => 'required|min:8|max:72|password',
            'password_confirm' => 'required',
            'role'             => 'required|in:requester,donor',
            'phone'            => 'required|phone',
            'city'             => 'required|min:2|max:80',
        ], [
            'full_name' => 'Emri i plotë', 'email' => 'Email-i', 'password' => 'Fjalëkalimi',
            'password_confirm' => 'Konfirmimi i fjalëkalimit', 'role' => 'Roli', 'phone' => 'Telefoni', 'city' => 'Qyteti',
        ]);
        if ($data['password'] !== $data['password_confirm']) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['password_confirm' => 'Fjalëkalimet nuk përputhen.']);
        }
        $email = mb_strtolower($data['email']);
        if ($this->accounts->findByEmail($email)) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 409, ['email' => 'Ky email është i regjistruar tashmë.']);
        }

        $id = $this->accounts->create($email, password_hash($data['password'], PASSWORD_DEFAULT), $data['role']);

        try {
            ServiceClient::data('user', 'POST', '/internal/users', [
                'id'        => $id,
                'full_name' => $data['full_name'],
                'email'     => $email,
                'phone'     => $data['phone'],
                'city'      => $data['city'],
                'role'      => $data['role'],
            ]);
        } catch (ApiException $e) {
            $this->accounts->delete($id); 
            throw new ApiException('Regjistrimi dështoi: ' . $e->getMessage(), $e->getStatus(), $e->getErrors());
        }

        $account = $this->accounts->findById($id);
        $token = TokenService::issue($account);
        Response::created([
            'token'      => $token['token'],
            'expires_at' => $token['expires_at'],
            'user'       => ['id' => $id, 'email' => $email, 'role' => $account['role'], 'full_name' => $data['full_name']],
        ], 'Llogaria u krijua me sukses. Mirë se vini në ndihmo.me!');
    }

    public function login(Request $r): void
    {
        $data = Validator::validate($r->body, [
            'email'    => 'required|email',
            'password' => 'required',
        ], ['email' => 'Email-i', 'password' => 'Fjalëkalimi']);
        $email = mb_strtolower($data['email']);
        $ip = $r->header('x-forwarded-for') ?? ($_SERVER['REMOTE_ADDR'] ?? '');

        if ($this->accounts->recentFailures($email) >= MAX_LOGIN_ATTEMPTS) {
            throw new ApiException('Shumë tentime të dështuara. Provoni përsëri pas ' . LOGIN_LOCK_MINUTES . ' minutash.', 429);
        }

        $account = $this->accounts->findByEmail($email);
        if (!$account || !password_verify($data['password'], $account['password_hash'])) {
            $this->accounts->logAttempt($email, false, $ip);
            throw new ApiException('Email-i ose fjalëkalimi është i pasaktë.', 401);
        }
        if ($account['status'] === 'blocked') {
            throw new ApiException('Llogaria juaj është bllokuar. Kontaktoni administratorin.', 403);
        }
        if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
            $this->accounts->updatePassword((int) $account['id'], password_hash($data['password'], PASSWORD_DEFAULT));
        }
        $this->accounts->logAttempt($email, true, $ip);
        $this->accounts->touchLogin((int) $account['id']);

        $fullName = $email;
        try {
            $profile = ServiceClient::data('user', 'GET', '/internal/users/' . $account['id']);
            $fullName = $profile['full_name'] ?? $email;
        } catch (ApiException $e) {

        }

        $token = TokenService::issue($account);
        Response::success([
            'token'      => $token['token'],
            'expires_at' => $token['expires_at'],
            'user'       => ['id' => (int) $account['id'], 'email' => $account['email'], 'role' => $account['role'], 'full_name' => $fullName],
        ], 'U kyçët me sukses.');
    }

    public function logout(Request $r): void
    {
        $token = $r->bearerToken();
        if ($token) {
            try {
                $payload = TokenService::decode($token);
                $this->accounts->revoke($payload['jti'], (int) $payload['sub'], (int) $payload['exp']);
            } catch (ApiException $e) {

            }
        }
        Response::success(null, 'U çkyçët me sukses.');
    }

    public function verifyToken(Request $r): void
    {
        $token = (string) $r->input('token', '');
        $payload = TokenService::decode($token);
        if ($this->accounts->isRevoked($payload['jti'])) {
            throw new ApiException('Sesioni është mbyllur. Ju lutem kyçuni përsëri.', 401);
        }
        $account = $this->accounts->findById((int) $payload['sub']);
        if (!$account) {
            throw new ApiException('Llogaria nuk ekziston më.', 401);
        }
        if ($account['status'] === 'blocked') {
            throw new ApiException('Llogaria juaj është bllokuar.', 403);
        }
        Response::success(['id' => (int) $account['id'], 'email' => $account['email'], 'role' => $account['role']], 'Token valid.');
    }

    public function me(Request $r): void
    {
        $user = ServiceAuth::requireUser($r);
        $account = $this->accounts->findById($user['id']);
        if (!$account) {
            throw new ApiException('Llogaria nuk u gjet.', 404);
        }
        unset($account['password_hash']);
        Response::success($account);
    }

    public function changePassword(Request $r): void
    {
        $user = ServiceAuth::requireUser($r);
        $data = Validator::validate($r->body, [
            'current_password' => 'required',
            'new_password'     => 'required|min:8|max:72|password',
        ], ['current_password' => 'Fjalëkalimi aktual', 'new_password' => 'Fjalëkalimi i ri']);
        $account = $this->accounts->findById($user['id']);
        if (!$account || !password_verify($data['current_password'], $account['password_hash'])) {
            throw new ApiException('Të dhënat e dërguara nuk janë valide.', 422, ['current_password' => 'Fjalëkalimi aktual është i pasaktë.']);
        }
        $this->accounts->updatePassword($user['id'], password_hash($data['new_password'], PASSWORD_DEFAULT));
        Response::success(null, 'Fjalëkalimi u ndryshua me sukses.');
    }

    public function listAccounts(Request $r): void
    {
        Response::success($this->accounts->all([
            'role'   => $r->queryParam('role'),
            'status' => $r->queryParam('status'),
        ]));
    }

    public function updateStatus(Request $r): void
    {
        $id = $r->intParam('id');
        $data = Validator::validate($r->body, ['status' => 'required|in:active,blocked'], ['status' => 'Statusi']);
        $account = $this->requireAccount($id);
        if ($account['role'] === 'admin' && $data['status'] === 'blocked') {
            throw new ApiException('Llogaria e administratorit nuk mund të bllokohet.', 422);
        }
        $this->accounts->updateField($id, 'status', $data['status']);
        Response::success(['id' => $id, 'status' => $data['status']], 'Statusi i llogarisë u përditësua.');
    }

    public function updateRole(Request $r): void
    {
        $id = $r->intParam('id');
        $data = Validator::validate($r->body, ['role' => 'required|in:requester,donor,admin'], ['role' => 'Roli']);
        $this->requireAccount($id);
        $this->accounts->updateField($id, 'role', $data['role']);
        Response::success(['id' => $id, 'role' => $data['role']], 'Roli u përditësua.');
    }

    public function stats(Request $r): void
    {
        Response::success($this->accounts->stats());
    }

    private function requireAccount(int $id): array
    {
        $account = $this->accounts->findById($id);
        if (!$account) {
            throw new ApiException('Llogaria nuk u gjet.', 404);
        }
        return $account;
    }
}
