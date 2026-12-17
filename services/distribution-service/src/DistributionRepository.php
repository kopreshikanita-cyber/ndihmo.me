<?php

final class DistributionRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM distributions WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO distributions
            (request_id, request_title, beneficiary_name, city, donation_id, scheduled_date, location, volunteer_name, volunteer_phone, notes, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$d['request_id'], $d['request_title'], $d['beneficiary_name'], $d['city'], $d['donation_id'], $d['scheduled_date'],
            $d['location'], $d['volunteer_name'], $d['volunteer_phone'], $d['notes'], $d['created_by']]);
        $id = (int) $this->db->lastInsertId();
        $this->log($id, 'planned', 'Shpërndarja u planifikua.', (int) $d['created_by']);
        return $id;
    }

    public function changeStatus(int $id, string $status, ?string $note, int $by): void
    {
        $sql = 'UPDATE distributions SET status = ?' . ($status === 'delivered' ? ', delivered_at = NOW()' : '') . ' WHERE id = ?';
        $this->db->prepare($sql)->execute([$status, $id]);
        $this->log($id, $status, $note, $by);
    }

    private function log(int $id, string $status, ?string $note, int $by): void
    {
        $st = $this->db->prepare('INSERT INTO distribution_logs (distribution_id, status, note, changed_by) VALUES (?, ?, ?, ?)');
        $st->execute([$id, $status, $note, $by]);
    }

    public function logs(int $id): array
    {
        $st = $this->db->prepare('SELECT * FROM distribution_logs WHERE distribution_id = ? ORDER BY id');
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public function search(array $f): array
    {
        $sql = 'SELECT * FROM distributions WHERE 1=1';
        $args = [];
        if (!empty($f['status'])) {
            $sql .= ' AND status = ?';
            $args[] = $f['status'];
        }
        foreach (['request_id', 'donation_id'] as $field) {
            if (!empty($f[$field])) {
                $sql .= " AND $field = ?";
                $args[] = (int) $f[$field];
            }
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (request_title LIKE ? OR beneficiary_name LIKE ? OR city LIKE ? OR volunteer_name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($args, $like, $like, $like, $like);
        }
        $st = $this->db->prepare($sql . ' ORDER BY scheduled_date DESC, id DESC');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function stats(): array
    {
        $byStatus = array_fill_keys(DISTRIBUTION_STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) t FROM distributions GROUP BY status') as $r) {
            $byStatus[$r['status']] = (int) $r['t'];
        }
        $byCity = $this->db->query("SELECT city, COUNT(*) AS total FROM distributions WHERE status = 'delivered' GROUP BY city ORDER BY total DESC LIMIT 10")->fetchAll();
        $upcoming = $this->db->query("SELECT * FROM distributions WHERE status IN ('planned','in_transit') ORDER BY scheduled_date ASC LIMIT 5")->fetchAll();
        return ['total' => array_sum($byStatus), 'by_status' => $byStatus, 'delivered_by_city' => $byCity, 'upcoming' => $upcoming];
    }
}
