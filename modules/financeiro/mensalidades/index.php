<?php
/**
 * Lista de Mensalidades
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Mensalidades';
require_once __DIR__ . '/../../../includes/header.php';

$pdo = db();

$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : date('Y');
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$alunoId = isset($_GET['aluno_id']) ? (int) $_GET['aluno_id'] : 0;

// Construir query
$sql = "
    SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula
    FROM mensalidades m
    JOIN alunos a ON m.aluno_id = a.id
    WHERE m.ano_referencia = ?
";
$params = [$ano];

if ($mes) {
    $sql .= " AND m.mes_referencia = ?";
    $params[] = $mes;
}

if ($status) {
    $sql .= " AND m.status = ?";
    $params[] = $status;
}

if ($alunoId) {
    $sql .= " AND m.aluno_id = ?";
    $params[] = $alunoId;
}

$sql .= " ORDER BY m.vencimento DESC, a.nome";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mensalidades = $stmt->fetchAll();

// Totais
$totalPendente = 0;
$totalPago = 0;
foreach ($mensalidades as $m) {
    if ($m['status'] === 'pago') {
        $totalPago += $m['valor_final'];
    } else {
        $totalPendente += $m['valor_final'];
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Mensalidades</h2>
        <p class="text-muted"><?= count($mensalidades) ?> registros</p>
    </div>
    <div class="d-flex gap-md">
        <a href="gerar.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Gerar Mensalidades
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-lg">
    <div class="card-body">
        <form method="GET" class="d-flex gap-md flex-wrap align-center">
            <select name="ano" class="form-control" style="width: auto;">
                <?php for ($y = date('Y') + 1; $y >= date('Y') - 2; $y--): ?>
                    <option value="<?= $y ?>" <?= $ano == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>

            <select name="mes" class="form-control" style="width: auto;">
                <option value="">Todos os meses</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $mes == $m ? 'selected' : '' ?>><?= nomeMes($m) ?></option>
                <?php endfor; ?>
            </select>

            <select name="status" class="form-control" style="width: auto;">
                <option value="">Todos</option>
                <option value="pendente" <?= $status === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                <option value="pago" <?= $status === 'pago' ? 'selected' : '' ?>>Pago</option>
                <option value="atrasado" <?= $status === 'atrasado' ? 'selected' : '' ?>>Atrasado</option>
            </select>

            <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filtrar</button>
            <a href="index.php" class="btn btn-outline">Limpar</a>
        </form>
    </div>
</div>

<!-- Resumo -->
<div class="stats-grid mb-lg">
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= formatMoney($totalPago) ?></div>
            <div class="stat-label">Total Recebido</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= formatMoney($totalPendente) ?></div>
            <div class="stat-label">Total Pendente</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (count($mensalidades) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Referência</th>
                            <th>Valor</th>
                            <th>Vencimento</th>
                            <th>Status</th>
                            <th width="120">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mensalidades as $msg): ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($msg['aluno_matricula']) ?></strong><br>
                                    <small class="text-muted"><?= sanitize($msg['aluno_nome']) ?></small>
                                </td>
                                <td><?= nomeMes($msg['mes_referencia']) ?>/<?= $msg['ano_referencia'] ?></td>
                                <td>
                                    <?php if ($msg['desconto'] > 0): ?>
                                        <small class="text-muted"
                                            style="text-decoration: line-through;"><?= formatMoney($msg['valor']) ?></small><br>
                                    <?php endif; ?>
                                    <strong><?= formatMoney($msg['valor_final']) ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $venc = strtotime($msg['vencimento']);
                                    $hoje = strtotime(date('Y-m-d'));
                                    $class = $msg['status'] !== 'pago' && $venc < $hoje ? 'text-danger' : '';
                                    ?>
                                    <span class="<?= $class ?>"><?= formatDate($msg['vencimento']) ?></span>
                                </td>
                                <td><?= statusBadge($msg['status'], 'mensalidade') ?></td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($msg['status'] !== 'pago'): ?>
                                            <a href="/gest_scol/modules/financeiro/pagamentos/registrar.php?mensalidade_id=<?= $msg['id'] ?>"
                                                class="btn btn-sm btn-success" title="Registrar Pagamento">
                                                <i class="fas fa-dollar-sign"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="view.php?id=<?= $msg['id'] ?>" class="btn btn-icon btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
                <h3>Nenhuma mensalidade encontrada</h3>
                <a href="gerar.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Gerar Mensalidades
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>