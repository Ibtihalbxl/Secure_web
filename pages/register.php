<?php
$pageTitle = 'Inscription';
$basePath = '../';
require __DIR__ . '/../includes/header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $emailInput = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || preg_match('/[\x00-\x1F\x7F]/u', $name)) $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $username)) $errors[] = 'Le nom d’utilisateur doit contenir 3 à 50 caractères (lettres, chiffres, point, tiret ou tiret bas).';
    if (!$email || strlen((string)$email) > 190) $errors[] = 'Adresse e-mail invalide.';
    if ($passwordError = password_policy_error($password)) $errors[] = $passwordError;
    if (!hash_equals($password, $passwordConfirm)) $errors[] = 'Les deux mots de passe ne correspondent pas.';
    if (!$errors) {
        $check = $pdo->prepare('SELECT email,username FROM users WHERE email=? OR username=?');
        $check->execute([$email, $username]);
        $existing = $check->fetch();
        if ($existing && strcasecmp($existing['email'], $email) === 0) $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        elseif ($existing) $errors[] = 'Ce nom d’utilisateur est déjà pris.';
        else {
            $stmt = $pdo->prepare("INSERT INTO users (name,username,email,password_hash,role) VALUES (?,?,?,?, 'customer')");
            $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            set_flash('Compte créé. Tu peux maintenant te connecter.');
            redirect('login.php');
        }
    }
}
?>
<section class="form-panel">
<h1>Créer un compte</h1>
<?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Nom complet<input name="name" required maxlength="100" value="<?= e(is_string($_POST['name'] ?? null) ? $_POST['name'] : '') ?>"></label>
<label>Nom d’utilisateur<input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" autocomplete="username" value="<?= e(is_string($_POST['username'] ?? null) ? $_POST['username'] : '') ?>"></label>
<label>E-mail<input type="email" name="email" required maxlength="190" value="<?= e(is_string($_POST['email'] ?? null) ? $_POST['email'] : '') ?>"></label>
<label>Mot de passe<input type="password" name="password" required minlength="12" maxlength="256" autocomplete="new-password"></label>
<label>Confirmer le mot de passe<input type="password" name="password_confirm" required minlength="12" maxlength="256" autocomplete="new-password"></label>
<button class="button">S'inscrire</button>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
