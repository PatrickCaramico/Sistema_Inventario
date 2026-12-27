<?php

declare(strict_types=1);

$categoryNames = $panelData['categories'];
sort($categoryNames);
?>
<div class="summary-grid">
    <article class="summary-card summary-total">
        <strong>Total de Itens</strong>
        <span><?= (int) $stats['total_items'] ?></span>
    </article>
    <article class="summary-card summary-low">
        <strong>Itens com Estoque Baixo</strong>
        <span><?= (int) $stats['low_stock'] ?></span>
    </article>
    <article class="summary-card summary-value">
        <strong>Valor Total em Estoque</strong>
        <span><?= formatMoney((float) $stats['total_value']) ?></span>
    </article>
    <article class="summary-card summary-products">
        <strong>Total de Produtos</strong>
        <span><?= (int) $stats['total_products'] ?></span>
    </article>
</div>

<section class="insights-grid">
    <article class="insight-card">
        <h2>Categoria em destaque</h2>
        <p><?= e($dashboard['categories'][0]['category'] ?? 'Sem dados') ?></p>
    </article>
    <article class="insight-card">
        <h2>Produtos com estoque critico</h2>
        <ul>
            <?php if ($dashboard['lowStock'] === []): ?>
                <li>Nenhum item com estoque critico.</li>
            <?php else: ?>
                <?php foreach ($dashboard['lowStock'] as $critical): ?>
                    <li><?= e($critical['name']) ?> (<?= (int) $critical['quantity'] ?>)</li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </article>
    <article class="insight-card">
        <h2>Distribuicao por categoria</h2>
        <ul>
            <?php if ($dashboard['categories'] === []): ?>
                <li>Sem dados para exibir.</li>
            <?php else: ?>
                <?php foreach ($dashboard['categories'] as $item): ?>
                    <li><?= e($item['category']) ?>: <?= (int) $item['total_quantity'] ?> itens</li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </article>
    <article class="insight-card">
        <h2>Atividade recente</h2>
        <ul>
            <?php if ($dashboard['activity'] === []): ?>
                <li>Nenhuma atividade registrada.</li>
            <?php else: ?>
                <?php foreach ($dashboard['activity'] as $activity): ?>
                    <li><?= e($activity['name']) ?> - <?= date('d/m H:i', strtotime($activity['activity_at'])) ?></li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </article>
    <article class="insight-card">
        <h2>Auditoria de acoes</h2>
        <ul>
            <?php if ($dashboard['audit'] === []): ?>
                <li>Nenhum evento de auditoria.</li>
            <?php else: ?>
                <?php foreach ($dashboard['audit'] as $log): ?>
                    <li><?= e($log['user_name']) ?> - <?= e($log['action']) ?> (<?= date('d/m H:i', strtotime($log['created_at'])) ?>)</li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </article>
</section>

<section class="panel chart-panel">
    <h2 class="chart-title">Itens por categoria</h2>
    <div class="chart-wrap">
        <canvas id="categoryChart" role="img" aria-label="Quantidade de itens por categoria. Os mesmos numeros estao em Distribuicao por categoria."></canvas>
    </div>
</section>

<section class="panel">
    <div class="panel-tools">
        <form class="search-form" method="get" action="painel.php" role="search">
            <input type="hidden" name="secao" value="<?= e($section) ?>">
            <?php if ($filters['categoria'] !== ''): ?>
                <input type="hidden" name="categoria" value="<?= e($filters['categoria']) ?>">
            <?php endif; ?>
            <input type="search" name="q" aria-label="Buscar por nome ou categoria" placeholder="Buscar por nome ou categoria" value="<?= e($filters['q']) ?>">
            <button class="btn btn-soft" type="submit">Filtrar</button>
            <a class="btn btn-soft" href="painel.php?secao=<?= e($section) ?>">Limpar</a>
        </form>

        <nav class="category-filters" id="categoryFilters" aria-label="Filtrar por categoria">
            <?php foreach (['', ...$categoryNames] as $category): ?>
                <a class="chip <?= $filters['categoria'] === $category ? 'active' : '' ?>" <?= $filters['categoria'] === $category ? 'aria-current="true"' : '' ?> href="<?= e($panelUrl(['secao' => 'categorias', 'categoria' => $category, 'page' => 1])) ?>#categoryFilters"><?= $category === '' ? 'Tudo' : e($category) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Tabela de produtos">
        <table>
            <thead>
                <tr>
                    <?php foreach (['id' => 'ID', 'name' => 'Nome Produto', 'category' => 'Categoria', 'price' => 'Preco', 'quantity' => 'Quantidade', 'created_at' => 'Data de Cadastro'] as $column => $label): ?>
                        <?php $sorted = $filters['sort'] === $column; ?>
                        <th scope="col" <?= $sorted ? 'aria-sort="' . ($filters['dir'] === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>><a class="th-sort" href="<?= e($panelUrl(['sort' => $column, 'dir' => $sorted && $filters['dir'] === 'asc' ? 'desc' : 'asc', 'page' => 1])) ?>"><?= $label ?></a></th>
                    <?php endforeach; ?>
                    <th scope="col">Acao</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list['items'] === []): ?>
                    <tr>
                        <td colspan="7">Nenhum produto encontrado.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($list['items'] as $product): ?>
                        <?php $isLow = (int) $product['quantity'] < LOW_STOCK; ?>
                        <tr class="<?= $isLow ? 'low-stock' : '' ?>">
                            <td><?= (int) $product['id'] ?></td>
                            <td><?= e($product['name']) ?></td>
                            <td><?= e($product['category']) ?></td>
                            <td><?= formatMoney((float) $product['price']) ?></td>
                            <td><?= (int) $product['quantity'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($product['created_at'])) ?></td>
                            <td>
                                <?php if ($isAdmin): ?>
                                <div class="table-actions">
                                    <a class="btn btn-warning" href="<?= e($panelUrl(['edit' => (int) $product['id']])) ?>" aria-label="Editar <?= e($product['name']) ?>">Editar</a>
                                    <form method="post" action="<?= e($panelUrl()) ?>" data-confirm="Excluir o produto <?= e($product['name']) ?>?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <button class="btn btn-danger" type="submit" aria-label="Excluir <?= e($product['name']) ?>">Excluir</button>
                                    </form>
                                    <form method="post" action="<?= e($panelUrl()) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="adjust_stock">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <input type="hidden" name="delta" value="-1">
                                        <button class="btn btn-soft btn-qty" type="submit" aria-label="Tirar 1 de <?= e($product['name']) ?>">-1</button>
                                    </form>
                                    <form method="post" action="<?= e($panelUrl()) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="adjust_stock">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <input type="hidden" name="delta" value="1">
                                        <button class="btn btn-soft btn-qty" type="submit" aria-label="Somar 1 a <?= e($product['name']) ?>">+1</button>
                                    </form>
                                </div>
                                <?php else: ?>
                                    <span class="table-view-only">Somente leitura</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="helper-row">
        <span>Linhas em vermelho indicam menos de <?= LOW_STOCK ?> unidades.</span>
        <span>Exibindo <?= count($list['items']) ?> de <?= $list['total'] ?> registros</span>
    </div>

    <nav class="pagination" aria-label="Paginas da lista">
        <?php if ($list['page'] > 1): ?>
            <a class="page-btn" href="<?= e($panelUrl(['page' => $list['page'] - 1])) ?>">Anterior</a>
        <?php endif; ?>
        <span class="page-indicator">Pagina <?= $list['page'] ?> de <?= $list['pages'] ?></span>
        <?php if ($list['page'] < $list['pages']): ?>
            <a class="page-btn" href="<?= e($panelUrl(['page' => $list['page'] + 1])) ?>">Proxima</a>
        <?php endif; ?>
    </nav>
</section>
