<?php
declare(strict_types=1);

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) $localConfig = [];
$host = getenv('AUTO_DB_HOST') ?: ($localConfig['host'] ?? '127.0.0.1');
$port = (int)(getenv('AUTO_DB_PORT') ?: ($localConfig['port'] ?? 3306));
$dbname = getenv('AUTO_DB_NAME') ?: ($localConfig['dbname'] ?? 'autoboutique_db');
$username = getenv('AUTO_DB_USER') ?: ($localConfig['username'] ?? 'autoboutique_app');
$password = getenv('AUTO_DB_PASSWORD') ?: ($localConfig['password'] ?? '');

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('AutoBoutique database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Le service est temporairement indisponible. Réessaie plus tard.');
}
