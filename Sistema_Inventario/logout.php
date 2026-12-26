<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// GET nao encerra a sessao: um link ou imagem de outro site poderia dispara-lo.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: painel.php');
    exit;
}

requireCsrf();

$status = ($_POST['reason'] ?? '') === 'timeout' ? 'timeout' : 'logout';

destroySessionAndCookies();

header('Location: login.php?status=' . $status);
exit;
