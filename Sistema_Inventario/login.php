<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

if (isLoggedIn()) {
    header('Location: painel.php');
    exit;
}

$error = [
    'timeout' => 'Sua sessao expirou por inatividade. Entre novamente.',
    'changed' => 'Sua conta foi alterada. Entre novamente.',
][inputText($_GET, 'status')] ?? '';
$email = inputText($_POST, 'email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $password = is_string($_POST['password'] ?? null) ? str_replace("\0", '', $_POST['password']) : '';

    if ($email === '' || $password === '') {
        $error = 'Preencha e-mail e senha.';
    } elseif (loginIsBlocked(db(), $keys = loginKeys($email))) {
        http_response_code(429);
        header('Retry-After: ' . LOGIN_WINDOW_MINUTES * 60);
        $error = 'Muitas tentativas. Aguarde ' . LOGIN_WINDOW_MINUTES . ' minutos e tente de novo.';
    } else {
        recordLoginAttempt(db(), $keys);

        $stmt = db()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Mesmo custo de uma senha errada: o tempo de resposta nao revela se o e-mail existe.
            password_hash($password, PASSWORD_DEFAULT);
        } elseif (password_verify($password, (string) $user['password_hash'])) {
            clearLoginAttempts(db(), $keys);

            // ID e token novos: os de antes do login deixam de valer.
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = (string) $user['name'];
            $_SESSION['user_email'] = (string) $user['email'];
            $_SESSION['user_role'] = (string) $user['role'];
            $_SESSION['credential'] = credentialStamp((string) $user['password_hash']);
            $_SESSION['login_at'] = time();
            $_SESSION['last_activity_at'] = time();

            redirectAfterPost('painel.php');
        }

        $error = 'E-mail ou senha incorretos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Gestor de Inventario</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <main class="page-shell">
        <section class="auth-wrap">
            <div class="auth-right auth-login-side">
                <form class="login-card" method="post" action="login.php">
                    <?= csrfField() ?>
                    <span class="brand-chip brand-chip-login">Gestor de Inventario</span>
                    <h1>Entrar na conta</h1>
                    <p class="subtle">Acesso rapido para operacao diaria do estoque.</p>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <div class="field">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" placeholder="voce@empresa.com" autocomplete="username" value="<?= e($email) ?>" required>
                    </div>

                    <div class="field">
                        <label for="password">Senha</label>
                        <input type="password" id="password" name="password" placeholder="Digite sua senha" autocomplete="current-password" required>
                    </div>

                    <button class="btn btn-primary" type="submit" style="width:100%;">Entrar</button>
                    <p class="subtle">Esqueceu a senha? Fale com um administrador do sistema.</p>
                </form>
            </div>

            <aside class="auth-left auth-visual-side">
                <h2>Controle de produtos, categorias e estoque em um unico painel.</h2>
                <p>Entre com sua conta para gerenciar o inventario com seguranca e acompanhar os indicadores em tempo real.</p>
                <img class="auth-hero" src="assets/images/login.webp" width="640" height="541" alt="">
            </aside>
        </section>

        <footer class="login-footer">Feito por Patrick Souza</footer>
    </main>
</body>
</html>
