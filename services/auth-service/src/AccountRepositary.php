<?php

final class AccountRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->db->prepare('SELECT * FROM accounts WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM accounts WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(string $email, string $hash, string $role): int
    {
        $st = $this->db->prepare('INSERT INTO accounts (email, password_hash, role) VALUES (?, ?, ?)');
        $st->execute([$email, $hash, $role]);
        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM accounts WHERE id = ?')->execute([$id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->prepare('UPDATE accounts SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->db->prepare('UPDATE accounts SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function updateField(int $id, string $field, string $value): void
    {
        if (!in_array($field, ['status', 'role'], true)) {
            throw new LogicException('Fushë e palejuar.');
        }
        $this->db->prepare("UPDATE accounts SET $field = ? WHERE id = ?")->execute([$value, $id]);
    }

    public function all(array $filters): array
    {
        $sql = 'SELECT id, email, role, status, last_login_at, created_at FROM accounts WHERE 1=1';
        $args = [];
        if (!empty($filters['role'])) {
            $sql .= ' AND role = ?';
            $args[] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND status = ?';
            $args[] = $filters['status'];
        }
        $st = $this->db->prepare($sql . ' ORDER BY created_at DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function stats(): array
    {
        $rows = $this->db->query("SELECT role, status, COUNT(*) AS total FROM accounts GROUP BY role, status")->fetchAll();
        $out = ['total' => 0, 'by_role' => ['requester' => 0, 'donor' => 0, 'admin' => 0], 'blocked' => 0];
        foreach ($rows as $r) {
            $out['total'] += (int) $r['total'];
            $out['by_role'][$r['role']] += (int) $r['total'];
            if ($r['status'] === 'blocked') {
                $out['blocked'] += (int) $r['total'];
            }
        }
        $out['new_last_30_days'] = (int) $this->db->query("SELECT COUNT(*) FROM accounts WHERE created_at >= NOW() - INTERVAL 30 DAY")->fetchColumn();
        return $out;
    }

    public function revoke(string $jti, int $accountId, int $expiresAt): void
    {
        $st = $this->db->prepare('INSERT IGNORE INTO revoked_tokens (jti, account_id, expires_at) VALUES (?, ?, FROM_UNIXTIME(?))');
        $st->execute([$jti, $accountId, $expiresAt]);
        $this->db->exec('DELETE FROM revoked_tokens WHERE expires_at < NOW()');
    }

    public function isRevoked(string $jti): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM revoked_tokens WHERE jti = ?');
        $st->execute([$jti]);
        return (bool) $st->fetchColumn();
    }

    public function recentFailures(string $email): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND attempted_at >= NOW() - INTERVAL ? MINUTE');
        $st->execute([$email, LOGIN_LOCK_MINUTES]);
        return (int) $st->fetchColumn();
    }

    public function logAttempt(string $email, bool $success, string $ip): void
    {
        $st = $this->db->prepare('INSERT INTO login_attempts (email, success, ip_address) VALUES (?, ?, ?)');
        $st->execute([$email, $success ? 1 : 0, mb_substr($ip, 0, 45)]);
        if ($success) {
            $this->db->prepare('DELETE FROM login_attempts WHERE email = ? AND success = 0')->execute([$email]);
        }
    }
}
