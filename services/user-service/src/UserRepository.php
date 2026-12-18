<?php

final class UserRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): void
    {
        $st = $this->db->prepare('INSERT INTO users (id, full_name, email, phone, city, role, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            $d['id'], $d['full_name'], $d['email'], $d['phone'], $d['city'], $d['role'],
            $d['role'] === 'requester' ? 'unverified' : 'not_required',
        ]);
    }

    public function updateProfile(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE users SET full_name = ?, phone = ?, city = ?, address = ?, personal_number = ?,
                birth_date = ?, household_size = ?, bio = ? WHERE id = ?');
        $st->execute([$d['full_name'], $d['phone'], $d['city'], $d['address'], $d['personal_number'],
            $d['birth_date'], $d['household_size'], $d['bio'], $id]);
    }

    public function updateRole(int $id, string $role): void
    {
        $status = $role === 'requester' ? 'unverified' : 'not_required';
        // Kalimi në "requester" nuk prek një verifikim ekzistues; kalimi nga requester e pastron.
        $st = $this->db->prepare("UPDATE users SET role = ?,
                verification_status = CASE
                    WHEN ? = 'requester' AND verification_status IN ('verified','pending','rejected') THEN verification_status
                    ELSE ? END
                WHERE id = ?");
        $st->execute([$role, $role, $status, $id]);
    }

    public function updateHousehold(int $id, int $size): void
    {
        $this->db->prepare('UPDATE users SET household_size = ? WHERE id = ?')->execute([$size, $id]);
    }

    public function setVerificationStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE users SET verification_status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function search(array $f): array
    {
        $sql = 'SELECT * FROM users WHERE 1=1';
        $args = [];
        foreach (['role', 'verification_status', 'city'] as $field) {
            if (!empty($f[$field])) {
                $sql .= " AND $field = ?";
                $args[] = $f[$field];
            }
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (full_name LIKE ? OR email LIKE ? OR city LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($args, $like, $like, $like);
        }
        $st = $this->db->prepare($sql . ' ORDER BY created_at DESC, id DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function latestVerification(int $userId): ?array
    {
        $st = $this->db->prepare('SELECT * FROM verifications WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$userId]);
        return $st->fetch() ?: null;
    }

    public function createVerification(int $userId, array $d): int
    {
        $st = $this->db->prepare('INSERT INTO verifications (user_id, document_type, document_number, household_size, monthly_income, social_status, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$userId, $d['document_type'], $d['document_number'], $d['household_size'],
            $d['monthly_income'], $d['social_status'], $d['notes']]);
        return (int) $this->db->lastInsertId();
    }

    public function findVerification(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM verifications WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function listVerifications(?string $status): array
    {
        $sql = 'SELECT v.*, u.full_name, u.email, u.phone, u.city FROM verifications v JOIN users u ON u.id = v.user_id';
        $args = [];
        if ($status) {
            $sql .= ' WHERE v.status = ?';
            $args[] = $status;
        }
        $st = $this->db->prepare($sql . ' ORDER BY v.created_at DESC, v.id DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function reviewVerification(int $id, string $status, ?string $note, int $adminId): void
    {
        $st = $this->db->prepare('UPDATE verifications SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?');
        $st->execute([$status, $note, $adminId, $id]);
    }

    public function stats(): array
    {
        $byRole = array_fill_keys(['requester', 'donor', 'admin'], 0);
        foreach ($this->db->query('SELECT role, COUNT(*) t FROM users GROUP BY role') as $r) {
            $byRole[$r['role']] = (int) $r['t'];
        }
        $byVerification = array_fill_keys(['not_required', 'unverified', 'pending', 'verified', 'rejected'], 0);
        foreach ($this->db->query('SELECT verification_status s, COUNT(*) t FROM users GROUP BY verification_status') as $r) {
            $byVerification[$r['s']] = (int) $r['t'];
        }
        $byCity = $this->db->query('SELECT city, COUNT(*) AS total FROM users GROUP BY city ORDER BY total DESC LIMIT 10')->fetchAll();
        return [
            'total'                 => array_sum($byRole),
            'by_role'               => $byRole,
            'by_verification'       => $byVerification,
            'pending_verifications' => $byVerification['pending'],
            'by_city'               => $byCity,
        ];
    }
}
