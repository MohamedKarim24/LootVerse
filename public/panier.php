<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/models/UserProduct.php';
require_once __DIR__ . '/../src/models/Product.php';

$upModel = new UserProduct();

// Gestion AJAX ajout/suppression panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $idProduct = (int)($_POST['id'] ?? 0);
    $count = 0;

    try {
        if (isset($_SESSION['user_id'])) {
            if ($_POST['action'] === 'add' && $idProduct > 0) {
                $upModel->addToCart($_SESSION['user_id'], $idProduct, 1);
            } elseif ($_POST['action'] === 'remove' && $idProduct > 0) {
                $upModel->removeFromCart($_SESSION['user_id'], $idProduct);
            }
            $count = $upModel->countCartItems($_SESSION['user_id']);
        } else {
            if (!isset($_SESSION['panier_temp'])) $_SESSION['panier_temp'] = [];
            if ($_POST['action'] === 'add' && $idProduct > 0) {
                $_SESSION['panier_temp'][$idProduct] = ($_SESSION['panier_temp'][$idProduct] ?? 0) + 1;
            } elseif ($_POST['action'] === 'remove' && isset($_SESSION['panier_temp'][$idProduct])) {
                unset($_SESSION['panier_temp'][$idProduct]);
            }
            $count = array_sum($_SESSION['panier_temp']);
        }

        echo json_encode(['success' => true, 'count' => $count]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage(), 'count' => $count]);
    }
    exit;
}

$pageTitle = "Mon Panier";
require_once __DIR__ . '/../includes/header.php';

$articles = [];
$total = 0;

if (isset($_SESSION['user_id'])) {
    $articles = $upModel->getCart($_SESSION['user_id']);
    foreach ($articles as &$art) {
        $art['sous_total'] = $art['prix'] * $art['quantite'];
        $total += $art['sous_total'];
    }
    unset($art);
} elseif (!empty($_SESSION['panier_temp'])) {
    $productModel = new Product();
    foreach ($_SESSION['panier_temp'] as $pid => $qte) {
        $prod = $productModel->getById($pid);
        if ($prod) {
            $prod['quantite'] = $qte;
            $prod['sous_total'] = $prod['prix'] * $qte;
            $total += $prod['sous_total'];
            $articles[] = $prod;
        }
    }
}
?>

<h1>Mon Panier</h1>
<?php if (empty($articles)): ?>
    <p>Votre panier est vide. <a href="catalogue.php">Découvrir nos goodies</a></p>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr>
                <th>Produit</th>
                <th>Prix unitaire</th>
                <th>Quantité</th>
                <th>Sous-total</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['prix'], 2, ',', ' ') ?> €</td>
                    <td><?= $item['quantite'] ?></td>
                    <td><?= number_format($item['sous_total'], 2, ',', ' ') ?> €</td>
                    <td>
                        <button type="button" class="btn-primary btn-remove-cart" data-id="<?= (int)$item['id_product'] ?>">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="cart-summary">
        <h3>Total à payer : <?= number_format($total, 2, ',', ' ') ?> €</h3>
        <a href="paiement.php" class="btn-primary">Passer au paiement</a>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
