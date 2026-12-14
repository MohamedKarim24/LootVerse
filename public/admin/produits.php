<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/Product.php';
requireAdmin();

$productModel = new Product();
$produits = $productModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Produits - LootVerse</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
    <header class="admin-nav">
        <h2>LootVerse Admin</h2>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="produits.php">Produits</a>
            <a href="licences.php">Licences</a>
            <a href="vendeurs.php">Vendeurs</a>
            <a href="utilisateurs.php">Utilisateurs</a>
        </nav>
    </header>
    <main class="admin-container">
        <h1>Produits (<?= count($produits) ?>)</h1>
        <table>
            <thead>
                <tr><th>ID</th><th>Nom</th><th>Prix</th><th>Quantité</th><th>Note</th></tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                <tr>
                    <td><?= $p['id_product'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= number_format($p['prix'], 2, ',', ' ') ?> €</td>
                    <td><?= $p['quantity'] ?></td>
                    <td>★ <?= number_format($p['note'], 1) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
