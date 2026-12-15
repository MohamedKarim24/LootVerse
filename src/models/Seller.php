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

    public function update($id, $name, $email, $phone, $desc) {
        $stmt = $this->db->prepare("UPDATE seller SET name = :name, email = :email, phone = :phone, desc_ = :desc WHERE id_seller = :id");
        return $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':desc'  => $desc,
            ':id'    => $id
        ]);
    }

    public function delete($id) {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM product_seller WHERE id_seller = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM seller WHERE id_seller = :id")->execute([':id' => $id]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return true;
    }
}
