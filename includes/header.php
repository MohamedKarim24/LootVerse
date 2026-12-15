<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/models/UserProduct.php';
require_once __DIR__ . '/../src/models/Licence.php';

$panierCount = 0;
if (isset($_SESSION['user_id'])) {
    $upModel = new UserProduct();
    $panierCount = $upModel->countCartItems($_SESSION['user_id']);
} elseif (isset($_SESSION['panier_temp'])) {
    $panierCount = array_sum($_SESSION['panier_temp']);
}

$activeLiscence = isset($_GET['liscence']) && (int)$_GET['liscence'] > 0 ? (int)$_GET['liscence'] : null;
$activeType     = $_GET['type'] ?? '';
$searchQuery    = $_GET['q'] ?? '';
$navLicences    = (new Licence())->getAll();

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
                <a href="<?= BASE_URL ?>/deconnexion.php" class="btn-ghost">Déconnexion</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/connexion.php" class="btn-ghost">Connexion</a>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/panier.php" class="btn-cart">
                <span>Panier</span>
                <span class="cart-badge" id="panier-count"><?= (int)$panierCount ?></span>
            </a>
        </div>
    </div>

    <?php if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'catalogue.php'): ?>
    <div class="nav-filters">
        <div class="filters-inner container">
            <form action="<?= BASE_URL ?>/catalogue.php" method="GET">
                <?php if ($searchQuery !== ''): ?>
                    <input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>">
                <?php endif; ?>
                <?php if ($activeType !== ''): ?>
                    <input type="hidden" name="type" value="<?= htmlspecialchars($activeType) ?>">
                <?php endif; ?>
                <select name="liscence" class="filter-pill" onchange="this.form.submit()">
                    <option value="">Toutes les licences</option>
                    <?php foreach ($navLicences as $navLic): ?>
                        <option value="<?= (int)$navLic['id_lisence'] ?>" <?= $activeLiscence === (int)$navLic['id_lisence'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($navLic['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>
    <?php endif; ?>
</header>
<main class="container">