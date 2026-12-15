<?php
require_once __DIR__ . '/../../config/database.php';

class UserProduct {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /* Le panier = la commande 'pending' du client */
    private function getPendingOrderId($idUser) {
        $stmt = $this->db->prepare(
            "SELECT TOP 1 id_order FROM orders
             WHERE id_user = :uid AND status = 'pending'
             ORDER BY id_order DESC"
        );
        $stmt->execute([':uid' => $idUser]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    // Ajouter un produit au panier en BDD (procédure stockée)
    public function addToCart($idUser, $idProduct, $quantite = 1) {
        $stmt = $this->db->prepare("EXEC dbo.sp_ajouter_panier ?, ?, ?");
        return $stmt->execute([$idUser, $idProduct, $quantite]);
    }

    // Récupérer les articles du panier
    public function getCart($idUser) {
        $sql = "SELECT oi.id_product, oi.quantity AS quantite, oi.unit_price AS prix,
                       p.name, p.image_url, p.quantity AS stock_dispo, o.id_order
                FROM orders o
                INNER JOIN order_item oi ON oi.id_order = o.id_order
                INNER JOIN product p ON p.id_product = oi.id_product
                WHERE o.id_user = :uid AND o.status = 'pending'
                ORDER BY oi.id_order_item";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idUser]);
        return $stmt->fetchAll();
    }

    public function countCartItems($idUser) {
        $sql = "SELECT COALESCE(SUM(oi.quantity), 0)
                FROM orders o
                INNER JOIN order_item oi ON oi.id_order = o.id_order
                WHERE o.id_user = :uid AND o.status = 'pending'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idUser]);
        return (int)$stmt->fetchColumn();
    }

    public function removeFromCart($idUser, $idProduct) {
        $stmt = $this->db->prepare("EXEC dbo.sp_retirer_panier ?, ?");
        return $stmt->execute([$idUser, $idProduct]);
    }

    // Valider le paiement : passer la commande en 'paid' (procédure stockée)
    public function checkout($idUser) {
        $idOrder = $this->getPendingOrderId($idUser);
        if ($idOrder === null) {
            return false;
        }

        $ref = 'PAY-' . date('YmdHis');
        $stmt = $this->db->prepare("EXEC dbo.sp_payer_commande ?, ?");
        $stmt->execute([$idOrder, $ref]);
        return true;
    }

    // Historique des achats (commandes payées)
    public function getPurchaseHistory($idUser) {
        $sql = "SELECT oi.id_product, oi.quantity AS quantite, oi.unit_price AS prix,
                       p.name, p.image_url,
                       CONVERT(VARCHAR(10), o.order_date, 103) AS date_,
                       o.id_order, o.total
                FROM orders o
                INNER JOIN order_item oi ON oi.id_order = o.id_order
                INNER JOIN product p ON p.id_product = oi.id_product
                WHERE o.id_user = :uid AND o.status = 'paid'
                ORDER BY o.order_date DESC, oi.id_order_item";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $idUser]);
        return $stmt->fetchAll();
    }
}
