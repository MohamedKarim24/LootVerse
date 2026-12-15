<?php
require_once __DIR__ . '/../../config/database.php';

class Review {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getByProduct($idProduct) {
        $sql = "SELECT r.*, u.first_name, u.last_name 
                FROM review r 
                INNER JOIN user_ u ON r.id_user = u.id_user 
                WHERE r.id_product = :id_product 
                ORDER BY r.id_review DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_product' => $idProduct]);
        return $stmt->fetchAll();
    }

    public function addReview($value, $idUser, $idProduct) {
        // Ajout ou mise à jour de l'avis + recalcul de product.note
        $stmt = $this->db->prepare("EXEC dbo.sp_enregistrer_avis ?, ?, ?");
        return $stmt->execute([$value, $idUser, $idProduct]);
    }
}
