<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function product_image_gallery(?string $image, string $name, string $basePath = ''): array {
    $name = mb_strtolower($name, 'UTF-8');
    $groups = [
        ['keywords' => ['housse', 'siège', 'siege'], 'files' => ['seat-cover-01.jpg', 'seat-cover-02.jpg', 'seat-cover-03.jpg']],
        ['keywords' => ['tapis', 'mat '], 'files' => ['floor-mats-01.jpg', 'floor-mats-02.jpg', 'floor-mats-03.jpg']],
        ['keywords' => ['support', 'téléphone', 'telephone'], 'files' => ['phone-holder-01.jpg', 'phone-holder-02.jpg', 'phone-holder-03.jpg']],
        ['keywords' => ['nettoyage', 'clean', 'entretien'], 'files' => ['cleaning-kit-01.jpg', 'cleaning-kit-02.jpg', 'cleaning-kit-03.jpg']],
    ];
    foreach ($groups as $group) {
        foreach ($group['keywords'] as $keyword) {
            if (str_contains($name, $keyword)) {
                return array_map(fn($file) => $basePath . 'assets/images/products/' . $file, $group['files']);
            }
        }
    }
    return $image ? [$image] : [];
}

function product_image_url(?string $image, string $name, string $basePath = ''): ?string {
    return product_image_gallery($image, $name, $basePath)[0] ?? null;
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($expected) || strlen($expected) !== 64 || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit('Requête refusée (jeton CSRF invalide).');
    }
}

function password_policy_error(string $password): ?string {
    if (strlen($password) < 12) return 'Le mot de passe doit contenir au moins 12 caractères.';
    if (strlen($password) > 256) return 'Le mot de passe ne peut pas dépasser 256 caractères.';
    $common = ['password123', 'password1234', '123456789012', 'qwerty123456', 'azerty123456', 'admin123456', 'motdepasse123', 'iloveyou123'];
    if (in_array(mb_strtolower($password, 'UTF-8'), $common, true) || preg_match('/^(.)\1{7,}$/u', $password)) {
        return 'Choisis un mot de passe moins courant et moins prévisible.';
    }
    $classes = (int)(bool)preg_match('/[a-z]/', $password)
        + (int)(bool)preg_match('/[A-Z]/', $password)
        + (int)(bool)preg_match('/[0-9]/', $password)
        + (int)(bool)preg_match('/[^a-zA-Z0-9]/', $password);
    if ($classes < 3) return 'Utilise au moins trois types de caractères : minuscules, majuscules, chiffres ou symboles.';
    return null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']['id']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function is_customer(): bool {
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'customer');
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('Connecte-toi pour continuer.');
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        redirect(str_contains($script, '/admin/') ? '../pages/login.php' : 'login.php');
    }
}

function require_admin(): void {
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Accès interdit.');
    }
}

function require_customer(): void {
    require_login();
    if (!is_customer()) {
        redirect('../admin/index.php');
    }
}

function set_flash(string $message): void {
    $_SESSION['flash'] = $message;
}

function get_flash(): ?string {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function log_event(PDO $pdo, ?int $userId, string $event): void {
    $stmt = $pdo->prepare('INSERT INTO security_logs (user_id, event, ip_address) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $event, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
}

function cart_count(): int {
    return array_sum($_SESSION['cart'] ?? []);
}

function load_customer_cart(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare('SELECT c.product_id,c.quantity,p.stock FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=? AND p.active=1');
    $stmt->execute([$userId]);
    $cart = [];
    foreach ($stmt->fetchAll() as $item) {
        $quantity = min((int)$item['quantity'], (int)$item['stock']);
        if ($quantity > 0) $cart[(int)$item['product_id']] = $quantity;
    }
    return $cart;
}

function persist_customer_cart(PDO $pdo, int $userId): void {
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM cart WHERE user_id=?')->execute([$userId]);
        if (!empty($_SESSION['cart'])) {
            $stockQuery = $pdo->prepare('SELECT stock FROM products WHERE id=? AND active=1');
            $insert = $pdo->prepare('INSERT INTO cart(user_id,product_id,quantity) VALUES(?,?,?)');
            foreach ($_SESSION['cart'] as $productId => $quantity) {
                $productId = (int)$productId;
                $stockQuery->execute([$productId]);
                $stock = $stockQuery->fetchColumn();
                if ($stock === false) continue;
                $quantity = min(max(0, (int)$quantity), (int)$stock);
                if ($quantity > 0) $insert->execute([$userId, $productId, $quantity]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function merge_customer_cart(PDO $pdo, int $userId): void {
    $cart = load_customer_cart($pdo, $userId);
    foreach (($_SESSION['cart'] ?? []) as $productId => $quantity) {
        $productId = (int)$productId;
        $cart[$productId] = (int)($cart[$productId] ?? 0) + max(0, (int)$quantity);
    }
    $_SESSION['cart'] = $cart;
    persist_customer_cart($pdo, $userId);
}
