
<?php
$pageTitle = "Accueil - Boutique Pop Culture & Goodies";

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/models/Product.php';

$productModel = new Product();
$produits = $productModel->getAll();

$imagesLogo = 'assets/images/logo/';
$imagesProduits = 'assets/images/produits/';
$imageDefaut = $imagesProduits . 'default-product.jpg';
?>

<section class="hero loot-hero">

    <div class="hero-text">

        <span class="hero-tag">
            Nouvelles collections
        </span>

        <h1>
            Collectionnez vos univers
            <span>préférés.</span>
        </h1>

        <p>
            Retrouvez les mugs, figurines, affiches et accessoires
            inspirés de vos films, séries et animés cultes.
        </p>

        <div class="hero-cta">

            <a href="catalogue.php" class="btn-primary">
                Découvrir la boutique
            </a>

            <a href="#nouveautes" class="btn-secondary">
                Voir les nouveautés
            </a>

        </div>

    </div>

    <div class="hero-visual">

        <img src="<?= $imagesLogo ?>hero.jpg"
             alt="Collection LootVerse">

    </div>

</section>

<section class="section-block">

    <div class="section-header">

        <h2>Explorer par catégorie</h2>

        <a href="catalogue.php" class="section-link">
            Tout découvrir →
        </a>

    </div>

    <div class="category-grid">

        <a href="catalogue.php?type=mug" class="category-card">

            <img src="<?= $imagesLogo ?>mugs.jpg"
                 alt="Mugs et tasses"
                 loading="lazy">

            <span>Mugs & Tasses</span>

        </a>

        <a href="catalogue.php?type=figurine" class="category-card">

            <img src="<?= $imagesLogo ?>figurines.jpg"
                 alt="Figurines"
                 loading="lazy">

            <span>Figurines & Statues</span>

        </a>

        <a href="catalogue.php?type=poster" class="category-card">

            <img src="<?= $imagesLogo ?>posters.jpg"
                 alt="Posters"
                 loading="lazy">

            <span>Posters & Affiches</span>

        </a>

        <a href="catalogue.php?type=accessoire" class="category-card">

            <img src="<?= $imagesLogo ?>accessoires.jpg"
                 alt="Accessoires"
                 loading="lazy">

            <span>Accessoires & Textiles</span>

        </a>

    </div>

</section>

<section class="section-block" id="nouveautes">

    <div class="section-header">

        <h2>Les dernières pépites</h2>

        <a href="catalogue.php" class="section-link">
            Voir le catalogue →
        </a>

    </div>

    <div class="product-grid">

        <?php if (empty($produits)): ?>

            <p>Aucun produit disponible pour le moment.</p>

        <?php endif; ?>

        <?php foreach ($produits as $produit): ?>

            <?php
            $image = trim($produit['image_url'] ?? '');

            if ($image === '') {
                $image = $imageDefaut;
            } elseif (
                !preg_match('~^(https?://|/|assets/)~i', $image)
            ) {
                $image = $imagesProduits . basename($image);
            }
            ?>

            <article class="product-card">

                <div class="product-thumb">

                    <span class="rating-badge">
                        ★ <?= number_format($produit['note'] ?? 0, 1) ?>/5
                    </span>

                    <a href="produit.php?id=<?= (int)$produit['id_product'] ?>">

                        <img
                            src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($produit['name'], ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='assets/images/produits/default-product.jpg';"
                        >

                    </a>

                </div>

                <div class="product-body">

                    <div class="product-licenses">

                        <?php foreach (($produit['liscences'] ?? []) as $lic): ?>

                            <span class="license-chip">

                                <?= htmlspecialchars($lic['name']) ?>

                            </span>

                        <?php endforeach; ?>

                    </div>

                    <h3 class="product-title">

                        <a href="produit.php?id=<?= (int)$produit['id_product'] ?>">

                            <?= htmlspecialchars($produit['name']) ?>

                        </a>

                    </h3>

                    <div class="product-meta">

                        <span class="product-price">

                            <?= number_format($produit['prix'], 2, ',', ' ') ?> €

                        </span>

                        <button
                            type="button"
                            class="btn-quick-add btn-add-cart"
                            data-id="<?= (int)$produit['id_product'] ?>">

                            + Ajouter

                        </button>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
