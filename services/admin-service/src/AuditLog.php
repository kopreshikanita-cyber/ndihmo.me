<?php

final class AuditLog
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function record(array $admin, string $action, string $targetType, ?int $targetId, array $details = []): void
    {
        $st = $this->db->prepare('INSERT INTO audit_log (admin_id, admin_email, action, target_type, target_id, details) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$admin['id'], $admin['email'] ?: null, $action, $targetType, $targetId, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null]);
    }

    public function latest(int $limit = 200): array
    {
        $st = $this->db->prepare('SELECT * FROM audit_log ORDER BY id DESC LIMIT ?');
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return array_map(function ($row) {
            $row['details'] = $row['details'] ? json_decode($row['details'], true) : null;
            return $row;
        }, $st->fetchAll());
    }

    public function saveMessage(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO contact_messages (name, email, phone, subject, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$d['name'], $d['email'], $d['phone'], $d['subject'], $d['message'], $d['ip']]);
        return (int) $this->db->lastInsertId();
    }

    public function messages(?string $status): array
    {
        $sql = 'SELECT * FROM contact_messages';
        $args = [];
        if ($status === 'unread') {
            $sql .= ' WHERE is_read = 0';
        }
        $st = $this->db->prepare($sql . ' ORDER BY created_at DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function markRead(int $id): bool
    {
        $exists = $this->db->prepare('SELECT 1 FROM contact_messages WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            return false;
        }
        $this->db->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
        return true;
    }

    public function unreadCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    }
}
