<?php
/**
 * Header Template
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

requireLogin();

$usuario = getUsuarioLogado();
$currentPage = basename($_SERVER['PHP_SELF']);

// Definir título e breadcrumb baseado na página
$pageConfig = [
    'dashboard.php' => ['title' => 'Dashboard', 'breadcrumb' => []],
    'index.php' => ['title' => 'Alunos', 'breadcrumb' => [['label' => 'Acadêmico']]],
    'create.php' => ['title' => 'Novo Registro', 'breadcrumb' => []],
    'edit.php' => ['title' => 'Editar Registro', 'breadcrumb' => []],
    'view.php' => ['title' => 'Visualizar', 'breadcrumb' => []],
];

$pageTitle = $pageConfig[$currentPage]['title'] ?? 'Página';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Sistema de Gestão Escolar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="/gest_scol/assets/css/style.css">
</head>

<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="icon">🎓</div>
                    <span>GestEscolar</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Menu Principal</div>
                    <a href="/gest_scol/dashboard.php"
                        class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-chart-pie"></i></span>
                        Dashboard
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Acadêmico</div>
                    <a href="/gest_scol/modules/alunos/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/alunos') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-user-graduate"></i></span>
                        Alunos
                    </a>
                    <a href="/gest_scol/modules/turmas/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/turmas') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-users"></i></span>
                        Turmas
                    </a>
                    <a href="/gest_scol/modules/disciplinas/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/disciplinas') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-book"></i></span>
                        Disciplinas
                    </a>
                    <a href="/gest_scol/modules/matriculas/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/matriculas') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-file-signature"></i></span>
                        Matrículas
                    </a>
                    <a href="/gest_scol/modules/professores/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/professores') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-chalkboard-teacher"></i></span>
                        Professores
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Diário de Classe</div>
                    <a href="/gest_scol/modules/diario/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/diario') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-clipboard-list"></i></span>
                        Chamada
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Financeiro</div>
                    <a href="/gest_scol/modules/financeiro/mensalidades/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/mensalidades') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-file-invoice-dollar"></i></span>
                        Mensalidades
                    </a>
                    <a href="/gest_scol/modules/financeiro/pagamentos/"
                        class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/pagamentos') !== false ? 'active' : '' ?>">
                        <span class="icon"><i class="fas fa-money-bill-wave"></i></span>
                        Pagamentos
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($usuario['nome'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?= sanitize($usuario['nome']) ?></div>
                        <div class="user-role"><?= ucfirst($usuario['tipo']) ?></div>
                    </div>
                    <a href="/gest_scol/logout.php" class="btn-logout" title="Sair">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="main-header">
                <div class="header-left">
                    <button class="menu-toggle" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title"><?= $pageTitle ?></h1>
                </div>
                <div class="header-right">
                    <span class="text-muted"><?= date('d/m/Y H:i') ?></span>
                </div>
            </header>

            <div class="content-wrapper">
                <?php renderFlash(); ?>