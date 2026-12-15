<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/Seller.php';
requireAdmin();

$sellerModel = new Seller();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            $sellerModel->delete((int)$_POST['id']);
            $message = 'Vendeur supprimé.';
        } elseif ($action === 'save') {
            $id    = (int)($_POST['id'] ?? 0);
            $name  = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            if ($name === '' || $email === '') {
                throw new RuntimeException('Le nom et l\'email sont obligatoires.');
            }
            if ($id > 0) {
                $sellerModel->update($id, $name, $email, $_POST['phone'] ?? '', $_POST['desc_'] ?? '');
                $message = 'Vendeur modifié.';
            } else {
                $sellerModel->create($name, $email, $_POST['phone'] ?? '', $_POST['desc_'] ?? '');
                $message = 'Vendeur ajouté.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    foreach ($sellerModel->getAll() as $s) {
        if ((int)$s['id_seller'] === (int)$_GET['edit']) {
            $edit = $s;
            break;
        }
    }
}

$sellers = $sellerModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Vendeurs - LootVerse</title>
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
        <h1>Vendeurs / Fournisseurs (table seller)</h1>
        <?php if ($message): ?><p class="admin-msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="admin-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <h2><?= $edit ? 'Modifier le vendeur' : 'Ajouter un vendeur' ?></h2>
        <form method="POST" class="admin-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_seller'] : 0 ?>">
            <label>Nom
                <input type="text" name="name" placeholder="Nom du vendeur" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
            </label>
            <label>Email
                <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($edit['email'] ?? '') ?>" required>
            </label>
            <label>Téléphone
                <input type="text" name="phone" placeholder="Téléphone" value="<?= htmlspecialchars($edit['phone'] ?? '') ?>">
            </label>
            <label>Description
                <input type="text" name="desc_" placeholder="Description" value="<?= htmlspecialchars($edit['desc_'] ?? '') ?>">
            </label>
            <div class="admin-actions">
                <button type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
                <?php if ($edit): ?><a href="vendeurs.php" class="admin-link">Annuler</a><?php endif; ?>
            </div>
        </form>

        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($sellers as $s): ?>
                <tr>
                    <td><?= $s['id_seller'] ?></td>
                    <td><?= htmlspecialchars($s['name']) ?></td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><?= htmlspecialchars($s['phone']) ?></td>
                    <td>
                        <a href="vendeurs.php?edit=<?= $s['id_seller'] ?>" class="btn-edit">Modifier</a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce vendeur ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $s['id_seller'] ?>">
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
