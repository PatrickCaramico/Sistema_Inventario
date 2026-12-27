<?php

declare(strict_types=1);

/**
 * Executa a acao do formulario dentro de uma transacao: a mudanca e o registro
 * de auditoria sao gravados juntos, ou nenhum dos dois.
 *
 * @return string mensagem de sucesso
 * @throws UserError quando nada foi alterado
 */
function runAction(PDO $pdo, string $action, array $input): string
{
    $actions = [
        'save_product' => 'saveProduct',
        'delete_product' => 'deleteProduct',
        'adjust_stock' => 'adjustStock',
        'create_user' => 'createUser',
        'update_user' => 'updateUser',
        'delete_user' => 'deleteUser',
    ];

    if (!isset($actions[$action])) {
        throw new UserError('Acao desconhecida.');
    }
    if (!isAdmin()) {
        throw new UserError('Seu perfil permite somente leitura.');
    }

    $pdo->beginTransaction();
    try {
        $message = $actions[$action]($pdo, $input);
        $pdo->commit();

        return $message;
    } catch (Throwable $error) {
        $pdo->rollBack();

        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new UserError('Ja existe um usuario cadastrado com este e-mail.');
        }
        throw $error;
    }
}

function registerAuditLog(PDO $pdo, string $action, string $entityType, int $entityId, string $details): void
{
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, user_name, action, entity_type, entity_id, details) VALUES (:user_id, :user_name, :action, :entity_type, :entity_id, :details)');
    $stmt->execute([
        ':user_id' => currentUserId(),
        ':user_name' => currentUserName(),
        ':action' => $action,
        ':entity_type' => $entityType,
        ':entity_id' => $entityId,
        ':details' => $details,
    ]);
}

/** Le o produto e trava a linha ate o fim da transacao. */
function lockProduct(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT id, name, category, quantity FROM products WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);

    return $stmt->fetch() ?: throw new UserError('Produto nao encontrado. Ele pode ter sido excluido.');
}

function saveProduct(PDO $pdo, array $input): string
{
    $isUpdate = inputText($input, 'id', '0') !== '0';
    $current = $isUpdate ? lockProduct($pdo, inputId($input, 'id')) : null;
    $product = validateProduct($input, $current['category'] ?? null);
    $values = [
        ':name' => $product['name'],
        ':category' => $product['category'],
        ':price' => $product['price'],
        ':quantity' => $product['quantity'],
    ];

    if ($current !== null) {
        $id = (int) $current['id'];
        $pdo->prepare('UPDATE products SET name = :name, category = :category, price = :price, quantity = :quantity, updated_at = CURRENT_TIMESTAMP WHERE id = :id')
            ->execute($values + [':id' => $id]);
    } else {
        $pdo->prepare('INSERT INTO products (name, category, price, quantity) VALUES (:name, :category, :price, :quantity)')->execute($values);
        $id = (int) $pdo->lastInsertId();
    }

    registerAuditLog(
        $pdo,
        $isUpdate ? 'update_product' : 'create_product',
        'product',
        $id,
        'Produto ' . ($isUpdate ? 'atualizado' : 'cadastrado') . ': ' . $product['name'] . ' | categoria=' . $product['category'] . ' | preco=' . $product['price'] . ' | quantidade=' . $product['quantity']
    );

    return $isUpdate ? 'Produto atualizado com sucesso.' : 'Produto cadastrado com sucesso.';
}

function deleteProduct(PDO $pdo, array $input): string
{
    $product = lockProduct($pdo, inputId($input, 'id'));
    $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $product['id']]);
    registerAuditLog($pdo, 'delete_product', 'product', (int) $product['id'], 'Produto removido: ' . $product['name']);

    return 'Produto removido com sucesso.';
}

function adjustStock(PDO $pdo, array $input): string
{
    $delta = inputText($input, 'delta');
    if (!in_array($delta, ['-1', '1'], true)) {
        throw new UserError('Ajuste de estoque invalido.');
    }

    $product = lockProduct($pdo, inputId($input, 'id'));
    $quantity = (int) $product['quantity'] + (int) $delta;

    if ($quantity < 0) {
        throw new UserError('O estoque de ' . $product['name'] . ' ja esta zerado.');
    }
    if ($quantity > MAX_QUANTITY) {
        throw new UserError('O estoque de ' . $product['name'] . ' ja esta no limite.');
    }

    $pdo->prepare('UPDATE products SET quantity = :quantity, updated_at = CURRENT_TIMESTAMP WHERE id = :id')
        ->execute([':quantity' => $quantity, ':id' => $product['id']]);
    registerAuditLog($pdo, 'adjust_stock', 'product', (int) $product['id'], 'Ajuste de estoque: ' . $product['name'] . ' | de=' . $product['quantity'] . ' | para=' . $quantity);

    return 'Estoque de ' . $product['name'] . ' agora e ' . $quantity . '.';
}

/**
 * Trava os administradores ate o fim da transacao. Assim, dois deles nao conseguem
 * se remover ao mesmo tempo e deixar o sistema sem nenhum.
 *
 * @return list<int>
 */
function lockAdmins(PDO $pdo): array
{
    $ids = array_map('intval', $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN));

    if (!in_array(currentUserId(), $ids, true)) {
        throw new UserError('Seu perfil nao e mais de administrador.');
    }

    return $ids;
}

function findUser(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);

    return $stmt->fetch() ?: throw new UserError('Usuario nao encontrado. Ele pode ter sido excluido.');
}

function createUser(PDO $pdo, array $input): string
{
    $user = validateUser($input, true);
    $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)')->execute([
        ':name' => $user['name'],
        ':email' => $user['email'],
        ':password_hash' => password_hash($user['password'], PASSWORD_DEFAULT),
        ':role' => $user['role'],
    ]);
    registerAuditLog($pdo, 'create_user', 'user', (int) $pdo->lastInsertId(), 'Usuario cadastrado: ' . $user['name'] . ' | email=' . $user['email'] . ' | perfil=' . $user['role']);

    return 'Usuario cadastrado com sucesso.';
}

function updateUser(PDO $pdo, array $input): string
{
    $admins = lockAdmins($pdo);
    $id = (int) findUser($pdo, inputId($input, 'user_id'))['id'];
    $user = validateUser($input, false);

    if ($admins === [$id] && $user['role'] !== 'admin') {
        throw new UserError('Este e o unico administrador. Promova outro usuario antes de mudar o perfil.');
    }

    $pdo->prepare('UPDATE users SET name = :name, email = :email, role = :role WHERE id = :id')->execute([
        ':name' => $user['name'],
        ':email' => $user['email'],
        ':role' => $user['role'],
        ':id' => $id,
    ]);

    if ($user['password'] !== '') {
        $hash = password_hash($user['password'], PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')->execute([':hash' => $hash, ':id' => $id]);

        // Trocar a propria senha encerra as outras sessoes da conta, mas nao esta.
        if ($id === currentUserId()) {
            $_SESSION['credential'] = credentialStamp($hash);
        }
    }

    registerAuditLog($pdo, 'update_user', 'user', $id, 'Usuario atualizado: ' . $user['name'] . ' | email=' . $user['email'] . ' | perfil=' . $user['role'] . ' | senha=' . ($user['password'] !== '' ? 'alterada' : 'mantida'));

    return 'Usuario atualizado com sucesso.';
}

function deleteUser(PDO $pdo, array $input): string
{
    lockAdmins($pdo);
    $user = findUser($pdo, inputId($input, 'user_id'));

    // Como quem exclui e administrador e continua existindo, sempre sobra pelo menos um.
    if ((int) $user['id'] === currentUserId()) {
        throw new UserError('Voce nao pode excluir o proprio usuario.');
    }

    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $user['id']]);
    registerAuditLog($pdo, 'delete_user', 'user', (int) $user['id'], 'Usuario removido: ' . $user['name']);

    return 'Usuario excluido com sucesso.';
}
