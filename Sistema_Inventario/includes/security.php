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
