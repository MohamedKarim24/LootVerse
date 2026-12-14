<?php
require_once __DIR__ . '/../../config/database.php';

class UserProduct {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Ajouter un produit au panier en BDD (payer = 0)
    public function addToCart($idUser, $idProduct, $quantite = 1) {
        $check = $this->db->prepare("SELECT * FROM user_product WHERE id_user = :uid AND id_product = :pid AND payer = 0");
        $check->execute([':uid' => $idUser, ':pid' => $idProduct]);
        $existing = $check->fetch();

        if ($existing) {
            $stmt = $this->db->prepare("UPDATE user_product SET quantite = quantite + :qte, date_ = GETDATE() WHERE id_user = :uid AND id_product = :pid AND payer = 0");
            return $stmt->execute([':qte' => $quantite, ':uid' => $idUser, ':pid' => $idProduct]);
        } else {
            $stmt = $this->db->prepare("INSERT INTO user_product (id_product, id_user, date_, payer, quantite) VALUES (:pid, :uid, GETDATE(), 0, :qte)");
            return $stmt->execute([':pid' => $idProduct, ':uid' => $idUser, ':qte' => $quantite]);
        }
    }

    // Récupérer les articles du panier (payer = 0)
    public function getCart($idUser) {
        $sql = "SELECT up.*, p.name, p.prix, p.image_url, p.quantity AS stock_dispo 
                FROM user_product up 
                INNER JOIN product p ON up.id_product = p.id_product 
                WHERE up.id_user = :uid AND up.payer = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idUser]);
        return $stmt->fetchAll();
    }

    public function countCartItems($idUser) {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(quantite), 0) FROM user_product WHERE id_user = :uid AND payer = 0");
        $stmt->execute([':uid' => $idUser]);
        return (int)$stmt->fetchColumn();
    }

    public function removeFromCart($idUser, $idProduct) {
        $stmt = $this->db->prepare("DELETE FROM user_product WHERE id_user = :uid AND id_product = :pid AND payer = 0");
        return $stmt->execute([':uid' => $idUser, ':pid' => $idProduct]);
    }

    // Valider le paiement : passer payer = 1 et décrémenter product.quantity
    public function checkout($idUser) {
        $cartItems = $this->getCart($idUser);
        if (empty($cartItems)) return false;

        $this->db->beginTransaction();
        try {
            $stmtStock = $this->db->prepare("UPDATE product SET quantity = quantity - :qte WHERE id_product = :pid AND quantity >= :qte");
            foreach ($cartItems as $item) {
                $stmtStock->execute([':qte' => $item['quantite'], ':pid' => $item['id_product']]);
            }

            $stmtPay = $this->db->prepare("UPDATE user_product SET payer = 1, date_ = GETDATE() WHERE id_user = :uid AND payer = 0");
            $stmtPay->execute([':uid' => $idUser]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Historique des achats (payer = 1)
    public function getPurchaseHistory($idUser) {
        $sql = "SELECT up.*, p.name, p.prix, p.image_url 
                FROM user_product up 
                INNER JOIN product p ON up.id_product = p.id_product 
                WHERE up.id_user = :uid AND up.payer = 1 
                ORDER BY up.date_ DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idUser]);
        return $stmt->fetchAll();
    }
}
