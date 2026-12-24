<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = 'Connexion';
$basePath = '../';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = is_string($_POST['identifier'] ?? null) ? trim($_POST['identifier']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        // Accepte l’ancien schéma (password, e-mail seulement) et le schéma migré.
        $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $passwordColumn = in_array('password_hash', $columns, true) ? 'password_hash' : (in_array('password', $columns, true) ? 'password' : null);
        if ($passwordColumn === null || !in_array('email', $columns, true) || !in_array('role', $columns, true)) {
            throw new RuntimeException('Users schema requires migration.');
        }
        $usernameSelect = in_array('username', $columns, true) ? 'username' : 'email AS username';
        $where = in_array('username', $columns, true) ? 'email=? OR username=?' : 'email=?';
        $stmt = $pdo->prepare("SELECT id,name,$usernameSelect,email,$passwordColumn AS password_hash,role FROM users WHERE $where LIMIT 1");
        $stmt->execute(in_array('username', $columns, true) ? [$identifier, $identifier] : [$identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string)$user['password_hash'])) {
            session_regenerate_id(true);
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            if ($user['role'] === 'customer' && in_array('cart', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), true)) {
                merge_customer_cart($pdo, (int)$user['id']);
            }
            try { log_event($pdo, (int)$user['id'], 'login_success'); }
            catch (Throwable $loggingError) { error_log('AutoBoutique could not record a login event.'); }
            redirect($user['role'] === 'admin' ? '../admin/index.php' : '../index.php');
        }
        try { log_event($pdo, null, 'login_failed'); }
        catch (Throwable $loggingError) { error_log('AutoBoutique could not record a failed login event.'); }
        $error = 'E-mail/nom d’utilisateur ou mot de passe incorrect.';
    } catch (Throwable $exception) {
        error_log('AutoBoutique login failed because the user schema is unavailable: ' . $exception->getMessage());
        $error = 'La base de données doit être mise à jour. Consulte README.md puis exécute les migrations indiquées.';
    }
}

require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Connexion</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>E-mail ou nom d’utilisateur<input name="identifier" required maxlength="190" autocomplete="username"></label>
<label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
<button class="button" type="submit">Se connecter</button>
</form>
<p>Pas encore de compte ? <a href="register.php">Inscris-toi</a>.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
