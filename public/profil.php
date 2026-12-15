<?php
$pageTitle = "Mon Profil";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/helpers/auth.php';
require_once __DIR__ . '/../src/models/UserProduct.php';

requireLogin();

$upModel = new UserProduct();
$achats  = $upModel->getPurchaseHistory($_SESSION['user_id']);
?>

<h1>Bienvenue, <?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></h1>

<?php if (isAdmin()): ?>
    <p><a href="admin/index.php" class="btn-primary">Accéder au panneau d'administration</a></p>
<?php endif; ?>

<p><a href="deconnexion.php" class="btn-secondary">Se déconnecter</a></p>

<h2>Historique de mes achats</h2>
<?php if (empty($achats)): ?>
    <p>Vous n'avez pas encore effectué d'achat.</p>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr><th>Date</th><th>Produit</th><th>Quantité</th><th>Prix unitaire</th></tr>
        </thead>
        <tbody>
            <?php foreach ($achats as $achat): ?>
                <tr>
                    <td><?= htmlspecialchars($achat['date_']) ?></td>
                    <td><?= htmlspecialchars($achat['name']) ?></td>
                    <td><?= $achat['quantite'] ?></td>
                    <td><?= number_format($achat['prix'], 2, ',', ' ') ?> €</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
