<?php
/**
 * Registrar Pagamento
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Registrar Pagamento';
require_once __DIR__ . '/../../../includes/header.php';

$pdo = db();
$errors = [];

$mensalidadeIdPre = isset($_GET['mensalidade_id']) ? (int) $_GET['mensalidade_id'] : 0;

// Buscar mensalidades pendentes
$stmt = $pdo->query("
    SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula
    FROM mensalidades m
    JOIN alunos a ON m.aluno_id = a.id
    WHERE m.status IN ('pendente', 'atrasado')
    ORDER BY m.vencimento ASC
");
$mensalidades = $stmt->fetchAll();

$pagamento = [
    'mensalidade_id' => $mensalidadeIdPre,
    'valor_pago' => '',
    'data_pagamento' => date('Y-m-d'),
    'forma_pagamento' => '',
    'observacoes' => ''
];

// Pre-preencher valor se mensalidade selecionada
if ($mensalidadeIdPre) {
    foreach ($mensalidades as $m) {
        if ($m['id'] == $mensalidadeIdPre) {
            $pagamento['valor_pago'] = $m['valor_final'];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pagamento = [
        'mensalidade_id' => (int) ($_POST['mensalidade_id'] ?? 0),
        'valor_pago' => floatval(str_replace(['.', ','], ['', '.'], $_POST['valor_pago'] ?? 0)),
        'data_pagamento' => $_POST['data_pagamento'] ?? date('Y-m-d'),
        'forma_pagamento' => $_POST['forma_pagamento'] ?? '',
        'observacoes' => trim($_POST['observacoes'] ?? '')
    ];

    if (empty($pagamento['mensalidade_id'])) {
        $errors['mensalidade_id'] = 'Selecione uma mensalidade.';
    }

    if ($pagamento['valor_pago'] <= 0) {
        $errors['valor_pago'] = 'O valor deve ser maior que zero.';
    }

    if (empty($pagamento['forma_pagamento'])) {
        $errors['forma_pagamento'] = 'Selecione a forma de pagamento.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Inserir pagamento
            $stmt = $pdo->prepare("
                INSERT INTO pagamentos (mensalidade_id, valor_pago, data_pagamento, forma_pagamento, observacoes, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $pagamento['mensalidade_id'],
                $pagamento['valor_pago'],
                $pagamento['data_pagamento'],
                $pagamento['forma_pagamento'],
                $pagamento['observacoes'] ?: null,
                $_SESSION['usuario_id']
            ]);

            // Atualizar status da mensalidade
            $stmt = $pdo->prepare("UPDATE mensalidades SET status = 'pago' WHERE id = ?");
            $stmt->execute([$pagamento['mensalidade_id']]);

            $pdo->commit();

            setFlash('success', 'Pagamento registrado com sucesso!');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['geral'] = 'Erro ao registrar: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Registrar Pagamento</h2>
        <p class="text-muted">Dar baixa em mensalidade</p>
    </div>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<?php if (isset($errors['geral'])): ?>
    <div class="alert alert-danger"><?= $errors['geral'] ?></div>
<?php endif; ?>

<?php if (count($mensalidades) === 0): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <div class="icon" style="color: var(--success);"><i class="fas fa-check-circle"></i></div>
                <h3>Nenhuma mensalidade pendente!</h3>
                <p class="text-muted">Todas as mensalidades estão pagas.</p>
                <a href="/gest_scol/modules/financeiro/mensalidades/" class="btn btn-primary">Ver Mensalidades</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label required">Mensalidade</label>
                    <select name="mensalidade_id"
                        class="form-control <?= isset($errors['mensalidade_id']) ? 'error' : '' ?>" required
                        onchange="updateValor(this)">
                        <option value="">Selecione...</option>
                        <?php foreach ($mensalidades as $m): ?>
                            <option value="<?= $m['id'] ?>" data-valor="<?= $m['valor_final'] ?>"
                                <?= $pagamento['mensalidade_id'] == $m['id'] ? 'selected' : '' ?>>
                                <?= sanitize($m['aluno_matricula']) ?> - <?= sanitize($m['aluno_nome']) ?> |
                                <?= nomeMes($m['mes_referencia']) ?>/<?= $m['ano_referencia'] ?> |
                                <?= formatMoney($m['valor_final']) ?>
                                <?= $m['status'] === 'atrasado' ? ' (ATRASADO)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['mensalidade_id'])): ?>
                        <span class="form-error"><?= $errors['mensalidade_id'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Valor Pago (R$)</label>
                        <input type="text" name="valor_pago" id="valor_pago"
                            class="form-control <?= isset($errors['valor_pago']) ? 'error' : '' ?>"
                            value="<?= $pagamento['valor_pago'] ? number_format($pagamento['valor_pago'], 2, ',', '.') : '' ?>"
                            required>
                        <?php if (isset($errors['valor_pago'])): ?>
                            <span class="form-error"><?= $errors['valor_pago'] ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Data do Pagamento</label>
                        <input type="date" name="data_pagamento" class="form-control"
                            value="<?= $pagamento['data_pagamento'] ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Forma de Pagamento</label>
                        <select name="forma_pagamento"
                            class="form-control <?= isset($errors['forma_pagamento']) ? 'error' : '' ?>" required>
                            <option value="">Selecione...</option>
                            <option value="dinheiro" <?= $pagamento['forma_pagamento'] === 'dinheiro' ? 'selected' : '' ?>>
                                Dinheiro</option>
                            <option value="pix" <?= $pagamento['forma_pagamento'] === 'pix' ? 'selected' : '' ?>>PIX</option>
                            <option value="cartao_credito" <?= $pagamento['forma_pagamento'] === 'cartao_credito' ? 'selected' : '' ?>>Cartão de Crédito</option>
                            <option value="cartao_debito" <?= $pagamento['forma_pagamento'] === 'cartao_debito' ? 'selected' : '' ?>>Cartão de Débito</option>
                            <option value="boleto" <?= $pagamento['forma_pagamento'] === 'boleto' ? 'selected' : '' ?>>Boleto
                            </option>
                            <option value="transferencia" <?= $pagamento['forma_pagamento'] === 'transferencia' ? 'selected' : '' ?>>Transferência</option>
                        </select>
                        <?php if (isset($errors['forma_pagamento'])): ?>
                            <span class="form-error"><?= $errors['forma_pagamento'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea name="observacoes" class="form-control"
                        rows="2"><?= sanitize($pagamento['observacoes']) ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Confirmar Pagamento
                    </button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
    function updateValor(select) {
        const option = select.options[select.selectedIndex];
        if (option && option.dataset.valor) {
            const valor = parseFloat(option.dataset.valor).toFixed(2).replace('.', ',');
            document.getElementById('valor_pago').value = valor;
        }
    }
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>