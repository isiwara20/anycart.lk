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
            quantity, shop_name, product_url,
            pickup_address, dropoff_address, delivery_lat, delivery_lng, location_pin_url,
            recipient_name, recipient_phone, parcel_weight, parcel_size, is_fragile,
            budget, preferred_date, status
        ) VALUES (
            :request_number, :type, :user_id, :customer_name, :phone, :email, :title, :details,
            :quantity, :shop_name, :product_url,
            :pickup_address, :dropoff_address, :delivery_lat, :delivery_lng, :location_pin_url,
            :recipient_name, :recipient_phone, :parcel_weight, :parcel_size, :is_fragile,
            :budget, :preferred_date, 'pending'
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
            ':quantity' => max(1, (int)($data['quantity'] ?? 1)),
            ':shop_name' => trim((string)($data['shop_name'] ?? '')) ?: null,
            ':product_url' => trim((string)($data['product_url'] ?? '')) ?: null,
            ':pickup_address' => trim((string)($data['pickup_address'] ?? '')) ?: null,
            ':dropoff_address' => trim((string)($data['dropoff_address'] ?? '')) ?: null,
            ':delivery_lat' => isset($data['delivery_lat']) && is_numeric($data['delivery_lat']) ? (float)$data['delivery_lat'] : null,
            ':delivery_lng' => isset($data['delivery_lng']) && is_numeric($data['delivery_lng']) ? (float)$data['delivery_lng'] : null,
            ':location_pin_url' => trim((string)($data['location_pin_url'] ?? '')) ?: null,
            ':recipient_name' => trim((string)($data['recipient_name'] ?? '')) ?: null,
            ':recipient_phone' => trim((string)($data['recipient_phone'] ?? '')) ?: null,
            ':parcel_weight' => trim((string)($data['parcel_weight'] ?? '')) ?: null,
            ':parcel_size' => trim((string)($data['parcel_size'] ?? '')) ?: null,
            ':is_fragile' => !empty($data['is_fragile']) ? 1 : 0,
            ':budget' => trim((string)($data['budget'] ?? '')) ?: null,
            ':preferred_date' => !empty($data['preferred_date']) ? $data['preferred_date'] : null,
        ]);

        return [
            'id' => (int)$this->db->lastInsertId(),
            'request_number' => $number,
        ];
    }

    public function getByRequestNumber(string $requestNumber): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM service_requests WHERE UPPER(request_number) = UPPER(:num) LIMIT 1");
        $stmt->execute([':num' => trim($requestNumber)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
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
        $allowed = ['pending', 'quoted', 'approved', 'confirmed', 'picked_up', 'in_progress', 'in_transit', 'delivered', 'completed', 'cancelled'];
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

    public function setQuotation(int $id, float $productPrice, float $deliveryFee, string $notes = ''): bool
    {
        $stmt = $this->db->prepare("UPDATE service_requests SET quoted_product_price = :pp, quoted_delivery_fee = :df, status = 'quoted', customer_approval = 'pending', admin_notes = :notes WHERE id = :id");
        return $stmt->execute([
            ':pp' => $productPrice,
            ':df' => $deliveryFee,
            ':notes' => $notes,
            ':id' => $id,
        ]);
    }

    public function respondQuotation(string $requestNumber, string $decision): bool
    {
        $decision = $decision === 'approve' ? 'approved' : 'cancelled';
        $newStatus = $decision === 'approved' ? 'approved' : 'cancelled';
        $stmt = $this->db->prepare("UPDATE service_requests SET customer_approval = :app, status = :st WHERE UPPER(request_number) = UPPER(:num)");
        return $stmt->execute([
            ':app' => $decision,
            ':st' => $newStatus,
            ':num' => trim($requestNumber),
        ]);
    }
}
