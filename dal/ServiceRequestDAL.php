<?php
require_once __DIR__ . '/../config/database.php';

class ServiceRequestDAL
{
    private PDO $db;

    public function __construct()
    {
        $conn = Database::getInstance();
        if (!$conn) {
            throw new RuntimeException('Database connection failed.');
        }
        $this->db = $conn;
        if (function_exists('partner_ensure_schema')) {
            partner_ensure_schema();
        }
    }

    public function create(array $data): array
    {
        $type = $data['type'] === 'send_anything' ? 'send_anything' : 'buy_for_me';
        $prefix = $type === 'send_anything' ? 'SND' : 'BFM';
        $number = $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $stmt = $this->db->prepare("INSERT INTO service_requests (
            request_number, type, user_id, customer_name, phone, email, title, details,
            pickup_address, dropoff_address, budget, preferred_date, status
        ) VALUES (
            :request_number, :type, :user_id, :customer_name, :phone, :email, :title, :details,
            :pickup_address, :dropoff_address, :budget, :preferred_date, 'pending'
        )");
        $stmt->execute([
            ':request_number' => $number,
            ':type' => $type,
            ':user_id' => !empty($data['user_id']) ? (int)$data['user_id'] : null,
            ':customer_name' => trim((string)$data['customer_name']),
            ':phone' => trim((string)$data['phone']),
            ':email' => trim((string)($data['email'] ?? '')) ?: null,
            ':title' => trim((string)$data['title']),
            ':details' => trim((string)$data['details']),
            ':pickup_address' => trim((string)($data['pickup_address'] ?? '')) ?: null,
            ':dropoff_address' => trim((string)($data['dropoff_address'] ?? '')) ?: null,
            ':budget' => trim((string)($data['budget'] ?? '')) ?: null,
            ':preferred_date' => !empty($data['preferred_date']) ? $data['preferred_date'] : null,
        ]);

        return [
            'id' => (int)$this->db->lastInsertId(),
            'request_number' => $number,
        ];
    }

    public function getAll(?string $type = null): array
    {
        $sql = 'SELECT * FROM service_requests';
        $params = [];
        if ($type === 'buy_for_me' || $type === 'send_anything') {
            $sql .= ' WHERE type = :type';
            $params[':type'] = $type;
        }
        $sql .= ' ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $id, string $status, string $notes): bool
    {
        $allowed = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE service_requests SET status = :status, admin_notes = :notes WHERE id = :id');
        return $stmt->execute([
            ':status' => $status,
            ':notes' => $notes,
            ':id' => $id,
        ]);
    }
}
