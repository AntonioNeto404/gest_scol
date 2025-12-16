<?php
/**
 * Visualizar Mensalidade
 */
$pageTitle = 'Detalhes da Mensalidade';
require_once __DIR__ . '/../../../includes/header.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula
    FROM mensalidades m
    JOIN alunos a ON m.aluno_id = a.id
    WHERE m.id = ?
");
$stmt->execute([$id]);
$mensalidade = $stmt->fetch();

if (!$mensalidade) {
    setFlash('error', 'Mensalidade não encontrada.');
    header('Location: index.php');
    exit;
}

// Buscar pagamentos
$stmt = $pdo->prepare("SELECT * FROM pagamentos WHERE mensalidade_id = ? ORDER BY data_pagamento DESC");
$stmt->execute([$id]);
$pagamentos = $stmt->fetchAll();
?>

<div class="d-flex justify-between align-center mb-lg">
    <h2>Mensalidade - <?= nomeMes($mensalidade['mes_referencia']) ?>/<?= $mensalidade['ano_referencia'] ?></h2>
    <a href="index.php?ano=<?= $mensalidade['ano_referencia'] ?>" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>
</div>

<div class="d-flex gap-lg flex-wrap">
    <div class="card" style="flex: 1;">
        <div class="card-header">
            <h3 class="card-title">Informações</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted">Aluno</td>
                    <td>
                        <strong><?= sanitize($mensalidade['aluno_matricula']) ?></strong> -
                        <?= sanitize($mensalidade['aluno_nome']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="text-muted">Referência</td>
                    <td><?= nomeMes($mensalidade['mes_referencia']) ?>/<?= $mensalidade['ano_referencia'] ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Valor Original</td>
                    <td><?= formatMoney($mensalidade['valor']) ?></td>
                </tr>
                <?php if ($mensalidade['desconto'] > 0): ?>
                    <tr>
                        <td class="text-muted">Desconto</td>
                        <td class="text-success">- <?= formatMoney($mensalidade['desconto']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="text-muted">Valor Final</td>
                    <td><strong><?= formatMoney($mensalidade['valor_final']) ?></strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Vencimento</td>
                    <td><?= formatDate($mensalidade['vencimento']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Status</td>
                    <td><?= statusBadge($mensalidade['status'], 'mensalidade') ?></td>
                </tr>
            </table>

            <?php if ($mensalidade['status'] !== 'pago'): ?>
                <div class="mt-lg">
                    <a href="/gest_scol/modules/financeiro/pagamentos/registrar.php?mensalidade_id=<?= $mensalidade['id'] ?>"
                        class="btn btn-success">
                        <i class="fas fa-dollar-sign"></i> Registrar Pagamento
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="flex: 1;">
        <div class="card-header">
            <h3 class="card-title">Pagamentos</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (count($pagamentos) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Valor</th>
                            <th>Forma</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagamentos as $p): ?>
                            <tr>
                                <td><?= formatDate($p['data_pagamento']) ?></td>
                                <td><strong><?= formatMoney($p['valor_pago']) ?></strong></td>
                                <td><?= ucfirst(str_replace('_', ' ', $p['forma_pagamento'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p class="text-muted">Nenhum pagamento registrado.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>