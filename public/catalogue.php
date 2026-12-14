<?php
$pageTitle = "Catalogue des Goodies";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/Licence.php';
require_once __DIR__ . '/../src/models/Seller.php';

$idLiscence = isset($_GET['liscence']) ? (int)$_GET['liscence'] : null;
$idSeller   = isset($_GET['seller']) ? (int)$_GET['seller'] : null;

$productModel = new Product();
$licenceModel = new Licence();
$sellerModel  = new Seller();

$produits  = $productModel->getAll($idLiscence, $idSeller);
$liscences = $licenceModel->getAll();
$sellers   = $sellerModel->getAll();
?>

<section class="catalogue-header">
    <h1>Catalogue LootVerse</h1>
    <div class="filters">
        <a href="catalogue.php" class="filter-btn <?= !$idLiscence ? 'active' : '' ?>">Toutes les licences</a>
        <?php foreach ($liscences as $lic): ?>
            <a href="catalogue.php?liscence=<?= $lic['id_liscence'] ?>" class="filter-btn <?= $idLiscence === (int)$lic['id_liscence'] ? 'active' : '' ?>">
                <?= htmlspecialchars($lic['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<div class="product-grid">
    <?php if (empty($produits)): ?>
        <p>Aucun goodie trouvé pour ce filtre.</p>
    <?php else: ?>
        <?php foreach ($produits as $produit): ?>
            <article class="product-card">
                <div class="product-img-box">
                    <span class="tag-limited">★ <?= number_format($produit['note'], 1) ?>/5</span>
                    <img src="assets/img/produits/<?= htmlspecialchars($produit['image_url'] ?: 'placeholder.png') ?>" alt="<?= htmlspecialchars($produit['name']) ?>">
                </div>
                <div class="product-info">
                    <?php foreach ($produit['liscences'] as $lic): ?>
                        <span class="license-pill"><?= htmlspecialchars($lic['name']) ?></span>
                    <?php endforeach; ?>
                    <h3><a href="produit.php?id=<?= $produit['id_product'] ?>"><?= htmlspecialchars($produit['name']) ?></a></h3>
                    <div class="product-footer">
                        <span class="price"><?= number_format($produit['prix'], 2, ',', ' ') ?> €</span>
                        <button class="btn-add-cart" data-id="<?= $produit['id_product'] ?>">Ajouter</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
