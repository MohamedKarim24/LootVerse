<?php
$pageTitle = "Catalogue des Goodies";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/Licence.php';
require_once __DIR__ . '/../src/models/Seller.php';

$idLiscence = isset($_GET['liscence']) && (int)$_GET['liscence'] > 0 ? (int)$_GET['liscence'] : null;
$idSeller   = isset($_GET['seller']) && (int)$_GET['seller'] > 0 ? (int)$_GET['seller'] : null;
$search     = trim($_GET['q'] ?? '');
$type       = trim($_GET['type'] ?? '');

$productModel = new Product();
$licenceModel = new Licence();
$sellerModel  = new Seller();

$produits  = $productModel->getAll($idLiscence, $idSeller, $search !== '' ? $search : null, $type !== '' ? $type : null);
$liscences = $licenceModel->getAll();
$sellers   = $sellerModel->getAll();

?>

<section class="catalogue-header">
    <h1>Catalogue LootVerse</h1>
</section>

<div class="product-grid">
    <?php if (empty($produits)): ?>
        <p>Aucun goodie trouvé pour ce filtre. <a href="catalogue.php">Voir tout le catalogue</a></p>
    <?php else: ?>
        <?php foreach ($produits as $produit): ?>
            <article class="product-card">
                <div class="product-img-box">
                    <span class="tag-limited">★ <?= number_format($produit['note'] ?? 0, 1) ?>/5</span>
                    <img src="<?= htmlspecialchars($produit['image_url']) ?>" alt="<?= htmlspecialchars($produit['name']) ?>">
                </div>
                <div class="product-info">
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
