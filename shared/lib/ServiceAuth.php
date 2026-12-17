<?php

final class ServiceAuth
{
    public const ROLES = ['requester', 'donor', 'admin'];

    public static function requireServiceKey(Request $request): void
    {
        $key = $request->header('x-service-key') ?? '';
        if (!hash_equals(SERVICE_KEY, $key)) {
            throw new ApiException('Qasje e paautorizuar: ky shërbim pranon vetëm kërkesa nga API Gateway ose nga shërbimet e brendshme.', 401);
        }
    }

    public static function user(Request $request): ?array
    {
        $id = $request->header('x-user-id');
        $role = $request->header('x-user-role');
        if ($id === null || !ctype_digit($id) || !in_array($role, self::ROLES, true)) {
            return null;
        }
        return ['id' => (int) $id, 'role' => $role, 'email' => $request->header('x-user-email') ?? ''];
    }
    
    public static function requireUser(Request $request, array $roles = []): array
    {
        $user = self::user($request);
        if ($user === null) {
            throw new ApiException('Duhet të jeni të kyçur për këtë veprim.', 401);
        }
        if ($roles && !in_array($user['role'], $roles, true)) {
            throw new ApiException('Nuk keni të drejtë qasjeje për këtë veprim.', 403);
        }
        return $user;
    }
}
