<?php

declare(strict_types=1);

// Apoio dos testes de integracao: sobe o servidor embutido do PHP e usa o sistema por HTTP.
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
$pdo->exec('DROP TABLE IF EXISTS login_attempts, audit_logs, products, users');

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

function location(array $response): string
{
    return preg_match('/^Location: (.+)$/mi', $response['headers'], $m) ? trim($m[1]) : '';
}

function login(CurlHandle $browser, string $email, string $password): array
{
    $token = tokenFrom(request($browser, 'login.php')['body']);

    return request($browser, 'login.php', ['email' => $email, 'password' => $password, 'csrf_token' => $token]);
}

/** Envia o formulario como o navegador e abre a pagina para onde ele redireciona. */
function submit(CurlHandle $browser, array $fields, string $path = 'painel.php'): array
{
    $token = tokenFrom(request($browser, 'painel.php')['body']);
    $response = request($browser, $path, $fields + ['csrf_token' => $token]);
    $location = location($response);

    return ['status' => $response['status'], 'location' => $location, 'body' => $location === '' ? '' : request($browser, $location)['body']];
}

function finish(): never
{
    global $failures;
    echo $failures === 0 ? "\nTudo certo.\n" : "\n$failures falha(s).\n";
    exit($failures === 0 ? 0 : 1);
}
