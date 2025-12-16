<?php
/**
 * Página de Login
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/includes/auth.php';

// Se já está logado, redireciona para dashboard
if (isLoggedIn()) {
    header('Location: /gest_scol/dashboard.php');
    exit;
}

$error = '';

// Processar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $error = 'Preencha todos os campos.';
    } elseif (login($email, $senha)) {
        header('Location: /gest_scol/dashboard.php');
        exit;
    } else {
        $error = 'E-mail ou senha incorretos.';
    }
}

// Verificar se existe erro na URL
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'login_required') {
        $error = 'Você precisa fazer login para acessar esta página.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Gestão Escolar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/gest_scol/assets/css/style.css">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-card animate-slideUp">
            <div class="login-logo">
                <div class="icon">🎓</div>
                <h1>GestEscolar</h1>
                <p>Sistema de Gestão Escolar</p>
            </div>

            <?php if ($error): ?>
                <div class="login-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form class="login-form" method="POST" action="">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="seu@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="••••••••" required
                        autocomplete="current-password">
                </div>

                <button type="submit" class="btn-login">
                    Entrar
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.5rem;">
                <small style="color: rgba(255,255,255,0.5);">
                    Acesso: admin@escola.com / password
                </small>
            </div>
        </div>
    </div>
</body>

</html>