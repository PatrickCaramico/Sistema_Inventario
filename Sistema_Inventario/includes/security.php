<?php

declare(strict_types=1);

function startSecureSession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $https = (string) ($_SERVER['HTTPS'] ?? '');

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https !== '' && strtolower($https) !== 'off',
    ]);
    session_start();
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/** Encerra com 403 se o POST nao trouxer o token da sessao. */
function requireCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';

    if (is_string($sent) && hash_equals(csrfToken(), $sent)) {
        return;
    }

    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><meta charset="UTF-8"><title>Pagina expirada</title>'
        . '<p>Esta pagina expirou e nada foi alterado. <a href="index.php">Voltar ao sistema</a></p></html>';
    exit;
}

/** JSON seguro dentro de <script>: um "</script>" nos dados nao fecha a tag. */
function jsonForScript(mixed $value): string
{
    return json_encode(
        $value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
}

const LOGIN_WINDOW_MINUTES = 15;
const LOGIN_MAX_PER_ACCOUNT = 5;
const LOGIN_MAX_PER_IP = 20;

/** @return array{account:string, ip:string} chaves sem guardar e-mail nem IP em texto */
function loginKeys(string $email): array
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    return ['account' => hash('sha256', strtolower($email) . '|' . $ip), 'ip' => hash('sha256', $ip)];
}

function loginIsBlocked(PDO $pdo, array $keys): bool
{
    $since = ' AND attempted_at > NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE';
    $stmt = $pdo->prepare(
        'SELECT (SELECT COUNT(*) FROM login_attempts WHERE account_key = :account' . $since . ') AS account_total,
                (SELECT COUNT(*) FROM login_attempts WHERE ip_key = :ip' . $since . ') AS ip_total'
    );
    $stmt->execute([':account' => $keys['account'], ':ip' => $keys['ip']]);
    $row = $stmt->fetch();

    return (int) $row['account_total'] >= LOGIN_MAX_PER_ACCOUNT || (int) $row['ip_total'] >= LOGIN_MAX_PER_IP;
}

/** Conta a tentativa antes de conferir a senha, para pedidos simultaneos nao passarem do limite. */
function recordLoginAttempt(PDO $pdo, array $keys): void
{
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    $pdo->prepare('INSERT INTO login_attempts (account_key, ip_key) VALUES (:account, :ip)')
        ->execute([':account' => $keys['account'], ':ip' => $keys['ip']]);
}

function clearLoginAttempts(PDO $pdo, array $keys): void
{
    $pdo->prepare('DELETE FROM login_attempts WHERE account_key = :account')->execute([':account' => $keys['account']]);
}

/** Redireciona com 303: atualizar a pagina seguinte nao repete o POST. */
function redirectAfterPost(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Guarda a mensagem (e o que foi digitado, em caso de erro) para a proxima pagina. */
function setFlash(string $type, string $message, array $form = []): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message, 'form' => $form];
}

/** @return array{type:string, message:string, form:array}|null */
function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}
