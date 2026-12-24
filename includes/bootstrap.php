<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

set_exception_handler(static function (Throwable $exception): void {
    error_log('AutoBoutique uncaught request error: ' . $exception->getMessage());
    http_response_code(500);
    $schemaMismatch = $exception instanceof PDOException
        && (($exception->errorInfo[0] ?? (string)$exception->getCode()) === '42S22');
    $message = $schemaMismatch
        ? 'La base de données ne contient pas encore toutes les colonnes utilisées par cette page. Applique les migrations du README, puis recharge.'
        : 'Une erreur a empêché le chargement de cette page. Consulte le journal PHP du serveur pour le diagnostic.';
    if (!headers_sent()) header('Content-Type: text/html; charset=UTF-8');
    echo '<main style="max-width:720px;margin:10vh auto;padding:28px;font:16px/1.6 Arial,sans-serif;color:#242833">'
        . '<h1 style="color:#b34725">Cette action n’a pas abouti</h1><p>' . e($message) . '</p>'
        . '<p><a href="/Autoboutique/admin/index.php">Retour à l’administration</a></p></main>';
});
