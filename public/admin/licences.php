<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/Licence.php';
requireAdmin();

$licenceModel = new Licence();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            $licenceModel->delete((int)$_POST['id']);
            $message = 'Licence supprimée.';
        } elseif ($action === 'save') {
            $id   = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            if ($name === '') {
                throw new RuntimeException('Le nom de la licence est obligatoire.');
            }
            if ($id > 0) {
                $licenceModel->update($id, $name, $_POST['desc_'] ?? '');
                $message = 'Licence modifiée.';
            } else {
                $licenceModel->create($name, $_POST['desc_'] ?? '');
                $message = 'Licence ajoutée.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    foreach ($licenceModel->getAll() as $l) {
        if ((int)$l['id_lisence'] === (int)$_GET['edit']) {
            $edit = $l;
            break;
        }
    }
}

$licences = $licenceModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Licences - LootVerse</title>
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
        <h1>Licences (table liscence)</h1>
        <?php if ($message): ?><p class="admin-msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="admin-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <h2><?= $edit ? 'Modifier la licence' : 'Ajouter une licence' ?></h2>
        <form method="POST" class="admin-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_lisence'] : 0 ?>">
            <label>Nom
                <input type="text" name="name" placeholder="Nom de la licence (ex: Naruto)" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
            </label>
            <label>Description
                <input type="text" name="desc_" placeholder="Description" value="<?= htmlspecialchars($edit['desc_'] ?? '') ?>">
            </label>
            <div class="admin-actions">
                <button type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
                <?php if ($edit): ?><a href="licences.php" class="admin-link">Annuler</a><?php endif; ?>
            </div>
        </form>

        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Description</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($licences as $l): ?>
                <tr>
                    <td><?= $l['id_lisence'] ?></td>
                    <td><?= htmlspecialchars($l['name']) ?></td>
                    <td><?= htmlspecialchars($l['desc_']) ?></td>
                    <td>
                        <a href="licences.php?edit=<?= $l['id_lisence'] ?>" class="btn-edit">Modifier</a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cette licence ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $l['id_lisence'] ?>">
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
