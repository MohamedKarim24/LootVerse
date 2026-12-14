<header class="navbar">
    <div class="container nav-content">
        <a href="<?= BASE_URL ?>/index.php" class="logo">
            <span class="logo-icon">☕</span> LOOT<span>VERSE</span>
        </a>
        <nav class="nav-links">
            <a href="<?= BASE_URL ?>/catalogue.php">Catalogue</a>
            <a href="<?= BASE_URL ?>/catalogue.php?liscence=1" class="badge badge-anime">Dragon Ball Z</a>
            <a href="<?= BASE_URL ?>/catalogue.php?liscence=2" class="badge badge-cinema">Marvel</a>
            <a href="<?= BASE_URL ?>/catalogue.php?liscence=3" class="badge badge-series">Stranger Things</a>
        </nav>
        <div class="nav-actions">
            <a href="<?= BASE_URL ?>/panier.php" class="btn-panier">
                🛒 Panier (<span id="panier-count"><?= $panierCount ?></span>)
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>/profil.php" class="nav-user">Mon compte (<?= htmlspecialchars($_SESSION['first_name']) ?>)</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/connexion.php" class="nav-user">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</header>
