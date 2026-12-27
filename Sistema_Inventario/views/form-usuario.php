<?php

declare(strict_types=1);

/** @var array $userForm */
?>
<dialog class="modal" aria-labelledby="userModalTitle" data-close-url="<?= e($panelUrl()) ?>" open>
    <div class="modal-card">
        <div class="modal-head">
            <h2 id="userModalTitle"><?= $userForm['id'] ? 'Editar usuario' : 'Novo usuario' ?></h2>
            <a class="btn btn-soft" href="<?= e($panelUrl()) ?>" aria-label="Fechar" data-close>X</a>
        </div>

        <?php if (($flash['type'] ?? '') === 'error'): ?>
            <div class="alert alert-error" role="alert"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e($panelUrl()) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="<?= $userForm['id'] ? 'update_user' : 'create_user' ?>">
            <?php if ($userForm['id']): ?>
                <input type="hidden" name="user_id" value="<?= (int) $userForm['id'] ?>">
            <?php endif; ?>

            <div class="field">
                <label for="user_name">Nome</label>
                <input type="text" id="user_name" name="user_name" maxlength="120" autocomplete="off" required autofocus value="<?= e($userForm['name']) ?>">
            </div>

            <div class="field">
                <label for="user_email">E-mail</label>
                <input type="email" id="user_email" name="user_email" maxlength="190" autocomplete="off" required value="<?= e($userForm['email']) ?>">
            </div>

            <div class="two-cols">
                <div class="field">
                    <label for="user_password">Senha</label>
                    <input type="password" id="user_password" name="user_password" <?= $userForm['id'] ? '' : 'required' ?> minlength="<?= MIN_PASSWORD_LENGTH ?>" maxlength="<?= MAX_PASSWORD_BYTES ?>" autocomplete="new-password" aria-describedby="passwordHint">
                    <small id="passwordHint"><?= $userForm['id'] ? 'Deixe em branco para manter a atual. ' : '' ?>Minimo de <?= MIN_PASSWORD_LENGTH ?> caracteres.</small>
                </div>
                <div class="field">
                    <label for="user_role">Nivel de acesso</label>
                    <select id="user_role" name="user_role" required>
                        <option value="funcionario" <?= $userForm['role'] === 'funcionario' ? 'selected' : '' ?>>Funcionario</option>
                        <option value="admin" <?= $userForm['role'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                </div>
            </div>

            <div class="actions">
                <a class="btn btn-soft" href="<?= e($panelUrl()) ?>" data-close>Cancelar</a>
                <button class="btn btn-primary" type="submit"><?= $userForm['id'] ? 'Salvar alteracoes' : 'Criar usuario' ?></button>
            </div>
        </form>
    </div>
</dialog>
