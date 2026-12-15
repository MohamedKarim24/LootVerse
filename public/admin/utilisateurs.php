<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../src/helpers/auth.php';
require_once __DIR__ . '/../../src/models/User.php';
require_once __DIR__ . '/../../src/models/Role.php';
requireAdmin();

$userModel = new User();
$roleModel = new Role();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'delete') {
            if ($id === (int)($_SESSION['user_id'] ?? 0)) {
                throw new RuntimeException('Impossible de supprimer votre propre compte.');
            }
            $userModel->delete($id);
            $message = 'Utilisateur supprimé.';
        } elseif ($action === 'role') {
            if ($id === (int)($_SESSION['user_id'] ?? 0)) {
                throw new RuntimeException('Impossible de modifier votre propre rôle.');
            }
            $userModel->updateRole($id, (int)($_POST['id_role'] ?? 0));
            $message = 'Rôle mis à jour.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$users = $userModel->getAll();
$roles = $roleModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Utilisateurs - LootVerse</title>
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
        <h1>Utilisateurs (table user_)</h1>
        <?php if ($message): ?><p class="admin-msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="admin-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <table>
            <thead><tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id_user'] ?></td>
                    <td><?= htmlspecialchars($u['last_name']) ?></td>
                    <td><?= htmlspecialchars($u['first_name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="id" value="<?= $u['id_user'] ?>">
                            <select name="id_role">
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id_role'] ?>" <?= (int)$r['id_role'] === (int)$u['id_role'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn-edit">Enregistrer</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id_user'] ?>">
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
