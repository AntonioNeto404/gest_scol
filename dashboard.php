<?php
/**
 * Dashboard Principal
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/includes/header.php';

$pdo = db();

// Estatísticas
$stats = [];

// Total de alunos ativos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM alunos WHERE ativo = 1");
$stats['alunos'] = $stmt->fetch()['total'];

// Total de turmas ativas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM turmas WHERE ativo = 1 AND ano_letivo = " . date('Y'));
$stats['turmas'] = $stmt->fetch()['total'];

// Total de professores ativos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM professores WHERE ativo = 1");
$stats['professores'] = $stmt->fetch()['total'];

// Mensalidades pendentes
$stmt = $pdo->query("SELECT COUNT(*) as total FROM mensalidades WHERE status IN ('pendente', 'atrasado')");
$stats['pendentes'] = $stmt->fetch()['total'];

// Valor total pendente
$stmt = $pdo->query("SELECT COALESCE(SUM(valor_final), 0) as total FROM mensalidades WHERE status IN ('pendente', 'atrasado')");
$stats['valor_pendente'] = $stmt->fetch()['total'];

// Matrículas do mês
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM matriculas WHERE MONTH(data_matricula) = ? AND YEAR(data_matricula) = ?");
$stmt->execute([date('m'), date('Y')]);
$stats['matriculas_mes'] = $stmt->fetch()['total'];

// Últimos alunos cadastrados
$stmt = $pdo->query("SELECT * FROM alunos WHERE ativo = 1 ORDER BY created_at DESC LIMIT 5");
$ultimosAlunos = $stmt->fetchAll();

// Mensalidades atrasadas
$stmt = $pdo->query("
    SELECT m.*, a.nome as aluno_nome 
    FROM mensalidades m 
    JOIN alunos a ON m.aluno_id = a.id 
    WHERE m.status = 'atrasado' 
    ORDER BY m.vencimento ASC 
    LIMIT 5
");
$mensalidadesAtrasadas = $stmt->fetchAll();
?>

<div class="animate-fadeIn">
    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?= number_format($stats['alunos'], 0, ',', '.') ?></div>
                <div class="stat-label">Alunos Ativos</div>
            </div>
        </div>

        <div class="stat-card success">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?= number_format($stats['turmas'], 0, ',', '.') ?></div>
                <div class="stat-label">Turmas <?= date('Y') ?></div>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?= number_format($stats['professores'], 0, ',', '.') ?></div>
                <div class="stat-label">Professores</div>
            </div>
        </div>

        <div class="stat-card danger">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?= number_format($stats['pendentes'], 0, ',', '.') ?></div>
                <div class="stat-label">Mensalidades Pendentes</div>
                <div class="stat-change negative">
                    <?= formatMoney($stats['valor_pendente']) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card mb-xl">
        <div class="card-header">
            <h3 class="card-title">Ações Rápidas</h3>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="/gest_scol/modules/alunos/create.php" class="quick-action">
                    <div class="icon"><i class="fas fa-user-plus"></i></div>
                    <span>Novo Aluno</span>
                </a>
                <a href="/gest_scol/modules/matriculas/create.php" class="quick-action">
                    <div class="icon"><i class="fas fa-file-signature"></i></div>
                    <span>Nova Matrícula</span>
                </a>
                <a href="/gest_scol/modules/financeiro/pagamentos/registrar.php" class="quick-action">
                    <div class="icon"><i class="fas fa-dollar-sign"></i></div>
                    <span>Registrar Pagamento</span>
                </a>
                <a href="/gest_scol/modules/diario/" class="quick-action">
                    <div class="icon"><i class="fas fa-clipboard-check"></i></div>
                    <span>Fazer Chamada</span>
                </a>
                <a href="/gest_scol/modules/turmas/create.php" class="quick-action">
                    <div class="icon"><i class="fas fa-plus-circle"></i></div>
                    <span>Nova Turma</span>
                </a>
            </div>
        </div>
    </div>

    <div class="d-flex gap-lg flex-wrap">
        <!-- Últimos Alunos -->
        <div class="card" style="flex: 1; min-width: 300px;">
            <div class="card-header">
                <h3 class="card-title">Últimos Alunos Cadastrados</h3>
                <a href="/gest_scol/modules/alunos/" class="btn btn-sm btn-outline">Ver todos</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (count($ultimosAlunos) > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Nome</th>
                                    <th>Cadastro</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimosAlunos as $aluno): ?>
                                    <tr>
                                        <td><strong><?= sanitize($aluno['matricula']) ?></strong></td>
                                        <td><?= sanitize($aluno['nome']) ?></td>
                                        <td><?= formatDate($aluno['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <h3>Nenhum aluno cadastrado</h3>
                        <p>Comece cadastrando seu primeiro aluno.</p>
                        <a href="/gest_scol/modules/alunos/create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Cadastrar Aluno
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mensalidades Atrasadas -->
        <div class="card" style="flex: 1; min-width: 300px;">
            <div class="card-header">
                <h3 class="card-title">Mensalidades Atrasadas</h3>
                <a href="/gest_scol/modules/financeiro/mensalidades/" class="btn btn-sm btn-outline">Ver todas</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (count($mensalidadesAtrasadas) > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Aluno</th>
                                    <th>Ref.</th>
                                    <th>Valor</th>
                                    <th>Venc.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mensalidadesAtrasadas as $msg): ?>
                                    <tr>
                                        <td><?= sanitize($msg['aluno_nome']) ?></td>
                                        <td><?= nomeMes($msg['mes_referencia']) ?>/<?= $msg['ano_referencia'] ?></td>
                                        <td><strong><?= formatMoney($msg['valor_final']) ?></strong></td>
                                        <td class="text-danger"><?= formatDate($msg['vencimento']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon" style="color: var(--success);"><i class="fas fa-check-circle"></i></div>
                        <h3>Tudo em dia!</h3>
                        <p>Não há mensalidades atrasadas.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>