<?php

final class TokenService
{
    public static function issue(array $account): array
    {
        $now = time();
        $payload = [
            'iss'   => 'ndihmo.me',
            'sub'   => (int) $account['id'],
            'email' => $account['email'],
            'role'  => $account['role'],
            'iat'   => $now,
            'exp'   => $now + TOKEN_TTL,
            'jti'   => bin2hex(random_bytes(16)),
        ];
        $header = self::b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = self::b64(json_encode($payload));
        $signature = self::b64(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
        return ['token' => "$header.$body.$signature", 'expires_at' => date('c', $payload['exp'])];
    }

    public static function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new ApiException('Token i pavlefshëm.', 401);
        }
        [$header, $body, $signature] = $parts;
        $expected = self::b64(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
        if (!hash_equals($expected, $signature)) {
            throw new ApiException('Nënshkrimi i token-it nuk është valid.', 401);
        }
        $payload = json_decode(self::unb64($body), true);
        if (!is_array($payload) || !isset($payload['sub'], $payload['exp'], $payload['jti'])) {
            throw new ApiException('Token i pavlefshëm.', 401);
        }
        if ($payload['exp'] < time()) {
            throw new ApiException('Sesioni ka skaduar. Ju lutem kyçuni përsëri.', 401);
        }
        return $payload;
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function unb64(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
    }
}
