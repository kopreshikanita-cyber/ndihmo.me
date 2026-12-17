<?php

final class DonationRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM donations WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO donations
            (donor_id, donor_name, request_id, request_title, type, amount, items_description, delivery_method, pickup_address, message, is_anonymous)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$d['donor_id'], $d['donor_name'], $d['request_id'], $d['request_title'], $d['type'], $d['amount'],
            $d['items_description'], $d['delivery_method'], $d['pickup_address'], $d['message'], $d['is_anonymous']]);
        $id = (int) $this->db->lastInsertId();
        $this->history($id, null, 'pledged', 'Donacioni u regjistrua.', (int) $d['donor_id'], 'donor');
        return $id;
    }

    public function changeStatus(int $id, string $old, string $new, ?string $note, int $by, string $role): void
    {
        $sql = 'UPDATE donations SET status = ?';
        $args = [$new];
        if ($role === 'admin' && $note !== null) {
            $sql .= ', admin_note = ?';
            $args[] = $note;
        }
        $args[] = $id;
        $this->db->prepare($sql . ' WHERE id = ?')->execute($args);
        $this->history($id, $old, $new, $note, $by, $role);
    }

    private function history(int $id, ?string $old, string $new, ?string $note, int $by, string $role): void
    {
        $st = $this->db->prepare('INSERT INTO donation_status_history (donation_id, old_status, new_status, note, changed_by, changed_by_role) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$id, $old, $new, $note, $by, $role]);
    }

    public function getHistory(int $id): array
    {
        $st = $this->db->prepare('SELECT * FROM donation_status_history WHERE donation_id = ? ORDER BY id');
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public function search(array $f): array
    {
        $sql = 'SELECT * FROM donations WHERE 1=1';
        $args = [];
        foreach (['status', 'type'] as $field) {
            if (!empty($f[$field])) {
                $sql .= " AND $field = ?";
                $args[] = $f[$field];
            }
        }
        foreach (['donor_id', 'request_id'] as $field) {
            if (!empty($f[$field])) {
                $sql .= " AND $field = ?";
                $args[] = (int) $f[$field];
            }
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (donor_name LIKE ? OR request_title LIKE ? OR items_description LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($args, $like, $like, $like);
        }
        $st = $this->db->prepare($sql . ' ORDER BY created_at DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function summaryForRequest(int $requestId): array
    {
        $st = $this->db->prepare("SELECT COUNT(*) AS donations, COUNT(DISTINCT donor_id) AS donors,
                COALESCE(SUM(CASE WHEN type = 'financial' THEN amount END), 0) AS financial_total,
                SUM(type = 'material') AS material_count
                FROM donations WHERE request_id = ? AND status <> 'cancelled'");
        $st->execute([$requestId]);
        $row = $st->fetch();
        return [
            'donations' => (int) $row['donations'], 'donors' => (int) $row['donors'],
            'financial_total' => (float) $row['financial_total'], 'material_count' => (int) $row['material_count'],
        ];
    }

    public function stats(): array
    {
        $byStatus = array_fill_keys(DONATION_STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) t FROM donations GROUP BY status') as $r) {
            $byStatus[$r['status']] = (int) $r['t'];
        }
        $totals = $this->db->query("SELECT
                COALESCE(SUM(CASE WHEN type='financial' AND status IN ('received','distributed') THEN amount END),0) AS financial_received,
                COALESCE(SUM(CASE WHEN type='financial' AND status <> 'cancelled' THEN amount END),0) AS financial_pledged,
                SUM(type='material' AND status <> 'cancelled') AS material_total,
                COUNT(DISTINCT donor_id) AS unique_donors
                FROM donations")->fetch();
        $monthly = $this->db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN type='financial' THEN amount END),0) AS amount
                FROM donations WHERE status <> 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY month ORDER BY month")->fetchAll();
        $topDonors = $this->db->query("SELECT donor_id, donor_name, COUNT(*) AS donations,
                COALESCE(SUM(CASE WHEN type='financial' THEN amount END),0) AS amount
                FROM donations WHERE status <> 'cancelled' GROUP BY donor_id, donor_name ORDER BY donations DESC LIMIT 5")->fetchAll();
        return [
            'total' => array_sum($byStatus), 'by_status' => $byStatus,
            'financial_received' => (float) $totals['financial_received'], 'financial_pledged' => (float) $totals['financial_pledged'],
            'material_total' => (int) $totals['material_total'], 'unique_donors' => (int) $totals['unique_donors'],
            'monthly' => $monthly, 'top_donors' => $topDonors,
        ];
    }
}
