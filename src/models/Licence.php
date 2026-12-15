<?php
require_once __DIR__ . '/../../config/database.php';

class Licence {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll() {
        return $this->db->query("SELECT * FROM liscence ORDER BY name ASC")->fetchAll();
    }

    public function create($name, $desc) {
        $stmt = $this->db->prepare("INSERT INTO liscence (name, desc_) VALUES (:name, :desc)");
        return $stmt->execute([':name' => $name, ':desc' => $desc]);
    }

    public function update($id, $name, $desc) {
        $stmt = $this->db->prepare("UPDATE liscence SET name = :name, desc_ = :desc WHERE id_lisence = :id");
        return $stmt->execute([':name' => $name, ':desc' => $desc, ':id' => $id]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM order_item WHERE id_lisence = :id");
        $stmt->execute([':id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException("Impossible de supprimer : cette licence est utilisée par des commandes.");
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM product_liscence WHERE id_lisence = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM liscence WHERE id_lisence = :id")->execute([':id' => $id]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return true;
    }
}
