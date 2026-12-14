<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/Licence.php';
requireAdmin();

$licenceModel = new Licence();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
    $licenceModel->create($_POST['name'], $_POST['desc_'] ?? '');
}
$licences = $licenceModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Licences - LootVerse</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
    <header class="admin-nav">
        <h2>LootVerse Admin</h2>
        <nav><a href="index.php">Dashboard</a> <a href="produits.php">Produits</a> <a href="licences.php">Licences</a> <a href="vendeurs.php">Vendeurs</a></nav>
    </header>
    <main class="admin-container">
        <h1>Licences (table liscence)</h1>
        <form method="POST">
            <input type="text" name="name" placeholder="Nom de la licence (ex: Naruto)" required>
            <input type="text" name="desc_" placeholder="Description">
            <button type="submit">Ajouter</button>
        </form>
        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Description</th></tr></thead>
            <tbody>
                <?php foreach ($licences as $l): ?>
                <tr><td><?= $l['id_liscence'] ?></td><td><?= htmlspecialchars($l['name']) ?></td><td><?= htmlspecialchars($l['desc_']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
