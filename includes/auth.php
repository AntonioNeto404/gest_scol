<?php
/**
 * Funções de Autenticação
 * Sistema de Gestão Escolar
 */

session_start();

require_once __DIR__ . '/../config/database.php';

/**
 * Realiza o login do usuário
 */
function login($email, $senha)
{
    $pdo = db();

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senha'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_tipo'] = $usuario['tipo'];
        $_SESSION['logado'] = true;

        // Atualizar último acesso
        $stmt = $pdo->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?");
        $stmt->execute([$usuario['id']]);

        return true;
    }

    return false;
}

/**
 * Realiza o logout
 */
function logout()
{
    session_unset();
    session_destroy();
}

/**
 * Verifica se o usuário está logado
 */
function isLoggedIn()
{
    return isset($_SESSION['logado']) && $_SESSION['logado'] === true;
}

/**
 * Verifica se o usuário tem determinado nível de acesso
 */
function hasRole($roles)
{
    if (!isLoggedIn())
        return false;

    if (is_string($roles)) {
        $roles = [$roles];
    }

    return in_array($_SESSION['usuario_tipo'], $roles);
}

/**
 * Protege a página - redireciona se não logado
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: /gest_scol/index.php?error=login_required');
        exit;
    }
}

/**
 * Protege a página por nível de acesso
 */
function requireRole($roles)
{
    requireLogin();

    if (!hasRole($roles)) {
        header('Location: /gest_scol/dashboard.php?error=access_denied');
        exit;
    }
}

/**
 * Retorna o usuário logado
 */
function getUsuarioLogado()
{
    if (!isLoggedIn())
        return null;

    return [
        'id' => $_SESSION['usuario_id'],
        'nome' => $_SESSION['usuario_nome'],
        'email' => $_SESSION['usuario_email'],
        'tipo' => $_SESSION['usuario_tipo']
    ];
}

/**
 * Gera hash seguro de senha
 */
function hashSenha($senha)
{
    return password_hash($senha, PASSWORD_DEFAULT);
}

/**
 * Gera token CSRF
 */
function generateCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 */
function validateCsrfToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
