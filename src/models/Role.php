<?php
require_once __DIR__ . '/../../config/database.php';

class Role {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM role ORDER BY id_role ASC");
        return $stmt->fetchAll();
    }

    public function getByName($roleName) {
        $stmt = $this->db->prepare("SELECT * FROM role WHERE role_name = :name");
        $stmt->execute([':name' => $roleName]);
        return $stmt->fetch();
    }
}
