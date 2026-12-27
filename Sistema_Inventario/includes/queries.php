<?php

declare(strict_types=1);

const LOW_STOCK = 5;
const PRODUCTS_PER_PAGE = 8;
const SORT_COLUMNS = ['id', 'name', 'category', 'price', 'quantity', 'created_at'];

/**
 * Filtros, ordem e pagina da lista, ja conferidos.
 *
 * @return array{q:string, categoria:string, sort:string, dir:string, page:int}
 */
function listFilters(array $query): array
{
    $sort = inputText($query, 'sort');
    $dir = strtolower(inputText($query, 'dir'));

    return [
        'q' => inputText($query, 'q'),
        'categoria' => inputText($query, 'categoria'),
        'sort' => in_array($sort, SORT_COLUMNS, true) ? $sort : 'created_at',
        'dir' => in_array($dir, ['asc', 'desc'], true) ? $dir : 'desc',
        'page' => max(1, inputId($query, 'page')),
    ];
}

/** @return array{items:list<array>, total:int, page:int, pages:int} */
function findProducts(PDO $pdo, array $filters): array
{
    $where = [];
    $params = [];

    if ($filters['q'] !== '') {
        $where[] = '(name LIKE :search OR category LIKE :search)';
        $params[':search'] = '%' . escapeLike($filters['q']) . '%';
    }
    if ($filters['categoria'] !== '') {
        $where[] = 'category = :category';
        $params[':category'] = $filters['categoria'];
    }

    $from = ' FROM products' . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

    $count = $pdo->prepare('SELECT COUNT(*)' . $from);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / PRODUCTS_PER_PAGE));
    $page = min($filters['page'], $pages);

    // sort e dir vem da lista fechada de listFilters(). O id desempata a paginacao.
    $stmt = $pdo->prepare(
        'SELECT id, name, category, price, quantity, created_at' . $from
        . ' ORDER BY ' . $filters['sort'] . ' ' . $filters['dir'] . ', id DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', PRODUCTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * PRODUCTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** Numeros dos cards, dos insights e do grafico. */
function dashboardData(PDO $pdo): array
{
    return [
        'stats' => $pdo->query('SELECT
            COALESCE(SUM(quantity), 0) AS total_items,
            COALESCE(SUM(quantity < ' . LOW_STOCK . '), 0) AS low_stock,
            COALESCE(SUM(price * quantity), 0) AS total_value,
            COUNT(*) AS total_products
            FROM products')->fetch(),
        'categories' => $pdo->query('SELECT category, SUM(quantity) AS total_quantity FROM products GROUP BY category ORDER BY total_quantity DESC, category')->fetchAll(),
        'lowStock' => $pdo->query('SELECT name, quantity FROM products WHERE quantity < ' . LOW_STOCK . ' ORDER BY quantity, name LIMIT 5')->fetchAll(),
        'activity' => $pdo->query('SELECT name, COALESCE(updated_at, created_at) AS activity_at FROM products ORDER BY activity_at DESC, id DESC LIMIT 5')->fetchAll(),
        'audit' => $pdo->query('SELECT user_name, action, created_at FROM audit_logs ORDER BY id DESC LIMIT 6')->fetchAll(),
    ];
}

function findProduct(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, category, price, quantity FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);

    return $stmt->fetch() ?: null;
}

function findUserForEdit(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);

    return $stmt->fetch() ?: null;
}
