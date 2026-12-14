<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/Seller.php';
requireAdmin();

$sellerModel = new Seller();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
    $sellerModel->create($_POST['name'], $_POST['email'], $_POST['phone'] ?? '', $_POST['desc_'] ?? '');
}
$sellers = $sellerModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Vendeurs - LootVerse</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
    <header class="admin-nav">
        <h2>LootVerse Admin</h2>
        <nav><a href="index.php">Dashboard</a> <a href="produits.php">Produits</a> <a href="licences.php">Licences</a> <a href="vendeurs.php">Vendeurs</a></nav>
    </header>
    <main class="admin-container">
        <h1>Vendeurs / Fournisseurs (table seller)</h1>
        <form method="POST">
            <input type="text" name="name" placeholder="Nom du vendeur" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Téléphone">
            <input type="text" name="desc_" placeholder="Description">
            <button type="submit">Ajouter</button>
        </form>
        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Téléphone</th></tr></thead>
            <tbody>
                <?php foreach ($sellers as $s): ?>
                <tr><td><?= $s['id_seller'] ?></td><td><?= htmlspecialchars($s['name']) ?></td><td><?= htmlspecialchars($s['email']) ?></td><td><?= htmlspecialchars($s['phone']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
