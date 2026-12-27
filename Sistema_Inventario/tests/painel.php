<?php

declare(strict_types=1);

require __DIR__ . '/apoio.php';

$value = static fn (string $sql): mixed => $pdo->query($sql)->fetchColumn();
$products = static fn (): int => (int) $value('SELECT COUNT(*) FROM products');
$audits = static fn (): int => (int) $value('SELECT COUNT(*) FROM audit_logs');

// Banco de uma versao anterior: a auditoria tinha product_id tambem para usuarios.
$pdo->exec('CREATE TABLE audit_logs (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, user_name VARCHAR(120) NOT NULL, action VARCHAR(60) NOT NULL, product_id INT NULL, details TEXT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
$pdo->exec("INSERT INTO audit_logs (user_name, action, product_id) VALUES ('Antigo', 'create_user', 7), ('Antigo', 'adjust_stock', 8), ('Antigo', 'delete_product', NULL)");

$admin = newBrowser();
check('administrador entra', location(login($admin, EMAIL, $password)) === 'painel.php');
check('auditoria antiga e migrada sem perder registros', $pdo->query('SELECT entity_type, entity_id FROM audit_logs ORDER BY id')->fetchAll(PDO::FETCH_NUM) == [['user', 7], ['product', 8], [null, null]]);

// ----- Produtos -----
$mouse = ['action' => 'save_product', 'id' => '0', 'name' => 'Mouse 100%', 'category' => 'Mouses', 'price' => '129,90', 'quantity' => '1'];
$created = submit($admin, $mouse, 'painel.php?secao=produtos&q=Mouse');
check('cadastro responde 303 e mantem a busca', $created['status'] === 303 && str_contains($created['location'], 'q=Mouse') && !str_contains($created['location'], 'novo'));
check('mensagem de sucesso aparece', str_contains($created['body'], 'Produto cadastrado com sucesso.'));
$reload = request($admin, $created['location']);
check('atualizar a pagina nao duplica nem repete a mensagem', $products() === 1 && !str_contains($reload['body'], 'cadastrado com sucesso'));
$id = (string) $value('SELECT id FROM products');
$quantity = static fn (): int => (int) $value('SELECT quantity FROM products WHERE id = ' . $id);

$before = $audits();
$invalid = submit($admin, ['name' => 'Nome digitado', 'category' => 'Inventada'] + $mouse);
check('categoria fora da lista e recusada', $products() === 1 && str_contains($invalid['body'], 'Escolha uma categoria da lista.'));
check('erro reabre o formulario com o que foi digitado', str_contains($invalid['body'], 'value="Nome digitado"') && str_contains($invalid['location'], 'novo=1'));

$adjust = static fn (string $delta, string $target): array => submit($admin, ['action' => 'adjust_stock', 'id' => $target, 'delta' => $delta]);
$adjust('-1', $id);
check('ajuste de -1', $quantity() === 0);
$zero = $adjust('-1', $id);
check('estoque zerado nao diminui e avisa', $quantity() === 0 && str_contains($zero['body'], 'ja esta zerado'));
$adjust('5', $id);
check('ajuste diferente de 1 e recusado', $quantity() === 0);
check('so o ajuste aceito vai para a auditoria', $audits() === $before + 1);

foreach (['save_product' => $mouse, 'delete_product' => [], 'adjust_stock' => ['delta' => '1']] as $action => $fields) {
    $missing = submit($admin, ['action' => $action, 'id' => '9999'] + $fields);
    check($action . ' com ID inexistente avisa', str_contains($missing['body'], 'Produto nao encontrado'));
}
check('ID inexistente nao gera auditoria', $audits() === $before + 1);
check('acao desconhecida avisa', str_contains(submit($admin, ['action' => 'x'])['body'], 'Acao desconhecida.'));

$pdo->exec("UPDATE products SET category = 'Antiga' WHERE id = $id");
submit($admin, ['id' => $id, 'name' => 'Mouse 100% novo', 'category' => 'Antiga', 'quantity' => '9'] + $mouse);
check('edicao aceita a categoria antiga do produto', $value("SELECT CONCAT(name, '|', category, '|', price, '|', quantity) FROM products WHERE id = $id") === 'Mouse 100% novo|Antiga|129.90|9');

// Auditoria e mudanca juntas: sem a tabela de auditoria, nada e gravado.
$pdo->exec('RENAME TABLE audit_logs TO audit_saved');
$pdo->exec('CREATE TABLE audit_logs (id INT AUTO_INCREMENT PRIMARY KEY, user_name VARCHAR(1), action VARCHAR(60), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
submit($admin, ['action' => 'delete_product', 'id' => $id]);
check('falha na auditoria desfaz a exclusao', $products() === 1);
$pdo->exec('DROP TABLE audit_logs');
$pdo->exec('RENAME TABLE audit_saved TO audit_logs');

submit($admin, ['name' => 'Cabo_USB', 'category' => 'Cabos'] + $mouse);
submit($admin, ['name' => 'Teclado', 'category' => 'Teclados'] + $mouse);
$found = static fn (string $query): int => substr_count(request($admin, 'painel.php?q=' . urlencode($query))['body'], 'value="delete_product"');
check('busca trata % e _ como texto', $found('%') === 1 && $found('_') === 1 && $found('Tecl') === 1 && $found('\\') === 0);

// ----- Usuarios -----
$ana = ['action' => 'create_user', 'user_name' => 'Ana', 'user_email' => 'ana@example.test', 'user_password' => 'senha-da-ana-1', 'user_role' => 'funcionario'];
$users = 'painel.php?secao=usuarios';
$userCount = static fn (): int => (int) $value('SELECT COUNT(*) FROM users');
$short = submit($admin, ['user_password' => 'curta'] + $ana, $users);
check('senha curta e recusada e nao volta na pagina', $userCount() === 1 && str_contains($short['body'], 'pelo menos 12') && !str_contains($short['body'], 'curta"'));
submit($admin, $ana, $users);
$anaId = (string) $value("SELECT id FROM users WHERE name = 'Ana'");
check('e-mail repetido avisa', str_contains(submit($admin, $ana, $users)['body'], 'Ja existe um usuario') && $userCount() === 2);

$adminId = (string) $value("SELECT id FROM users WHERE role = 'admin'");
$self = ['action' => 'update_user', 'user_id' => $adminId, 'user_name' => 'Chefe', 'user_email' => EMAIL, 'user_password' => '', 'user_role' => 'funcionario'];
check('unico administrador nao perde o perfil', str_contains(submit($admin, $self, $users)['body'], 'unico administrador') && $value("SELECT role FROM users WHERE id = $adminId") === 'admin');
check('administrador nao exclui a si mesmo', str_contains(submit($admin, ['action' => 'delete_user', 'user_id' => $adminId], $users)['body'], 'proprio usuario') && $userCount() === 2);
check('usuario inexistente avisa', str_contains(submit($admin, ['action' => 'delete_user', 'user_id' => '9999'], $users)['body'], 'Usuario nao encontrado'));

// ----- Perfil somente leitura -----
$staff = newBrowser();
check('funcionario entra', location(login($staff, 'ana@example.test', 'senha-da-ana-1')) === 'painel.php');
$panel = request($staff, 'painel.php')['body'];
check('funcionario nao ve acoes', !str_contains($panel, 'delete_product') && !str_contains($panel, 'secao=usuarios') && str_contains($panel, 'Somente leitura'));
check('funcionario nao abre usuarios nem cadastro', !str_contains(request($staff, $users)['body'], EMAIL) && !str_contains(request($staff, 'painel.php?novo=1')['body'], 'save_product'));
$snapshot = [$products(), $userCount(), $audits()];
foreach ([$mouse, ['action' => 'delete_product', 'id' => $id], ['action' => 'adjust_stock', 'id' => $id, 'delta' => '1'], ['user_email' => 'x@example.test'] + $ana, ['action' => 'delete_user', 'user_id' => $adminId], ['user_id' => $anaId, 'user_role' => 'admin'] + $self] as $attempt) {
    submit($staff, $attempt);
}
check('funcionario nao altera nada, nem o proprio perfil', $snapshot === [$products(), $userCount(), $audits()] && $quantity() === 9 && $value("SELECT role FROM users WHERE id = $anaId") === 'funcionario');

// ----- Mudancas valem na hora -----
$oldSession = sessionId($staff);
submit($admin, ['action' => 'update_user', 'user_id' => $anaId, 'user_password' => '', 'user_role' => 'admin'] + $ana, $users);
check('promocao vale na hora e troca o ID da sessao', str_contains(request($staff, 'painel.php')['body'], 'delete_product') && sessionId($staff) !== $oldSession);
submit($staff, ['user_id' => $adminId] + $self, $users);
check('com outro administrador, o perfil pode mudar', $value("SELECT role FROM users WHERE id = $adminId") === 'funcionario');
check('rebaixamento vale na hora', !str_contains(request($admin, 'painel.php')['body'], 'delete_product'));
submit($staff, ['user_id' => $adminId, 'user_password' => 'senha-nova-do-chefe', 'user_role' => 'admin'] + $self, $users);
check('troca de senha por outra pessoa encerra a sessao', location(request($admin, 'painel.php')) === 'login.php?status=changed');
check('senha antiga deixa de valer', location(login($admin, EMAIL, $password)) === '');
check('senha nova entra', location(login($admin, EMAIL, 'senha-nova-do-chefe')) === 'painel.php');
submit($admin, ['user_password' => 'senha-propria-nova', 'user_role' => 'admin'] + $self, $users);
check('trocar a propria senha mantem esta sessao', request($admin, 'painel.php')['status'] === 200);
submit($admin, ['action' => 'delete_user', 'user_id' => $anaId], $users);
check('usuario excluido perde o acesso', location(request($staff, 'painel.php')) === 'login.php?status=changed');

// ----- Freio no login -----
$pdo->exec('TRUNCATE login_attempts');
$attacker = newBrowser();
for ($i = 0; $i < 5; $i++) {
    $last = login($attacker, EMAIL, 'errada')['status'];
}
$blocked = login($attacker, strtoupper(EMAIL), 'senha-propria-nova');
check('5 erros bloqueiam ate a senha certa', $last === 200 && $blocked['status'] === 429 && location($blocked) === '');
$pdo->exec('UPDATE login_attempts SET attempted_at = NOW() - INTERVAL 16 MINUTE');
check('bloqueio termina depois de 15 minutos', location(login($attacker, EMAIL, 'senha-propria-nova')) === 'painel.php');
check('login certo zera as tentativas da conta', (int) $value('SELECT COUNT(*) FROM login_attempts') === 0);
$pdo->exec("INSERT INTO login_attempts (account_key, ip_key) SELECT id, SHA2('127.0.0.1', 256) FROM (WITH RECURSIVE n (id) AS (SELECT 1 UNION ALL SELECT id + 1 FROM n WHERE id < 20) SELECT id FROM n) AS n");
check('20 erros do mesmo IP bloqueiam qualquer conta', login(newBrowser(), 'outra@example.test', 'errada')['status'] === 429);
$pdo->exec('TRUNCATE login_attempts');

// ----- Paginas para conferir a aparencia sem instalar nada -----
$folder = (string) getenv('PASTA_PAGINAS');
if ($folder !== '') {
    $pdo->exec('DELETE FROM products');
    $pdo->exec('DELETE FROM audit_logs');
    foreach ([['Mouse Gamer N12', 'Mouses', '129.90', '12'], ['Teclado Mecanico K82', 'Teclados', '319.50', '4'], ['Monitor UltraView 24', 'Monitores', '899.00', '7'], ['Notebook Core i5 Pro', 'Notebooks', '3799.99', '3'], ['Cabo HDMI 2m', 'Cabos', '34.90', '25'], ['Suporte para Notebook', 'Acessorios', '89.90', '9'], ['Mouse Sem Fio M3', 'Mouses', '79.90', '18'], ['Cabo USB-C 1m', 'Cabos', '29.90', '30'], ['Hub USB 4 Portas', 'Acessorios', '99.90', '2']] as [$name, $category, $price, $stock]) {
        submit($admin, ['name' => $name, 'category' => $category, 'price' => $price, 'quantity' => $stock] + $mouse);
    }
    submit($admin, $ana, $users);
    $edit = (string) $value('SELECT MAX(id) FROM products');
    @mkdir($folder, 0777, true);
    foreach (['login' => 'login.php', 'painel' => 'painel.php', 'editar' => 'painel.php?edit=' . $edit, 'usuarios' => $users, 'novo-usuario' => $users . '&novo_usuario=1'] as $name => $path) {
        file_put_contents("$folder/$name.html", request($name === 'login' ? newBrowser() : $admin, $path)['body']);
    }
}

finish();
