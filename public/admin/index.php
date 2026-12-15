<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin - LootVerse</title>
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
            <a href="utilisateurs.php">Utilisateurs</a><a href="../deconnexion.php">Déconnexion</a>
            <a href="../index.php">Retour site</a>
        </nav>
    </header>
    <main class="admin-container">
        <h1>Tableau de bord Administrateur</h1>
        <p>Gérez vos produits, licences, vendeurs et rôles utilisateurs selon votre modèle LootVerseDB.</p>
    </main>
</body>
</html>
