<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/helpers/upload.php';
require_once __DIR__ . '/../../src/models/Product.php';
require_once __DIR__ . '/../../src/models/Licence.php';
require_once __DIR__ . '/../../src/models/Seller.php';
requireAdmin();

$productModel = new Product();
$licenceModel = new Licence();
$sellerModel  = new Seller();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            $productModel->delete((int)$_POST['id']);
            $message = 'Produit supprimé.';
        } elseif ($action === 'save') {
            $id          = (int)($_POST['id'] ?? 0);
            $name        = trim($_POST['name'] ?? '');
            $desc        = trim($_POST['desc_'] ?? '');
            $prix        = (float)($_POST['prix'] ?? 0);
            $quantity    = (int)($_POST['quantity'] ?? 0);
            $lisenceIds  = array_map('intval', $_POST['lisences'] ?? []);
            $sellerIds   = array_map('intval', $_POST['sellers'] ?? []);
            $image       = null;

            if ($name === '') {
                throw new RuntimeException('Le nom du produit est obligatoire.');
            }
            if (!$lisenceIds) {
                throw new RuntimeException('Choisissez au moins une licence.');
            }
            if (!$sellerIds) {
                throw new RuntimeException('Choisissez au moins un vendeur.');
            }

            if (!empty($_FILES['image']['name'])) {
                $up = uploadProductImage($_FILES['image']);
                if (!$up['success']) {
                    throw new RuntimeException($up['error']);
                }
                $image = $up['filename'];
            }

            if ($id > 0) {
                $productModel->update($id, $name, $desc, $prix, $quantity, $lisenceIds, $sellerIds, $image);
                $message = 'Produit modifié.';
            } else {
                $productModel->create($name, $desc, $prix, $quantity, $lisenceIds, $sellerIds, $image);
                $message = 'Produit ajouté.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $product = $productModel->getById((int)$_GET['edit']);
    if ($product) {
        $edit = $product;
        $edit['lisence_ids'] = array_column($product['liscences'], 'id_lisence');
        $edit['seller_ids']  = array_column($product['sellers'], 'id_seller');
    }
}

$produits = $productModel->getAll();
$licences = $licenceModel->getAll();
$sellers  = $sellerModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Produits - LootVerse</title>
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
        </nav>
    </header>
    <main class="admin-container">
        <h1>Produits (<?= count($produits) ?>)</h1>
        <?php if ($message): ?><p class="admin-msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="admin-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <h2><?= $edit ? 'Modifier le produit' : 'Ajouter un produit' ?></h2>
        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_product'] : 0 ?>">

            <label>Nom
                <input type="text" name="name" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
            </label>
            <label>Description
                <input type="text" name="desc_" value="<?= htmlspecialchars($edit['desc_'] ?? '') ?>">
            </label>
            <label>Prix (€)
                <input type="number" name="prix" step="0.01" min="0" value="<?= $edit ? (float)$edit['prix'] : '' ?>" required>
            </label>
            <label>Quantité
                <input type="number" name="quantity" min="0" value="<?= $edit ? (int)$edit['quantity'] : '0' ?>" required>
            </label>
            <label>Image (JPG, PNG, WEBP)
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                <?php if ($edit && !empty($edit['image_url'])): ?>
                    <span class="admin-hint">Image actuelle : <?= htmlspecialchars(basename(parse_url($edit['image_url'], PHP_URL_PATH) ?: '')) ?></span>
                <?php endif; ?>
            </label>

            <fieldset>
                <legend>Licences</legend>
                <?php foreach ($licences as $l): ?>
                    <label class="admin-check">
                        <input type="checkbox" name="lisences[]" value="<?= $l['id_lisence'] ?>"
                            <?= $edit && in_array((int)$l['id_lisence'], array_map('intval', $edit['lisence_ids']), true) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($l['name']) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset>
                <legend>Vendeurs</legend>
                <?php foreach ($sellers as $s): ?>
                    <label class="admin-check">
                        <input type="checkbox" name="sellers[]" value="<?= $s['id_seller'] ?>"
                            <?= $edit && in_array((int)$s['id_seller'], array_map('intval', $edit['seller_ids']), true) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($s['name']) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div class="admin-actions">
                <button type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
                <?php if ($edit): ?><a href="produits.php" class="admin-link">Annuler</a><?php endif; ?>
            </div>
        </form>

        <table>
            <thead>
                <tr><th>ID</th><th>Nom</th><th>Prix</th><th>Quantité</th><th>Note</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                <tr>
                    <td><?= $p['id_product'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= number_format($p['prix'], 2, ',', ' ') ?> €</td>
                    <td><?= $p['quantity'] ?></td>
                    <td>★ <?= number_format($p['note'], 1) ?></td>
                    <td>
                        <a href="produits.php?edit=<?= $p['id_product'] ?>" class="btn-edit">Modifier</a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce produit ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $p['id_product'] ?>">
                            <button type="submit" class="btn-danger">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
