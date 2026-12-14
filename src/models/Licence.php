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
}
