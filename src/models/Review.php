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
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO review (value_, id_user, id_product) VALUES (:val, :uid, :pid)");
            $stmt->execute([
                ':val' => $value,
                ':uid' => $idUser,
                ':pid' => $idProduct
            ]);

            // Recalcul automatique de la moyenne dans product.note
            $sqlAvg = "UPDATE product 
                       SET note = (SELECT CAST(AVG(CAST(value_ AS DECIMAL(3,2))) AS DECIMAL(3,2)) FROM review WHERE id_product = :pid1) 
                       WHERE id_product = :pid2";
            $stmtAvg = $this->db->prepare($sqlAvg);
            $stmtAvg->execute([':pid1' => $idProduct, ':pid2' => $idProduct]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
