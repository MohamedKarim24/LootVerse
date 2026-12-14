<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/models/UserProduct.php';

$panierCount = 0;
if (isset($_SESSION['user_id'])) {
    $upModel = new UserProduct();
    $panierCount = $upModel->countCartItems($_SESSION['user_id']);
} elseif (isset($_SESSION['panier_temp'])) {
    $panierCount = array_sum($_SESSION['panier_temp']);
}

$activeUnivers = $_GET['univers'] ?? '';
$activeType    = $_GET['type'] ?? '';
$searchQuery   = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' . SITE_NAME : SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/css/style.css') ?>">
</head>
<body>
<header class="navbar">
    <div class="nav-top container">
        <a href="<?= BASE_URL ?>/index.php" class="logo">
            <span class="logo-mark">LV</span>
            LOOT<span>VERSE</span>
        </a>

        <form action="<?= BASE_URL ?>/catalogue.php" method="GET" class="nav-search">
            <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Rechercher un goodie, une licence...">
        </form>

        <div class="nav-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>/profil.php" class="btn-ghost">
                    <?= htmlspecialchars($_SESSION['first_name']) ?>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/connexion.php" class="btn-ghost">Connexion</a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/panier.php" class="btn-cart">
                <span>Panier</span>
                <span class="cart-badge" id="panier-count"><?= (int)$panierCount ?></span>
            </a>
        </div>
    </div>

    <div class="nav-filters">
        <div class="filters-inner container">
            <a href="<?= BASE_URL ?>/catalogue.php" class="filter-pill <?= ($activeUnivers === '' && $activeType === '') ? 'active' : '' ?>">Tout</a>
            <a href="<?= BASE_URL ?>/catalogue.php?univers=anime" class="filter-pill <?= $activeUnivers === 'anime' ? 'active' : '' ?>">Animé</a>
            <a href="<?= BASE_URL ?>/catalogue.php?univers=cinema" class="filter-pill <?= $activeUnivers === 'cinema' ? 'active' : '' ?>">Cinéma</a>
            <a href="<?= BASE_URL ?>/catalogue.php?univers=series" class="filter-pill <?= $activeUnivers === 'series' ? 'active' : '' ?>">Séries</a>
            <a href="<?= BASE_URL ?>/catalogue.php?type=mug" class="filter-pill cyan <?= $activeType === 'mug' ? 'active' : '' ?>">Mugs</a>
            <a href="<?= BASE_URL ?>/catalogue.php?type=figurine" class="filter-pill cyan <?= $activeType === 'figurine' ? 'active' : '' ?>">Figurines</a>
            <a href="<?= BASE_URL ?>/catalogue.php?type=poster" class="filter-pill cyan <?= $activeType === 'poster' ? 'active' : '' ?>">Posters</a>
            <a href="<?= BASE_URL ?>/catalogue.php?type=accessoire" class="filter-pill cyan <?= $activeType === 'accessoire' ? 'active' : '' ?>">Accessoires</a>
        </div>
    </div>
</header>
<main class="container">