<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/auth.php';
require_once __DIR__ . '/../src/models/Review.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProduct = (int)($_POST['id_product'] ?? 0);
    $value     = (int)($_POST['value_'] ?? 0);

    if ($idProduct > 0 && $value >= 1 && $value <= 5) {
        try {
            $reviewModel = new Review();
            $reviewModel->addReview($value, $_SESSION['user_id'], $idProduct);
        } catch (Throwable $e) {
            // erreur ignorée : on revient sur la fiche produit
        }
    }
    header("Location: produit.php?id=$idProduct");
    exit;
}
header("Location: index.php");
exit;
