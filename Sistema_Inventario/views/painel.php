<?php

declare(strict_types=1);

/** Pagina do painel. As variaveis vem de painel.php. */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel | Gestor de Inventario</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script defer src="assets/js/assistente.js"></script>
    <script defer src="assets/js/painel.js"></script>
    <?php if ($section !== 'usuarios'): ?>
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.6.4/dist/chart.umd.min.js" integrity="sha384-QNblkbyxBIEDBeWMlGbRmPym07awAt0w3j/IL6gBfgQ85NJYarUUYonyyUpT8zPS" crossorigin="anonymous"></script>
    <?php endif; ?>
</head>
<body>
    <main class="page-shell">
        <div class="dashboard">
            <aside class="sidebar">
                <div class="sidebar-main">
                    <div class="logo-pill">Gestao Inventario</div>

                    <div class="sidebar-user">
                        <strong><?= e(currentUserName()) ?></strong>
                        <span><?= e($roleLabel) ?> autenticado</span>
                    </div>

                    <nav class="menu" aria-label="Secoes">
                        <a <?= $section === 'inicio' ? 'class="active" aria-current="page"' : '' ?> href="painel.php?secao=inicio">
                            <span class="menu-label">Inicio</span>
                            <small>Visao geral do estoque</small>
                        </a>
                        <?php if ($isAdmin): ?>
                        <a <?= $section === 'produtos' ? 'class="active" aria-current="page"' : '' ?> href="painel.php?secao=produtos&amp;novo=1">
                            <span class="menu-label">Produtos</span>
                            <small>Cadastrar e editar itens</small>
                        </a>
                        <?php else: ?>
                        <a <?= $section === 'produtos' ? 'class="active" aria-current="page"' : '' ?> href="painel.php?secao=produtos">
                            <span class="menu-label">Produtos</span>
                            <small>Consulta de itens cadastrados</small>
                        </a>
                        <?php endif; ?>
                        <a <?= $section === 'categorias' ? 'class="active" aria-current="page"' : '' ?> href="painel.php?secao=categorias#categoryFilters">
                            <span class="menu-label">Categorias</span>
                            <small>Filtrar por tipo de produto</small>
                        </a>
                        <?php if ($isAdmin): ?>
                        <a <?= $section === 'usuarios' ? 'class="active" aria-current="page"' : '' ?> href="painel.php?secao=usuarios">
                            <span class="menu-label">Usuarios</span>
                            <small>Criar acessos e consultar equipe</small>
                        </a>
                        <?php endif; ?>
                    </nav>

                    <div class="sidebar-kpis">
                        <article>
                            <span>Estoque baixo</span>
                            <strong><?= (int) $stats['low_stock'] ?> itens</strong>
                        </article>
                        <article>
                            <span>Valor em estoque</span>
                            <strong><?= formatMoney((float) $stats['total_value']) ?></strong>
                        </article>
                    </div>
                </div>
            </aside>

            <section class="main">
                <header class="topbar">
                    <div class="title">
                        <h1>Painel de Estoque</h1>
                        <p>Bem-vindo, <?= e(currentUserName()) ?>.</p>
                        <div class="session-meta">
                            <span>Perfil: <strong><?= e($roleLabel) ?></strong></span>
                            <span>Sessao: <strong id="sessionCountdown" data-seconds="<?= sessionTimeoutSeconds() ?>">--:--</strong></span>
                        </div>
                    </div>
                    <div class="topbar-actions">
                        <?php if ($isAdmin): ?>
                            <?php if ($section === 'usuarios'): ?>
                                <a class="btn btn-primary" href="painel.php?secao=usuarios&amp;novo_usuario=1">+ Novo usuario</a>
                            <?php else: ?>
                                <a class="btn btn-primary" href="painel.php?secao=produtos&amp;novo=1">+ Novo produto</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="role-badge">Perfil leitura</span>
                        <?php endif; ?>
                        <form method="post" action="logout.php" id="logoutForm">
                            <?= csrfField() ?>
                            <input type="hidden" name="reason" value="logout">
                            <button class="btn btn-danger btn-logout-top" type="submit">Sair</button>
                        </form>
                    </div>
                </header>

                <?php if ($flash !== null && $productForm === null && $userForm === null): ?>
                    <div class="alert <?= $flash['type'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
                <?php endif; ?>

                <?php require __DIR__ . ($section === 'usuarios' ? '/usuarios.php' : '/estoque.php'); ?>
            </section>
        </div>
    </main>

    <?php
        if ($productForm !== null) {
            require __DIR__ . '/form-produto.php';
        }
        if ($userForm !== null) {
            require __DIR__ . '/form-usuario.php';
        }
        require __DIR__ . '/assistente.php';
    ?>

    <script type="application/json" id="panelData"><?= jsonForScript($panelData) ?></script>
</body>
</html>
