<?php
require_once __DIR__ . '/../../config/database.php';

class Seller {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll() {
        return $this->db->query("SELECT * FROM seller ORDER BY name ASC")->fetchAll();
    }

    public function create($name, $email, $phone, $desc) {
        $stmt = $this->db->prepare("INSERT INTO seller (name, email, phone, desc_) VALUES (:name, :email, :phone, :desc)");
        return $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':desc'  => $desc
        ]);
    }
}
