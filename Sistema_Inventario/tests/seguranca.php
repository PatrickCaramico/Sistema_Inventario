<?php

declare(strict_types=1);

// Teste de integracao: sobe o servidor embutido do PHP e usa o sistema por HTTP.
// APAGA as tabelas do banco indicado em DB_DATABASE (nome deve terminar em _test).

const BASE = 'http://127.0.0.1:8099/';
const EMAIL = 'admin@example.test';

$database = (string) getenv('DB_DATABASE');
if (!str_ends_with($database, '_test')) {
    fwrite(STDERR, "Defina DB_DATABASE com um nome terminado em _test.\n");
    exit(2);
}

$password = bin2hex(random_bytes(12));
putenv('INITIAL_ADMIN_EMAIL=' . EMAIL);
putenv('INITIAL_ADMIN_PASSWORD=' . $password);
putenv('SEED_DEMO_PRODUCTS=false');

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;charset=utf8mb4', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306'),
    getenv('DB_USERNAME') ?: 'root',
    getenv('DB_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
$pdo->exec("USE `$database`");
$pdo->exec('DROP TABLE IF EXISTS audit_logs, products, users');

$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:8099', '-t', dirname(__DIR__)], [2 => ['file', '/dev/null', 'w']], $pipes);
register_shutdown_function(static fn () => proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8099); $i++) {
    usleep(100000);
}

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo($ok ? 'ok    ' : 'FALHOU'), ' ', $name, PHP_EOL;
    $failures += $ok ? 0 : 1;
}

/** @return array{status:int, headers:string, body:string} */
function request(CurlHandle $browser, string $path, ?array $post = null): array
{
    curl_setopt_array($browser, [
        CURLOPT_URL => BASE . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPGET => $post === null,
    ]);
    if ($post !== null) {
        curl_setopt($browser, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = (string) curl_exec($browser);
    $size = curl_getinfo($browser, CURLINFO_HEADER_SIZE);

    return ['status' => curl_getinfo($browser, CURLINFO_RESPONSE_CODE), 'headers' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
}

function newBrowser(): CurlHandle
{
    $browser = curl_init();
    curl_setopt($browser, CURLOPT_COOKIEFILE, '');
    return $browser;
}

function tokenFrom(string $body): string
{
    return preg_match('/name="csrf_token" value="([0-9a-f]{64})"/', $body, $m) ? $m[1] : '';
}

function sessionId(CurlHandle $browser): string
{
    return preg_match('/PHPSESSID\t(\S+)/', implode("\n", curl_getinfo($browser, CURLINFO_COOKIELIST)), $m) ? $m[1] : '';
}

$browser = newBrowser();
$login = request($browser, 'login.php');
$credentials = ['email' => EMAIL, 'password' => $password];

check('tela de login abre e nao mostra credenciais', $login['status'] === 200 && !str_contains($login['body'], '123456') && !str_contains($login['body'], 'inventario.com'));
check('cookie de sessao HttpOnly e SameSite', (bool) preg_match('/^Set-Cookie: PHPSESSID=.*HttpOnly.*SameSite=Lax/mi', $login['headers']));
check('login sem token responde 403', request($browser, 'login.php', $credentials)['status'] === 403);

$before = sessionId($browser);
$done = request($browser, 'login.php', $credentials + ['csrf_token' => tokenFrom($login['body'])]);
check('login com token entra no painel', $done['status'] === 302 && str_contains($done['headers'], 'Location: painel.php'));
check('ID da sessao muda no login', $before !== '' && sessionId($browser) !== $before);
check('nenhum usuario alem do administrador inicial', (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1);
check('sem produtos de exemplo por padrao', (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0);

$panel = request($browser, 'painel.php');
$token = tokenFrom($panel['body']);
$payload = "</script><script>alert('x')</script>";
$product = ['action' => 'save_product', 'name' => $payload, 'category' => $payload, 'price' => '10', 'quantity' => '1'];
$countProducts = static fn (): int => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

check('POST sem token responde 403', request($browser, 'painel.php', $product)['status'] === 403);
check('POST com token errado responde 403', request($browser, 'painel.php', $product + ['csrf_token' => str_repeat('0', 64)])['status'] === 403);
check('POST com token em formato de lista responde 403', request($browser, 'painel.php', $product + ['csrf_token' => ['x']])['status'] === 403);
check('POST recusado nao grava nada', $countProducts() === 0);

$saved = request($browser, 'painel.php', $product + ['csrf_token' => $token]);
check('POST com token grava', $saved['status'] === 200 && $countProducts() === 1);

$body = request($browser, 'painel.php')['body'];
check('payload de script aparece como texto', !str_contains($body, $payload) && str_contains($body, '\u003C\/script\u003E'));
preg_match_all('/<form method="post".*?<\/form>/s', $body . request($browser, 'painel.php?secao=usuarios')['body'], $forms);
$withoutToken = array_filter($forms[0], static fn (string $form): bool => tokenFrom($form) === '');
check('todo formulario POST tem token', count($forms[0]) >= 5 && $withoutToken === []);

request($browser, 'logout.php');
check('logout por GET nao encerra a sessao', request($browser, 'painel.php')['status'] === 200);
check('logout sem token responde 403', request($browser, 'logout.php', ['reason' => 'logout'])['status'] === 403);
$out = request($browser, 'logout.php', ['reason' => 'timeout', 'csrf_token' => $token]);
check('logout com token encerra', str_contains($out['headers'], 'Location: login.php?status=timeout') && request($browser, 'painel.php')['status'] === 302);

echo $failures === 0 ? "\nTudo certo.\n" : "\n$failures falha(s).\n";
exit($failures === 0 ? 0 : 1);
