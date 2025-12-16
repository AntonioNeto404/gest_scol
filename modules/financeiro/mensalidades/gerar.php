<?php
/**
 * Gerar Mensalidades em Lote
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Gerar Mensalidades';
require_once __DIR__ . '/../../../includes/header.php';

$pdo = db();
$errors = [];
$success = false;

// Configurações padrão
$valorPadrao = getConfig('valor_mensalidade', 800);
$diaVencimento = getConfig('dia_vencimento', 10);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mes = (int) ($_POST['mes'] ?? 0);
    $ano = (int) ($_POST['ano'] ?? date('Y'));
    $valor = floatval(str_replace(['.', ','], ['', '.'], $_POST['valor'] ?? $valorPadrao));
    $diaVenc = (int) ($_POST['dia_vencimento'] ?? $diaVencimento);

    if ($mes < 1 || $mes > 12) {
        $errors[] = 'Selecione um mês válido.';
    }

    if ($valor <= 0) {
        $errors[] = 'O valor deve ser maior que zero.';
    }

    if (empty($errors)) {
        // Buscar alunos com matrícula ativa no ano
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.aluno_id, m.id as matricula_id
            FROM matriculas m
            WHERE m.ano_letivo = ? AND m.status = 'ativa'
        ");
        $stmt->execute([$ano]);
        $matriculas = $stmt->fetchAll();

        if (count($matriculas) === 0) {
            $errors[] = 'Não há alunos com matrícula ativa para o ano selecionado.';
        } else {
            $vencimento = sprintf('%04d-%02d-%02d', $ano, $mes, min($diaVenc, 28));
            $gerados = 0;
            $existentes = 0;

            foreach ($matriculas as $mat) {
                // Verificar se já existe mensalidade para este aluno/mês/ano
                $stmt = $pdo->prepare("SELECT id FROM mensalidades WHERE aluno_id = ? AND mes_referencia = ? AND ano_referencia = ?");
                $stmt->execute([$mat['aluno_id'], $mes, $ano]);

                if (!$stmt->fetch()) {
                    $stmt = $pdo->prepare("
                        INSERT INTO mensalidades (aluno_id, matricula_id, mes_referencia, ano_referencia, valor, valor_final, vencimento, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pendente')
                    ");
                    $stmt->execute([$mat['aluno_id'], $mat['matricula_id'], $mes, $ano, $valor, $valor, $vencimento]);
                    $gerados++;
                } else {
                    $existentes++;
                }
            }

            if ($gerados > 0) {
                setFlash('success', "Geradas $gerados mensalidades para " . nomeMes($mes) . "/$ano." . ($existentes > 0 ? " ($existentes já existiam)" : ""));
                header("Location: index.php?ano=$ano&mes=$mes");
                exit;
            } else {
                $errors[] = "Todas as mensalidades para $mes/$ano já existem.";
            }
        }
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gerar Mensalidades</h2>
        <p class="text-muted">Gere mensalidades em lote para todos os alunos matriculados</p>
    </div>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul style="margin: 0; padding-left: 20px;">
            <?php foreach ($errors as $e): ?>
                <li><?= $e ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Mês de Referência</label>
                    <select name="mes" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= isset($_POST['mes']) && $_POST['mes'] == $m ? 'selected' : '' ?>>
                                <?= nomeMes($m) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required">Ano</label>
                    <select name="ano" class="form-control" required>
                        <?php for ($y = date('Y') + 1; $y >= date('Y') - 1; $y--): ?>
                            <option value="<?= $y ?>" <?= (isset($_POST['ano']) ? $_POST['ano'] : date('Y')) == $y ? 'selected' : '' ?>>
                                <?= $y ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required">Valor (R$)</label>
                    <input type="text" name="valor" class="form-control"
                        value="<?= number_format($valorPadrao, 2, ',', '.') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label required">Dia de Vencimento</label>
                    <input type="number" name="dia_vencimento" class="form-control" value="<?= $diaVencimento ?>"
                        min="1" max="28" required>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                As mensalidades serão geradas para todos os alunos com matrícula ativa no ano selecionado.
                Mensalidades já existentes não serão duplicadas.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-cog"></i> Gerar Mensalidades
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>