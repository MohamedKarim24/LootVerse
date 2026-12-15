<?php
$pageTitle = "Paiement";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/helpers/auth.php';
require_once __DIR__ . '/../src/models/UserProduct.php';

requireLogin();

$upModel = new UserProduct();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($upModel->checkout($_SESSION['user_id'])) {
            $message = "✅ Paiement validé ! Vos goodies sont désormais dans votre historique d'achats.";
        } else {
            $message = "Votre panier est vide.";
        }
    } catch (Throwable $e) {
        $message = "Paiement impossible : " . $e->getMessage();
    }
}
?>

<h1>Règlement de votre panier</h1>
<?php if ($message): ?>
    <div class="alert-success"><?= htmlspecialchars($message) ?></div>
    <?php if (str_starts_with($message, '✅')): ?>
        <a href="profil.php" class="btn-primary">Voir mes achats</a>
    <?php endif; ?>
<?php else: ?>
    <form method="POST">
        <p>Cliquez ci-dessous pour valider votre paiement (passage de <code>payer = 0</code> à <code>payer = 1</code> dans <code>user_product</code>).</p>
        <button type="submit" class="btn-primary">Confirmer le paiement</button>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
