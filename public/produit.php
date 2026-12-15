<?php
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/Review.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$productModel = new Product();
$reviewModel  = new Review();

$produit = $productModel->getById($id);
if (!$produit) {
    header('Location: catalogue.php');
    exit;
}

$reviews = $reviewModel->getByProduct($id);
$pageTitle = $produit['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="product-detail">
    <div class="detail-image">
        <img src="<?= htmlspecialchars($produit['image_url']) ?>" alt="<?= htmlspecialchars($produit['name']) ?>">
    </div>
    <div class="detail-info">
        <?php foreach ($produit['liscences'] as $lic): ?>
            <span class="license-pill"><?= htmlspecialchars($lic['name']) ?></span>
        <?php endforeach; ?>
        <h1><?= htmlspecialchars($produit['name']) ?></h1>
        <p class="detail-note">Note moyenne : ★ <?= number_format($produit['note'] ?? 0, 1) ?> / 5 (<?= count($reviews) ?> avis)</p>
        <p class="detail-price"><?= number_format($produit['prix'], 2, ',', ' ') ?> €</p>
        <p class="detail-desc"><?= nl2br(htmlspecialchars($produit['desc_'])) ?></p>
        
        <?php if (!empty($produit['sellers'])): ?>
            <p class="sellers-info">Vendu par : 
                <strong><?= implode(', ', array_map(fn($s) => htmlspecialchars($s['name']), $produit['sellers'])) ?></strong>
            </p>
        <?php endif; ?>

        <p class="stock-status">
            <?= $produit['quantity'] > 0 ? "✅ En stock ({$produit['quantity']} disponibles)" : "❌ Rupture de stock" ?>
        </p>

        <?php if ($produit['quantity'] > 0): ?>
            <button class="btn-primary btn-add-cart" data-id="<?= $produit['id_product'] ?>">Ajouter au panier</button>
        <?php endif; ?>
    </div>
</div>

<section class="reviews-section">
    <h2>Avis des fans</h2>
    <?php if (isset($_SESSION['user_id'])): ?>
        <form action="avis.php" method="POST" class="review-form">
            <input type="hidden" name="id_product" value="<?= $produit['id_product'] ?>">
            <label for="value_">Votre note (1 à 5) :</label>
            <select name="value_" id="value_" required>
                <option value="5">★★★★★ (5/5)</option>
                <option value="4">★★★★☆ (4/5)</option>
                <option value="3">★★★☆☆ (3/5)</option>
                <option value="2">★★☆☆☆ (2/5)</option>
                <option value="1">★☆☆☆☆ (1/5)</option>
            </select>
            <button type="submit" class="btn-primary">Noter ce produit</button>
        </form>
    <?php else: ?>
        <p><a href="connexion.php">Connectez-vous</a> pour noter ce produit.</p>
    <?php endif; ?>

    <div class="reviews-list">
        <?php foreach ($reviews as $rev): ?>
            <div class="review-item">
                <strong><?= htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']) ?></strong> : 
                <?php $noteAvis = max(0, min(5, (int)round((float)$rev['value_']))); ?>
                <span><?= str_repeat('★', $noteAvis) . str_repeat('☆', 5 - $noteAvis) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
