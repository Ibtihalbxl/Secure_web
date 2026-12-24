<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
verify_csrf();
$id = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('Compte client invalide.');
    redirect('customers.php');
}

try {
    $pdo->beginTransaction();
    $customer = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='customer' FOR UPDATE");
    $customer->execute([$id]);
    if (!$customer->fetchColumn()) {
        $pdo->rollBack();
        set_flash('Ce compte client est introuvable.');
        redirect('customers.php');
    }
    $orders = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?');
    $orders->execute([$id]);
    if ((int)$orders->fetchColumn() > 0) {
        $pdo->rollBack();
        set_flash('Suppression refusée : ce client a des commandes dans son historique.');
        redirect('customers.php');
    }
    $movements = $pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE admin_id=?');
    $movements->execute([$id]);
    if ((int)$movements->fetchColumn() > 0) {
        $pdo->rollBack();
        set_flash('Suppression refusée : ce compte est lié à un historique de stock.');
        redirect('customers.php');
    }
    $delete = $pdo->prepare("DELETE FROM users WHERE id=? AND role='customer'");
    $delete->execute([$id]);
    log_event($pdo, (int)current_user()['id'], 'customer_deleted');
    $pdo->commit();
    set_flash('Le compte client a été supprimé.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('AutoBoutique customer deletion failed: ' . $exception->getMessage());
    set_flash('La suppression du client a échoué. Réessaie.');
}
redirect('customers.php');
