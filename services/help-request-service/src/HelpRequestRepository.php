<?php

final class HelpRequestRepository
{
    private const SELECT = 'SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
        FROM help_requests r JOIN categories c ON c.id = r.category_id';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function categories(): array
    {
        return $this->db->query("SELECT c.id, c.slug, c.name, c.description, c.icon,
                (SELECT COUNT(*) FROM help_requests r WHERE r.category_id = c.id AND r.status IN ('approved','in_progress')) AS active_requests
                FROM categories c ORDER BY c.sort_order, c.id")->fetchAll();
    }

    public function findCategory(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM categories WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE r.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO help_requests
            (user_id, requester_name, requester_verified, category_id, title, description, quantity, amount_needed, urgency, city, address, household_size, contact_phone)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$d['user_id'], $d['requester_name'], $d['requester_verified'], $d['category_id'], $d['title'], $d['description'],
            $d['quantity'], $d['amount_needed'], $d['urgency'], $d['city'], $d['address'], $d['household_size'], $d['contact_phone']]);
        $id = (int) $this->db->lastInsertId();
        $this->history($id, null, 'pending', 'Kërkesa u krijua.', (int) $d['user_id'], 'requester');
        return $id;
    }

    /** Përditëson përmbajtjen e kërkesës nga zotëruesi dhe e kthen në shqyrtim. */
    public function updateContent(int $id, array $d, string $oldStatus, int $userId): void
    {
        $st = $this->db->prepare("UPDATE help_requests SET category_id = ?, title = ?, description = ?, quantity = ?, amount_needed = ?,
                urgency = ?, city = ?, address = ?, household_size = ?, contact_phone = ?, requester_name = ?, status = 'pending',
                admin_note = NULL, reviewed_by = NULL, reviewed_at = NULL WHERE id = ?");
        $st->execute([$d['category_id'], $d['title'], $d['description'], $d['quantity'], $d['amount_needed'], $d['urgency'],
            $d['city'], $d['address'], $d['household_size'], $d['contact_phone'], $d['requester_name'], $id]);
        $this->history($id, $oldStatus, 'pending', $oldStatus === 'rejected' ? 'Kërkesa u ndryshua dhe u ridërgua për shqyrtim.' : 'Kërkesa u ndryshua nga përdoruesi.', $userId, 'requester');
    }

    public function changeStatus(int $id, string $old, string $new, ?string $note, int $by, string $role): void
    {
        $sql = 'UPDATE help_requests SET status = ?';
        $args = [$new];
        if ($role === 'admin' && in_array($new, ['approved', 'rejected'], true)) {
            $sql .= ', admin_note = ?, reviewed_by = ?, reviewed_at = NOW()';
            array_push($args, $new === 'rejected' ? $note : null, $by);
        }
        $args[] = $id;
        $this->db->prepare($sql . ' WHERE id = ?')->execute($args);
        $this->history($id, $old, $new, $note, $by, $role);
    }

    private function history(int $id, ?string $old, string $new, ?string $note, int $by, string $role): void
    {
        $st = $this->db->prepare('INSERT INTO request_status_history (request_id, old_status, new_status, note, changed_by, changed_by_role) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$id, $old, $new, $note, $by, $role]);
    }

    public function getHistory(int $id): array
    {
        $st = $this->db->prepare('SELECT * FROM request_status_history WHERE request_id = ? ORDER BY id');
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public function countByUser(int $userId, string $status): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM help_requests WHERE user_id = ? AND status = ?');
        $st->execute([$userId, $status]);
        return (int) $st->fetchColumn();
    }

    public function byUser(int $userId): array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public function setVerifiedForUser(int $userId, int $verified): int
    {
        $st = $this->db->prepare('UPDATE help_requests SET requester_verified = ? WHERE user_id = ?');
        $st->execute([$verified, $userId]);
        return $st->rowCount();
    }

    /**
     * Kërkim me filtra. Opsionet: statuses (array), page/per_page (nëse mungojnë kthen listën e plotë), sort.
     * Kthen ['items' => [...], 'total' => n].
     */
    public function search(array $f, ?int $page = null, int $perPage = DEFAULT_PER_PAGE): array
    {
        $where = ' WHERE 1=1';
        $args = [];
        if (!empty($f['statuses'])) {
            $where .= ' AND r.status IN (' . implode(',', array_fill(0, count($f['statuses']), '?')) . ')';
            array_push($args, ...$f['statuses']);
        }
        foreach (['status' => 'r.status', 'urgency' => 'r.urgency', 'city' => 'r.city'] as $key => $column) {
            if (!empty($f[$key])) {
                $where .= " AND $column = ?";
                $args[] = $f[$key];
            }
        }
        if (!empty($f['category'])) {
            $where .= ' AND c.slug = ?';
            $args[] = $f['category'];
        }
        if (!empty($f['user_id'])) {
            $where .= ' AND r.user_id = ?';
            $args[] = (int) $f['user_id'];
        }
        if (!empty($f['q'])) {
            $where .= ' AND (r.title LIKE ? OR r.description LIKE ? OR r.requester_name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($args, $like, $like, $like);
        }

        $order = ($f['sort'] ?? '') === 'urgent'
            ? " ORDER BY FIELD(r.urgency, 'high', 'medium', 'low'), r.created_at DESC, r.id DESC"
            : ' ORDER BY r.created_at DESC, r.id DESC';

        $count = $this->db->prepare('SELECT COUNT(*) FROM help_requests r JOIN categories c ON c.id = r.category_id' . $where);
        $count->execute($args);
        $total = (int) $count->fetchColumn();

        $sql = self::SELECT . $where . $order;
        if ($page !== null) {
            $sql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) (max(1, $page) - 1) * (int) $perPage;
        }
        $st = $this->db->prepare($sql);
        $st->execute($args);
        return ['items' => $st->fetchAll(), 'total' => $total];
    }

    public function stats(): array
    {
        $byStatus = array_fill_keys(REQUEST_STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) t FROM help_requests GROUP BY status') as $r) {
            $byStatus[$r['status']] = (int) $r['t'];
        }
        $people = (int) $this->db->query("SELECT COALESCE(SUM(household_size), 0) FROM help_requests WHERE status = 'fulfilled'")->fetchColumn();
        $byCategory = $this->db->query('SELECT c.name, COUNT(r.id) AS total FROM categories c
                LEFT JOIN help_requests r ON r.category_id = c.id GROUP BY c.id, c.name ORDER BY c.sort_order')->fetchAll();
        $byCity = $this->db->query('SELECT city, COUNT(*) AS total FROM help_requests GROUP BY city ORDER BY total DESC, city LIMIT 10')->fetchAll();
        $monthly = $this->db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total FROM help_requests
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month")->fetchAll();
        $cities = (int) $this->db->query("SELECT COUNT(DISTINCT city) FROM help_requests WHERE status IN ('approved','in_progress','fulfilled')")->fetchColumn();

        $toInt = static fn (array $row): array => array_merge($row, ['total' => (int) $row['total']]);
        $byCategory = array_map($toInt, $byCategory);
        $byCity = array_map($toInt, $byCity);
        $monthly = array_map($toInt, $monthly);

        return [
            'total'        => array_sum($byStatus),
            'by_status'    => $byStatus,
            'people_helped' => $people,
            'cities'       => $cities,
            'by_category'  => $byCategory,
            'by_city'      => $byCity,
            'monthly'      => $monthly,
        ];
    }
}
