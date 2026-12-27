<?php

declare(strict_types=1);

/** @var list<array> $users */
?>
<section class="panel users-panel">
    <div class="panel-tools users-panel-tools">
        <div>
            <h2 class="chart-title">Usuarios cadastrados</h2>
            <p class="users-subtitle">Gerencie acessos administrativos e perfis da equipe.</p>
        </div>
        <a class="btn btn-primary" href="painel.php?secao=usuarios&amp;novo_usuario=1">Cadastrar usuario</a>
    </div>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Tabela de usuarios">
        <table>
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Nome</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Perfil</th>
                    <th scope="col">Data de cadastro</th>
                    <th scope="col">Acao</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int) $user['id'] ?></td>
                        <td><?= e($user['name']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><span class="user-role-chip <?= $user['role'] === 'admin' ? 'role-admin' : 'role-funcionario' ?>"><?= e(formatRoleLabel($user['role'])) ?></span></td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-warning" href="painel.php?secao=usuarios&amp;edit_usuario=<?= (int) $user['id'] ?>" aria-label="Editar <?= e($user['name']) ?>">Editar</a>
                                <?php if ((int) $user['id'] !== currentUserId()): ?>
                                    <form method="post" action="painel.php?secao=usuarios" data-confirm="Excluir o usuario <?= e($user['name']) ?>?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <button class="btn btn-danger" type="submit" aria-label="Excluir <?= e($user['name']) ?>">Excluir</button>
                                    </form>
                                <?php else: ?>
                                    <span class="table-view-only">Usuario atual</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
