<?php
/**
 * Nova Matrícula
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Nova Matrícula';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];

// Pré-seleção via URL
$alunoIdPre = isset($_GET['aluno_id']) ? (int) $_GET['aluno_id'] : 0;
$turmaIdPre = isset($_GET['turma_id']) ? (int) $_GET['turma_id'] : 0;

// Buscar alunos sem matrícula ativa no ano atual
$stmt = $pdo->prepare("
    SELECT a.id, a.nome, a.matricula 
    FROM alunos a 
    WHERE a.ativo = 1 
    AND a.id NOT IN (
        SELECT m.aluno_id FROM matriculas m WHERE m.ano_letivo = ? AND m.status = 'ativa'
    )
    ORDER BY a.nome
");
$stmt->execute([date('Y')]);
$alunos = $stmt->fetchAll();

// Buscar turmas do ano atual
$stmt = $pdo->prepare("
    SELECT t.id, t.nome, s.nome as serie_nome, t.turno,
           t.capacidade - (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as vagas
    FROM turmas t
    JOIN series s ON t.serie_id = s.id
    WHERE t.ano_letivo = ? AND t.ativo = 1
    ORDER BY s.ordem, t.nome
");
$stmt->execute([date('Y')]);
$turmas = $stmt->fetchAll();

$matricula = [
    'aluno_id' => $alunoIdPre,
    'turma_id' => $turmaIdPre,
    'ano_letivo' => date('Y'),
    'data_matricula' => date('Y-m-d'),
    'observacoes' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricula = [
        'aluno_id' => (int) ($_POST['aluno_id'] ?? 0),
        'turma_id' => (int) ($_POST['turma_id'] ?? 0),
        'ano_letivo' => (int) ($_POST['ano_letivo'] ?? date('Y')),
        'data_matricula' => $_POST['data_matricula'] ?? date('Y-m-d'),
        'observacoes' => trim($_POST['observacoes'] ?? '')
    ];

    if (empty($matricula['aluno_id'])) {
        $errors['aluno_id'] = 'Selecione um aluno.';
    }

    if (empty($matricula['turma_id'])) {
        $errors['turma_id'] = 'Selecione uma turma.';
    }

    // Verificar se já está matriculado
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM matriculas WHERE aluno_id = ? AND ano_letivo = ? AND status = 'ativa'");
        $stmt->execute([$matricula['aluno_id'], $matricula['ano_letivo']]);
        if ($stmt->fetch()) {
            $errors['aluno_id'] = 'Este aluno já possui matrícula ativa neste ano.';
        }
    }

    // Verificar vagas
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            SELECT t.capacidade - (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as vagas
            FROM turmas t WHERE t.id = ?
        ");
        $stmt->execute([$matricula['turma_id']]);
        $vagas = $stmt->fetchColumn();
        if ($vagas <= 0) {
            $errors['turma_id'] = 'Não há vagas disponíveis nesta turma.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO matriculas (aluno_id, turma_id, ano_letivo, data_matricula, observacoes, status)
                VALUES (?, ?, ?, ?, ?, 'ativa')
            ");
            $stmt->execute([
                $matricula['aluno_id'],
                $matricula['turma_id'],
                $matricula['ano_letivo'],
                $matricula['data_matricula'],
                $matricula['observacoes'] ?: null
            ]);

            $id = $pdo->lastInsertId();
            setFlash('success', 'Matrícula realizada com sucesso!');
            header("Location: view.php?id=$id");
            exit;
        } catch (PDOException $e) {
            $errors['geral'] = 'Erro ao salvar: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Nova Matrícula</h2>
        <p class="text-muted">Ano Letivo: <?= date('Y') ?></p>
    </div>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<?php if (isset($errors['geral'])): ?>
    <div class="alert alert-danger"><?= $errors['geral'] ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="ano_letivo" value="<?= date('Y') ?>">

            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Aluno</label>
                    <select name="aluno_id" class="form-control <?= isset($errors['aluno_id']) ? 'error' : '' ?>"
                        required>
                        <option value="">Selecione o aluno...</option>
                        <?php foreach ($alunos as $a): ?>
                            <option value="<?= $a['id'] ?>" <?= $matricula['aluno_id'] == $a['id'] ? 'selected' : '' ?>>
                                <?= sanitize($a['matricula']) ?> - <?= sanitize($a['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['aluno_id'])): ?>
                        <span class="form-error"><?= $errors['aluno_id'] ?></span>
                    <?php endif; ?>
                    <span class="form-hint">
                        <a href="/gest_scol/modules/alunos/create.php">Cadastrar novo aluno</a>
                    </span>
                </div>

                <div class="form-group">
                    <label class="form-label required">Data da Matrícula</label>
                    <input type="date" name="data_matricula" class="form-control"
                        value="<?= $matricula['data_matricula'] ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label required">Turma</label>
                <select name="turma_id" class="form-control <?= isset($errors['turma_id']) ? 'error' : '' ?>" required>
                    <option value="">Selecione a turma...</option>
                    <?php foreach ($turmas as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $matricula['turma_id'] == $t['id'] ? 'selected' : '' ?>
                            <?= $t['vagas'] <= 0 ? 'disabled' : '' ?>>
                            <?= sanitize($t['serie_nome']) ?> - <?= sanitize($t['nome']) ?>
                            (<?= nomeTurno($t['turno']) ?>)
                            - <?= $t['vagas'] ?> vagas
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['turma_id'])): ?>
                    <span class="form-error"><?= $errors['turma_id'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="observacoes" class="form-control"
                    rows="3"><?= sanitize($matricula['observacoes']) ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i> Realizar Matrícula
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>