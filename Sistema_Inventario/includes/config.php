<?php

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/format.php';

startSecureSession();

loadEnvironment();

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
}

function loadEnvironment(): void
{
    $root = dirname(__DIR__);
    $files = [$root . '/.env', $root . '/.env.local'];

    foreach ($files as $file) {
        if (!is_file($file)) {
            continue;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            continue;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $trimmed, 2);
            $name = trim($name);
            $value = trim($value);

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            if ($name !== '' && env($name) === null) {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $database = env('DB_DATABASE', 'Sistema_Inventario');
    $username = env('DB_USERNAME', 'root');
    $password = env('DB_PASSWORD', '');

    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('A extensao pdo_mysql nao esta habilitada no PHP. Ative no php.ini para usar MySQL.');
    }

    try {
        $pdo = connectMySql($host, $port, $database, $username, $password);
    } catch (PDOException $e) {
        $errorCode = (string) ($e->errorInfo[1] ?? '');

        if ($errorCode !== '1049') {
            throw $e;
        }

        ensureDatabaseExists($host, $port, $database, $username, $password);
        $pdo = connectMySql($host, $port, $database, $username, $password);
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    initializeDatabase($pdo);

    return $pdo;
}

function connectMySql(string $host, string $port, string $database, string $username, string $password): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);
    return new PDO($dsn, $username, $password);
}

function ensureDatabaseExists(string $host, string $port, string $database, string $username, string $password): void
{
    $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
    $rootPdo = new PDO($rootDsn, $username, $password);
    $rootPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $safeDbName = str_replace('`', '``', $database);
    $rootPdo->exec('CREATE DATABASE IF NOT EXISTS `' . $safeDbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

function initializeDatabase(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT "funcionario",
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    ensureRoleColumn($pdo);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(190) NOT NULL,
            category VARCHAR(120) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT chk_price_non_negative CHECK (price >= 0),
            CONSTRAINT chk_quantity_non_negative CHECK (quantity >= 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_name VARCHAR(120) NOT NULL,
            action VARCHAR(60) NOT NULL,
            entity_type VARCHAR(20) NULL,
            entity_id INT NULL,
            details TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_created_at (created_at),
            INDEX idx_audit_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    ensureAuditEntityColumns($pdo);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_key CHAR(64) NOT NULL,
            ip_key CHAR(64) NOT NULL,
            attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_attempt_account (account_key, attempted_at),
            INDEX idx_attempt_ip (ip_key, attempted_at),
            INDEX idx_attempt_date (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    createInitialAdmin($pdo);

    if (env('SEED_DEMO_PRODUCTS', 'false') !== 'true') {
        return;
    }

    $checkProducts = $pdo->query('SELECT COUNT(*) AS total FROM products')->fetch();
    if ((int) ($checkProducts['total'] ?? 0) === 0) {
        $seedProducts = [
            ['Mouse Gamer N12', 'Mouses', 129.90, 12],
            ['Teclado Mecanico K82', 'Teclados', 319.50, 4],
            ['Monitor UltraView 24', 'Monitores', 899.00, 7],
            ['Notebook Core i5 Pro', 'Notebooks', 3799.99, 3],
            ['Cabo HDMI 2m', 'Cabos', 34.90, 25],
        ];

        $seedStmt = $pdo->prepare('INSERT INTO products (name, category, price, quantity) VALUES (:name, :category, :price, :quantity)');
        foreach ($seedProducts as $product) {
            $seedStmt->execute([
                ':name' => $product[0],
                ':category' => $product[1],
                ':price' => $product[2],
                ':quantity' => $product[3],
            ]);
        }
    }
}

/** Cria o primeiro administrador a partir do ambiente, so se ainda nao houver usuarios. */
function createInitialAdmin(PDO $pdo): void
{
    $email = env('INITIAL_ADMIN_EMAIL');
    $password = env('INITIAL_ADMIN_PASSWORD');

    if ($email === null || $password === null) {
        return;
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
        return;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < MIN_PASSWORD_LENGTH) {
        throw new RuntimeException('INITIAL_ADMIN_EMAIL deve ser valido e INITIAL_ADMIN_PASSWORD deve ter 12 caracteres ou mais.');
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
    $stmt->execute([
        ':name' => 'Administrador',
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':role' => 'admin',
    ]);
}

function ensureRoleColumn(PDO $pdo): void
{
    $columnStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
    $column = $columnStmt->fetch();

    if ($column) {
        return;
    }

    $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'funcionario' AFTER password_hash");

    $updateAdmin = $pdo->prepare('UPDATE users SET role = :role WHERE email = :email');
    $updateAdmin->execute([
        ':role' => 'admin',
        ':email' => 'admin@inventario.com',
    ]);
}

/** Bancos antigos guardavam IDs de usuario em product_id. Os registros sao mantidos. */
function ensureAuditEntityColumns(PDO $pdo): void
{
    if (!$pdo->query("SHOW COLUMNS FROM audit_logs LIKE 'product_id'")->fetch()) {
        return;
    }

    $pdo->exec('ALTER TABLE audit_logs CHANGE product_id entity_id INT NULL, ADD COLUMN entity_type VARCHAR(20) NULL AFTER action');
    $pdo->exec("UPDATE audit_logs SET entity_type = IF(action IN ('create_user', 'update_user', 'delete_user'), 'user', 'product') WHERE entity_id IS NOT NULL");
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function sessionTimeoutSeconds(): int
{
    $raw = env('SESSION_TIMEOUT_SECONDS', '1800');
    $seconds = (int) ($raw ?? '1800');

    return $seconds >= 60 ? $seconds : 1800;
}

function sessionRemainingSeconds(): int
{
    $timeout = sessionTimeoutSeconds();
    $lastActivity = (int) ($_SESSION['last_activity_at'] ?? 0);

    if ($lastActivity <= 0) {
        return $timeout;
    }

    $remaining = $timeout - (time() - $lastActivity);
    return $remaining > 0 ? $remaining : 0;
}

function destroySessionAndCookies(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    if (sessionRemainingSeconds() <= 0) {
        destroySessionAndCookies();
        header('Location: login.php?status=timeout');
        exit;
    }

    $_SESSION['last_activity_at'] = time();

    if (!isset($_SESSION['login_at'])) {
        $_SESSION['login_at'] = time();
    }
}

/** Muda quando a senha muda, o que encerra as sessoes abertas com a senha antiga. */
function credentialStamp(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

/** Le o usuario no banco a cada pagina: exclusao, troca de senha e de perfil valem na hora. */
function refreshCurrentUser(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT name, email, password_hash, role FROM users WHERE id = :id');
    $stmt->execute([':id' => currentUserId()]);
    $user = $stmt->fetch();

    if (!$user || !hash_equals(credentialStamp((string) $user['password_hash']), (string) ($_SESSION['credential'] ?? ''))) {
        destroySessionAndCookies();
        header('Location: login.php?status=changed');
        exit;
    }

    if ($user['role'] !== ($_SESSION['user_role'] ?? '')) {
        session_regenerate_id(true);
    }

    $_SESSION['user_name'] = (string) $user['name'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['user_role'] = (string) $user['role'];
}

function currentUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function currentUserName(): string
{
    return (string) ($_SESSION['user_name'] ?? 'Usuario');
}

function currentUserRole(): string
{
    $role = (string) ($_SESSION['user_role'] ?? 'funcionario');
    return $role === 'admin' ? 'admin' : 'funcionario';
}

function isAdmin(): bool
{
    return currentUserRole() === 'admin';
}
