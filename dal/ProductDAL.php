<?php
require_once __DIR__ . '/../config/database.php';

class ProductDAL {
    private $conn;
    private $table = "products";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        try {
            $this->conn->exec("ALTER TABLE products ADD COLUMN sort_order INT DEFAULT 0 AFTER featured");
        } catch (\Exception $e) {}
        try {
            $this->conn->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NULL AFTER original_price");
        } catch (\Exception $e) {}

        // Ensure products.id is a real AUTO_INCREMENT primary key.
        // Without this, new supplier products can be saved as id=0 and cannot be edited.
        $this->ensureProductIdPrimaryKey();
    }

    private function ensureProductIdPrimaryKey(): void
    {
        try {
            $col = $this->conn->query("SHOW COLUMNS FROM products LIKE 'id'")->fetch(PDO::FETCH_ASSOC);
            if (!$col) {
                return;
            }

            $extra = strtolower((string)($col['Extra'] ?? ''));
            $key = strtoupper((string)($col['Key'] ?? ''));
            $needsFix = (strpos($extra, 'auto_increment') === false) || ($key !== 'PRI');

            if (!$needsFix) {
                return;
            }

            // Give unique ids to any broken id=0 rows before adding the primary key
            $zeros = $this->conn->query(
                "SELECT name, supplier_id, created_at, slug
                 FROM products
                 WHERE id = 0
                 ORDER BY created_at ASC, name ASC"
            )->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($zeros)) {
                $maxId = (int)$this->conn->query("SELECT COALESCE(MAX(id), 0) FROM products")->fetchColumn();
                $update = $this->conn->prepare(
                    "UPDATE products
                     SET id = :newId
                     WHERE id = 0
                       AND name = :name
                       AND COALESCE(supplier_id, 0) = :sid
                       AND COALESCE(slug, '') = :slug
                       AND COALESCE(created_at, '1970-01-01') = COALESCE(:created, '1970-01-01')
                     LIMIT 1"
                );
                foreach ($zeros as $row) {
                    $maxId++;
                    $update->execute([
                        ':newId' => $maxId,
                        ':name' => $row['name'],
                        ':sid' => (int)($row['supplier_id'] ?? 0),
                        ':slug' => (string)($row['slug'] ?? ''),
                        ':created' => $row['created_at'] ?? null,
                    ]);
                }
            }

            // Drop leftover non-unique indexes named like primary if needed, then enforce PK + AI
            try {
                $this->conn->exec("ALTER TABLE products MODIFY id INT(11) NOT NULL");
            } catch (\Exception $e) {}

            try {
                $this->conn->exec("ALTER TABLE products ADD PRIMARY KEY (id)");
            } catch (\Exception $e) {
                // Primary key may already exist under a different detection path
            }

            try {
                $this->conn->exec("ALTER TABLE products MODIFY id INT(11) NOT NULL AUTO_INCREMENT");
            } catch (\Exception $e) {}

            $maxId = (int)$this->conn->query("SELECT COALESCE(MAX(id), 0) FROM products")->fetchColumn();
            $next = max(1, $maxId + 1);
            $this->conn->exec("ALTER TABLE products AUTO_INCREMENT = " . $next);
        } catch (\Exception $e) {
            // Schema repair is best-effort; page should still load
        }
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getActive() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, 
            s.business_name as supplier_name, s.full_name as supplier_full_name, s.supplier_code,
            s.district as supplier_district, s.status as supplier_verification_status,
            s.subdomain as supplier_subdomain, s.subdomain_status as supplier_subdomain_status,
            s.logo as supplier_logo
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
            s.business_name as supplier_name, s.full_name as supplier_full_name, s.supplier_code,
            s.district as supplier_district, s.status as supplier_verification_status,
            s.subdomain as supplier_subdomain, s.subdomain_status as supplier_subdomain_status,
            s.logo as supplier_logo
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.slug = :slug");
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch();
    }

    public function getByCategory($categoryId) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute([':category_id' => $categoryId]);
        return $stmt->fetchAll();
    }

    public function getBySubcategory($subcategoryId) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.subcategory_id = :subcategory_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC");
        $stmt->execute([':subcategory_id' => $subcategoryId]);
        return $stmt->fetchAll();
    }

    public function getFeatured($limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLatest($limit = 8) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRelated($categoryId, $excludeId, $limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.id != :exclude_id AND p.status = 'active' ORDER BY RAND() LIMIT :limit");
        $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (category_id, name, slug, description, details, price, original_price, cost_price, stock, image, images, author, status, featured) VALUES (:category_id, :name, :slug, :description, :details, :price, :original_price, :cost_price, :stock, :image, :images, :author, :status, :featured)");
        return $stmt->execute([
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':image' => $data['image'],
            ':images' => $data['images'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ]);
    }

    public function update($id, $data) {
        $fields = "category_id=:category_id, name=:name, slug=:slug, description=:description, details=:details, price=:price, original_price=:original_price, cost_price=:cost_price, stock=:stock, author=:author, status=:status, featured=:featured";
        $params = [
            ':id' => $id,
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ];

        if (!empty($data['image'])) {
            $fields .= ", image=:image";
            $params[':image'] = $data['image'];
        }
        if (!empty($data['images'])) {
            $fields .= ", images=:images";
            $params[':images'] = $data['images'];
        }

        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET $fields WHERE id=:id");
        return $stmt->execute($params);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM " . $this->table . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function search($query) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE (p.name LIKE :search OR p.description LIKE :search2 OR p.author LIKE :search3) AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search3', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function decrementStock($productId, $quantity) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET stock = stock - :qty WHERE id = :id AND stock >= :qty");
        return $stmt->execute([':qty' => (int)$quantity, ':id' => (int)$productId]);
    }

    /**
     * @param int[] $productIds
     * @return array<int, int>
     */
    public function getSoldCountsByProductIds(array $productIds): array
    {
        $productIds = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($productIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "SELECT product_id, COALESCE(SUM(quantity), 0) AS total_sold
                FROM order_items
                WHERE product_id IN ($placeholders)
                GROUP BY product_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($productIds);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int)$row['product_id']] = (int)$row['total_sold'];
        }
        return $counts;
    }

    public function updateSortOrder($id, $sortOrder) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET sort_order = :sort_order WHERE id = :id");
        return $stmt->execute([':sort_order' => (int)$sortOrder, ':id' => (int)$id]);
    }

    public function getBySupplier(int $supplierId): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.supplier_id = :sid 
            ORDER BY p.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Public catalog products for a partner store, excluding the current product.
     */
    public function getActiveBySupplierExcept(int $supplierId, int $excludeProductId = 0, int $limit = 8): array
    {
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM " . $this->table . " p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.supplier_id = :sid
              AND p.status = 'active'
              AND (p.approval_status = 'approved' OR p.approval_status IS NULL OR p.approval_status = '')
              AND p.id <> :exclude
            ORDER BY p.sort_order ASC, p.id DESC
            LIMIT :lim";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':sid', $supplierId, PDO::PARAM_INT);
        $stmt->bindValue(':exclude', $excludeProductId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingApprovals(): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name, s.supplier_code
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.approval_status IN ('pending', 'pending_approval') 
            ORDER BY p.id DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateApprovalStatus(int $id, string $status, ?string $notes = null): bool
    {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET 
            approval_status = :status,
            approval_notes = :notes,
            status = CASE WHEN :status = 'approved' THEN 'active' ELSE 'inactive' END,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':status' => $status,
            ':notes' => $notes
        ]);
    }

    public function getExportReadyProducts(int $limit = 12): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.export_ready = 1 AND p.approval_status = 'approved' AND p.status = 'active'
            ORDER BY p.sort_order ASC, p.id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveSupplierProduct(array $data, ?int $productId = null): int|bool
    {
        if ($productId) {
            $sql = "UPDATE " . $this->table . " SET 
                category_id = :cid, subcategory_id = :scid, name = :name, slug = :slug,
                description = :desc, details = :details, price = :price, original_price = :oprice,
                stock = :stock, image = :image, images = :images,
                made_in_sri_lanka = :misl, verified_supplier_badge = :vsb, export_ready = :exr, quality_verified = :qv,
                hs_code = :hsc, weight_kg = :wkg, package_dimensions = :pdim, origin_district = :odist,
                ingredients = :ingr, certifications = :certs, min_order_qty = :moq,
                wholesale_price = :wprice, wholesale_moq = :wmoq,
                approval_status = 'pending_approval',
                updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND supplier_id = :sid";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':id' => $productId,
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? $productId : false;
        } else {
            $sql = "INSERT INTO " . $this->table . " (
                supplier_id, category_id, subcategory_id, name, slug, description, details,
                price, original_price, stock, image, images, author, status, approval_status,
                made_in_sri_lanka, verified_supplier_badge, export_ready, quality_verified,
                hs_code, weight_kg, package_dimensions, origin_district, ingredients, certifications,
                min_order_qty, wholesale_price, wholesale_moq
            ) VALUES (
                :sid, :cid, :scid, :name, :slug, :desc, :details,
                :price, :oprice, :stock, :image, :images, :author, 'inactive', 'pending_approval',
                :misl, :vsb, :exr, :qv,
                :hsc, :wkg, :pdim, :odist, :ingr, :certs,
                :moq, :wprice, :wmoq
            )";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':author' => $data['author'] ?? 'AnyCart',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? (int)$this->conn->lastInsertId() : false;
        }
    }

    /**
     * Fetch all active discounted products (where original_price > price).
     */
    public function getPromotionalProducts(int $limit = 16): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*, c.name AS category_name
            FROM " . $this->table . " p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.status = 'active'
              AND p.approval_status = 'approved'
              AND p.original_price IS NOT NULL
              AND p.original_price > p.price
            ORDER BY ((p.original_price - p.price) / p.original_price) DESC, p.created_at DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
