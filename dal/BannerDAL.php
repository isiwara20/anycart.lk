<?php
require_once __DIR__ . '/../config/database.php';

class BannerDAL {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        $this->conn->exec("CREATE TABLE IF NOT EXISTS banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NULL,
            subtitle VARCHAR(500) NULL,
            title_si VARCHAR(255) NULL,
            subtitle_si VARCHAR(500) NULL,
            title_ta VARCHAR(255) NULL,
            subtitle_ta VARCHAR(500) NULL,
            image VARCHAR(255) NOT NULL,
            image_si VARCHAR(255) NULL,
            image_ta VARCHAR(255) NULL,
            video_url VARCHAR(500) NULL,
            media_type ENUM('image','video') DEFAULT 'image',
            link VARCHAR(255) NULL,
            button_text VARCHAR(100) NULL DEFAULT 'Explore Now',
            sort_order INT DEFAULT 0,
            status ENUM('active','inactive') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $alterCols = [
            'video_url' => "ALTER TABLE banners ADD COLUMN video_url VARCHAR(500) NULL AFTER image",
            'media_type' => "ALTER TABLE banners ADD COLUMN media_type ENUM('image','video') DEFAULT 'image' AFTER video_url",
            'subtitle' => "ALTER TABLE banners ADD COLUMN subtitle VARCHAR(500) NULL AFTER title",
            'button_text' => "ALTER TABLE banners ADD COLUMN button_text VARCHAR(100) NULL DEFAULT 'Explore Now' AFTER link",
            'title_si' => "ALTER TABLE banners ADD COLUMN title_si VARCHAR(255) NULL AFTER subtitle",
            'subtitle_si' => "ALTER TABLE banners ADD COLUMN subtitle_si VARCHAR(500) NULL AFTER title_si",
            'title_ta' => "ALTER TABLE banners ADD COLUMN title_ta VARCHAR(255) NULL AFTER subtitle_si",
            'subtitle_ta' => "ALTER TABLE banners ADD COLUMN subtitle_ta VARCHAR(500) NULL AFTER title_ta",
            'image_si' => "ALTER TABLE banners ADD COLUMN image_si VARCHAR(255) NULL AFTER image",
            'image_ta' => "ALTER TABLE banners ADD COLUMN image_ta VARCHAR(255) NULL AFTER image_si",
        ];
        foreach ($alterCols as $col => $sql) {
            try {
                $exists = $this->conn->query("SHOW COLUMNS FROM banners LIKE '$col'")->fetchAll();
                if (empty($exists)) {
                    $this->conn->exec($sql);
                }
            } catch (Throwable $t) {}
        }
    }

    public function getActive() {
        $stmt = $this->conn->prepare("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT * FROM banners ORDER BY sort_order ASC, created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create($title, $image, $link, $sortOrder, $videoUrl = null, $mediaType = 'image', $subtitle = null, $buttonText = 'Explore Now', array $i18n = []) {
        $stmt = $this->conn->prepare("INSERT INTO banners (
            title, subtitle, title_si, subtitle_si, title_ta, subtitle_ta,
            image, image_si, image_ta, video_url, media_type, link, button_text, sort_order
        ) VALUES (
            :title, :subtitle, :title_si, :subtitle_si, :title_ta, :subtitle_ta,
            :image, :image_si, :image_ta, :video_url, :media_type, :link, :button_text, :sort_order
        )");
        return $stmt->execute([
            ':title' => $title,
            ':subtitle' => $subtitle,
            ':title_si' => $i18n['title_si'] ?? null,
            ':subtitle_si' => $i18n['subtitle_si'] ?? null,
            ':title_ta' => $i18n['title_ta'] ?? null,
            ':subtitle_ta' => $i18n['subtitle_ta'] ?? null,
            ':image' => $image,
            ':image_si' => $i18n['image_si'] ?? null,
            ':image_ta' => $i18n['image_ta'] ?? null,
            ':video_url' => $videoUrl,
            ':media_type' => $mediaType,
            ':link' => $link,
            ':button_text' => $buttonText ?: 'Explore Now',
            ':sort_order' => (int)$sortOrder
        ]);
    }

    public function updateMedia($id, $title, $image, $videoUrl, $mediaType, $link, $sortOrder, $subtitle = null, $buttonText = 'Explore Now') {
        $stmt = $this->conn->prepare("UPDATE banners SET title = :title, subtitle = :subtitle, image = :image, video_url = :video_url, media_type = :media_type, link = :link, button_text = :button_text, sort_order = :sort_order WHERE id = :id");
        return $stmt->execute([
            ':id' => (int)$id,
            ':title' => $title,
            ':subtitle' => $subtitle,
            ':image' => $image,
            ':video_url' => $videoUrl,
            ':media_type' => $mediaType,
            ':link' => $link,
            ':button_text' => $buttonText ?: 'Explore Now',
            ':sort_order' => (int)$sortOrder
        ]);
    }

    public function updateTranslations(int $id, array $data): bool {
        $sets = [];
        $params = [':id' => $id];
        foreach (['title_si', 'subtitle_si', 'title_ta', 'subtitle_ta', 'image_si', 'image_ta'] as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "`$field` = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        if (empty($sets)) {
            return false;
        }
        $stmt = $this->conn->prepare("UPDATE banners SET " . implode(', ', $sets) . " WHERE id = :id");
        return $stmt->execute($params);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("SELECT image, image_si, image_ta FROM banners WHERE id = :id");
        $stmt->execute([':id' => (int)$id]);
        $banner = $stmt->fetch();
        if ($banner) {
            foreach (['image', 'image_si', 'image_ta'] as $col) {
                if (!empty($banner[$col])) {
                    $path = __DIR__ . '/../' . $banner[$col];
                    if (file_exists($path)) @unlink($path);
                }
            }
        }
        $stmt = $this->conn->prepare("DELETE FROM banners WHERE id = :id");
        return $stmt->execute([':id' => (int)$id]);
    }

    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE banners SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => (int)$id]);
    }
}
