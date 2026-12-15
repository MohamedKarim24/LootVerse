<?php
$pageTitle = "Connexion / Inscription";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../src/models/User.php';
require_once __DIR__ . '/../src/models/UserProduct.php';

$userModel = new User();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $user = $userModel->login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '');
        if ($user) {
            $_SESSION['user_id']    = $user['id_user'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name']  = $user['last_name'];
            $_SESSION['role_name']  = $user['role_name'];

            // Synchronisation du panier temporaire vers user_product
            if (!empty($_SESSION['panier_temp'])) {
                $upModel = new UserProduct();
                foreach ($_SESSION['panier_temp'] as $pid => $qte) {
                    $upModel->addToCart($user['id_user'], $pid, $qte);
                }
                unset($_SESSION['panier_temp']);
            }

            header('Location: index.php');
            exit;
        } else {
            $message = "Email ou mot de passe incorrect.";
        }
    } elseif (isset($_POST['register'])) {
        $lastName  = trim($_POST['last_name'] ?? '');
        $firstName = trim($_POST['first_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';

        if ($lastName === '' || $firstName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Veuillez saisir un nom, un prénom et un email valide.";
        } elseif (strlen($password) < 6) {
            $message = "Le mot de passe doit contenir au moins 6 caractères.";
        } else {
            try {
                if ($userModel->register($lastName, $firstName, $email, $password, 3)) {
                    $message = "Compte créé avec succès ! Vous pouvez vous connecter.";
                }
            } catch (Throwable $e) {
                $message = $e->getMessage();
            }
        }
    }
}
?>

<?php if ($message): ?><p class="alert"><?= htmlspecialchars($message) ?></p><?php endif; ?>

<div class="auth-grid">
    <form method="POST" class="auth-box">
        <h2>Se connecter</h2>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <button type="submit" name="login" class="btn-primary">Connexion</button>
    </form>

    <form method="POST" class="auth-box">
        <h2>Créer un compte</h2>
        <input type="text" name="first_name" placeholder="Prénom" required>
        <input type="text" name="last_name" placeholder="Nom" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <button type="submit" name="register" class="btn-primary">S'inscrire</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
