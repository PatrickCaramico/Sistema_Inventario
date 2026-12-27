<?php

declare(strict_types=1);

require __DIR__ . '/apoio.php';

$browser = newBrowser();
$login = request($browser, 'login.php');
$credentials = ['email' => EMAIL, 'password' => $password];

check('tela de login abre e nao mostra credenciais', $login['status'] === 200 && !str_contains($login['body'], '123456') && !str_contains($login['body'], 'inventario.com'));
check('cookie de sessao HttpOnly e SameSite', (bool) preg_match('/^Set-Cookie: PHPSESSID=.*HttpOnly.*SameSite=Lax/mi', $login['headers']));
check('login sem token responde 403', request($browser, 'login.php', $credentials)['status'] === 403);

$before = sessionId($browser);
$done = request($browser, 'login.php', $credentials + ['csrf_token' => tokenFrom($login['body'])]);
check('login com token entra no painel', $done['status'] === 303 && str_contains($done['headers'], 'Location: painel.php'));
check('ID da sessao muda no login', $before !== '' && sessionId($browser) !== $before);
check('nenhum usuario alem do administrador inicial', (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 1);
check('sem produtos de exemplo por padrao', (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0);

$panel = request($browser, 'painel.php');
$token = tokenFrom($panel['body']);
$payload = "</script><script>alert('x')</script>";
$product = ['action' => 'save_product', 'name' => $payload, 'category' => 'Cabos', 'price' => '10', 'quantity' => '1'];
$countProducts = static fn (): int => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

check('POST sem token responde 403', request($browser, 'painel.php', $product)['status'] === 403);
check('POST com token errado responde 403', request($browser, 'painel.php', $product + ['csrf_token' => str_repeat('0', 64)])['status'] === 403);
check('POST com token em formato de lista responde 403', request($browser, 'painel.php', $product + ['csrf_token' => ['x']])['status'] === 403);
check('POST recusado nao grava nada', $countProducts() === 0);

$saved = request($browser, 'painel.php', $product + ['csrf_token' => $token]);
check('POST com token grava', $saved['status'] === 303 && $countProducts() === 1);

$body = request($browser, 'painel.php')['body'];
check('payload de script aparece como texto', !str_contains($body, $payload) && str_contains($body, '\u003C\/script\u003E'));
preg_match_all('/<form method="post".*?<\/form>/s', $body . request($browser, 'painel.php?novo=1')['body'] . request($browser, 'painel.php?secao=usuarios&novo_usuario=1')['body'], $forms);
$withoutToken = array_filter($forms[0], static fn (string $form): bool => tokenFrom($form) === '');
check('todo formulario POST tem token', count($forms[0]) >= 5 && $withoutToken === []);

request($browser, 'logout.php');
check('logout por GET nao encerra a sessao', request($browser, 'painel.php')['status'] === 200);
check('logout sem token responde 403', request($browser, 'logout.php', ['reason' => 'logout'])['status'] === 403);
$out = request($browser, 'logout.php', ['reason' => 'timeout', 'csrf_token' => $token]);
check('logout com token encerra', str_contains($out['headers'], 'Location: login.php?status=timeout') && request($browser, 'painel.php')['status'] === 302);

finish();
