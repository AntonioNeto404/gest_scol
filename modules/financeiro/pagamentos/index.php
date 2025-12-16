<?php
/**
 * Lista de Pagamentos
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Pagamentos';
require_once __DIR__ . '/../../../includes/header.php';

$pdo = db();

$dataInicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$dataFim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT p.*, m.mes_referencia, m.ano_referencia, a.nome as aluno_nome, a.matricula as aluno_matricula
    FROM pagamentos p
    JOIN mensalidades m ON p.mensalidade_id = m.id
    JOIN alunos a ON m.aluno_id = a.id
    WHERE p.data_pagamento BETWEEN ? AND ?
    ORDER BY p.data_pagamento DESC
");
$stmt->execute([$dataInicio, $dataFim]);
$pagamentos = $stmt->fetchAll();

$total = array_sum(array_column($pagamentos, 'valor_pago'));
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Pagamentos Recebidos</h2>
        <p class="text-muted"><?= count($pagamentos) ?> pagamentos no período</p>
    </div>
    <a href="registrar.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Registrar Pagamento
    </a>
</div>

<!-- Filtros -->
<div class="card mb-lg">
    <div class="card-body">
        <form method="GET" class="d-flex gap-md flex-wrap align-center">
            <div class="form-group" style="margin: 0;">
                <label class="form-label">Data Início</label>
                <input type="date" name="data_inicio" class="form-control" value="<?= $dataInicio ?>">
            </div>
            <div class="form-group" style="margin: 0;">
                <label class="form-label">Data Fim</label>
                <input type="date" name="data_fim" class="form-control" value="<?= $dataFim ?>">
            </div>
            <button type="submit" class="btn btn-secondary" style="margin-top: 24px;">
                <i class="fas fa-filter"></i> Filtrar
            </button>
        </form>
    </div>
</div>

<!-- Total -->
<div class="card mb-lg" style="background: var(--gradient-primary); color: white;">
    <div class="card-body d-flex justify-between align-center">
        <div>
            <h3 style="color: white;">Total Recebido no Período</h3>
            <p style="opacity: 0.8; margin: 0;"><?= formatDate($dataInicio) ?> a <?= formatDate($dataFim) ?></p>
        </div>
        <div style="font-size: 2rem; font-weight: 700;">
            <?= formatMoney($total) ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (count($pagamentos) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Aluno</th>
                            <th>Referência</th>
                            <th>Valor</th>
                            <th>Forma</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagamentos as $p): ?>
                            <tr>
                                <td><?= formatDate($p['data_pagamento']) ?></td>
                                <td>
                                    <strong><?= sanitize($p['aluno_matricula']) ?></strong><br>
                                    <small class="text-muted"><?= sanitize($p['aluno_nome']) ?></small>
                                </td>
                                <td><?= nomeMes($p['mes_referencia']) ?>/<?= $p['ano_referencia'] ?></td>
                                <td><strong class="text-success"><?= formatMoney($p['valor_pago']) ?></strong></td>
                                <td>
                                    <span class="badge badge-secondary">
                                        <?= ucfirst(str_replace('_', ' ', $p['forma_pagamento'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                <h3>Nenhum pagamento no período</h3>
                <p class="text-muted">Não encontramos pagamentos entre as datas selecionadas.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>