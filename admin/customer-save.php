<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
verify_csrf();

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT) ?: 0;
$field = static fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$name = $field('name');
$username = $field('username');
$email = mb_strtolower($field('email'), 'UTF-8');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$confirmation = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
$returnTo = $action === 'update' && $id ? 'customers.php?edit=' . $id . '#customer-form' : 'customers.php#customer-form';

if (!in_array($action, ['create', 'update'], true)
    || ($action === 'update' && !$id)
    || mb_strlen($name) < 2 || mb_strlen($name) > 100
    || preg_match('/[\x00-\x1F\x7F]/u', $name)
    || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)
    || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || ($action === 'create' && $password === '')
    || ($password !== '' && (!hash_equals($password, $confirmation) || password_policy_error($password)))
    || ($password === '' && $confirmation !== '')) {
    set_flash('Vérifie le nom, le nom d’utilisateur, l’e-mail et le mot de passe.');
    redirect($returnTo);
}

try {
    if ($action === 'update') {
        $check = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer'");
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            set_flash('Ce compte client est introuvable.');
            redirect('customers.php');
        }
        if ($password === '') {
            $stmt = $pdo->prepare("UPDATE users SET name=?,username=?,email=? WHERE id=? AND role='customer'");
            $stmt->execute([$name, $username, $email, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?,username=?,email=?,password_hash=? WHERE id=? AND role='customer'");
            $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $id]);
        }
        $event = 'customer_updated';
        $message = 'Le compte client a été modifié.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO users(name,username,email,password_hash,role) VALUES(?,?,?,?,'customer')");
        $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $event = 'customer_created';
        $message = 'Le compte client a été créé.';
    }
    try { log_event($pdo, (int)current_user()['id'], $event); }
    catch (Throwable $loggingError) { error_log('AutoBoutique could not record a customer management event.'); }
    set_flash($message);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        set_flash('Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé.');
    } else {
        error_log('AutoBoutique customer save failed: ' . $exception->getMessage());
        set_flash('La modification du client a échoué. Réessaie.');
    }
}
redirect($returnTo);
