<?php

declare(strict_types=1);

/**
 * @var array $productForm
 * @var list<string> $categoryOptions
 */
?>
<dialog class="modal" aria-labelledby="productModalTitle" data-close-url="<?= e($panelUrl()) ?>" open>
    <div class="modal-card">
        <div class="modal-head">
            <h2 id="productModalTitle"><?= $productForm['id'] ? 'Editar Produto' : 'Novo Produto' ?></h2>
            <a class="btn btn-soft" href="<?= e($panelUrl()) ?>" aria-label="Fechar" data-close>X</a>
        </div>

        <?php if (($flash['type'] ?? '') === 'error'): ?>
            <div class="alert alert-error" role="alert"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e($panelUrl()) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_product">
            <input type="hidden" name="id" value="<?= (int) $productForm['id'] ?>">

            <div class="field">
                <label for="name">Nome</label>
                <input type="text" id="name" name="name" maxlength="190" required autofocus value="<?= e($productForm['name']) ?>">
            </div>

            <div class="field">
                <label for="category">Categoria</label>
                <select id="category" name="category" required>
                    <option value="">Selecione uma categoria</option>
                    <?php foreach ($categoryOptions as $option): ?>
                        <option value="<?= e($option) ?>" <?= $productForm['category'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="two-cols">
                <div class="field">
                    <label for="price">Preco</label>
                    <input type="number" id="price" name="price" required min="0" max="99999999.99" step="0.01" value="<?= e($productForm['price']) ?>">
                </div>
                <div class="field">
                    <label for="quantity"><?= $productForm['id'] ? 'Quantidade' : 'Quantidade inicial' ?></label>
                    <input type="number" id="quantity" name="quantity" required min="0" max="<?= MAX_QUANTITY ?>" step="1" value="<?= e($productForm['quantity']) ?>">
                </div>
            </div>

            <div class="actions">
                <a class="btn btn-soft" href="<?= e($panelUrl()) ?>" data-close>Cancelar</a>
                <button class="btn btn-primary" type="submit">Salvar produto</button>
            </div>
        </form>
    </div>
</dialog>
