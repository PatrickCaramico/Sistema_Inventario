<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/actions.php';
require_once __DIR__ . '/includes/queries.php';

requireLogin();

$pdo = db();
refreshCurrentUser($pdo);

$isAdmin = isAdmin();
$section = inputText($_GET, 'secao', 'inicio');
if (!in_array($section, ['inicio', 'produtos', 'categorias', 'usuarios'], true)) {
    $section = 'inicio';
}

$denied = !$isAdmin && ($section === 'usuarios' || isset($_GET['novo']) || isset($_GET['edit']));
if (!$isAdmin && $section === 'usuarios') {
    $section = 'inicio';
}

$filters = listFilters($_GET);

/** Link do painel que mantem secao, filtros, ordem e pagina, com as mudancas pedidas. */
$panelUrl = static function (array $changes = []) use ($section, $filters): string {
    $base = $section === 'usuarios' ? ['secao' => $section] : ['secao' => $section] + $filters;
    $query = array_filter($changes + $base, static fn (mixed $value): bool => $value !== '' && $value !== null);

    return 'painel.php?' . http_build_query($query);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = inputText($_POST, 'action');
    $reopen = [];
    try {
        setFlash('success', runAction($pdo, $action, $_POST));
    } catch (UserError $error) {
        $reopen = match ($action) {
            'save_product' => inputId($_POST, 'id') > 0 ? ['edit' => inputId($_POST, 'id')] : ['novo' => 1],
            'create_user' => ['novo_usuario' => 1],
            'update_user' => ['edit_usuario' => inputId($_POST, 'user_id')],
            default => [],
        };
        // Devolve o que foi digitado, menos a senha.
        $typed = array_filter($_POST, 'is_string');
        unset($typed['user_password'], $typed['csrf_token']);
        setFlash('error', $error->getMessage(), $reopen === [] ? [] : $typed);
    }

    redirectAfterPost($panelUrl($reopen));
}

$flash = takeFlash();
if ($denied) {
    $flash ??= ['type' => 'error', 'message' => 'Seu perfil permite somente leitura.', 'form' => []];
}

$typed = $flash['form'] ?? [];
$productForm = null;
$userForm = null;

if ($isAdmin && $section === 'usuarios') {
    if (isset($_GET['novo_usuario'])) {
        $userForm = ['id' => 0, 'name' => '', 'email' => '', 'role' => 'funcionario'];
    } elseif (isset($_GET['edit_usuario'])) {
        $userForm = findUserForEdit($pdo, inputId($_GET, 'edit_usuario'));
        $flash ??= $userForm ? null : ['type' => 'error', 'message' => 'Usuario nao encontrado.', 'form' => []];
    }
    if ($userForm !== null) {
        $userForm = array_merge($userForm, array_filter([
            'name' => $typed['user_name'] ?? null,
            'email' => $typed['user_email'] ?? null,
            'role' => $typed['user_role'] ?? null,
        ], 'is_string'));
    }
} elseif ($isAdmin) {
    if (isset($_GET['novo'])) {
        $productForm = ['id' => 0, 'name' => '', 'category' => '', 'price' => '', 'quantity' => '0'];
    } elseif (isset($_GET['edit'])) {
        $productForm = findProduct($pdo, inputId($_GET, 'edit'));
        $flash ??= $productForm ? null : ['type' => 'error', 'message' => 'Produto nao encontrado.', 'form' => []];
    }
    if ($productForm !== null) {
        $categoryOptions = array_unique([...PRODUCT_CATEGORIES, ...array_filter([$productForm['category']])]);
        $productForm = array_merge($productForm, array_intersect_key($typed, ['name' => 1, 'category' => 1, 'price' => 1, 'quantity' => 1]));
    }
}

$dashboard = dashboardData($pdo);
$stats = $dashboard['stats'];
$roleLabel = formatRoleLabel(currentUserRole());

if ($section === 'usuarios') {
    $users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC, name')->fetchAll();
} else {
    $list = findProducts($pdo, $filters);
}

$panelData = [
    'userName' => currentUserName(),
    'totalItems' => (int) $stats['total_items'],
    'totalProducts' => (int) $stats['total_products'],
    'lowStock' => (int) $stats['low_stock'],
    'totalValue' => formatMoney((float) $stats['total_value']),
    'lowStockProducts' => array_map(static fn (array $item): string => $item['name'] . ' (' . $item['quantity'] . ')', $dashboard['lowStock']),
    'categories' => array_map(static fn (array $item): string => (string) $item['category'], $dashboard['categories']),
    'quantities' => array_map(static fn (array $item): int => (int) $item['total_quantity'], $dashboard['categories']),
];

require __DIR__ . '/views/painel.php';
