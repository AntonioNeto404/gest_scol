<?php
/**
 * Editar Turma
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Editar Turma';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    setFlash('error', 'Turma não encontrada.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM turmas WHERE id = ? AND ativo = 1");
$stmt->execute([$id]);
$turma = $stmt->fetch();

if (!$turma) {
    setFlash('error', 'Turma não encontrada.');
    header('Location: index.php');
    exit;
}

// Buscar séries
$stmt = $pdo->query("SELECT * FROM series ORDER BY ordem");
$series = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'nome' => trim($_POST['nome'] ?? ''),
        'serie_id' => (int) ($_POST['serie_id'] ?? 0),
        'turno' => $_POST['turno'] ?? '',
        'sala' => trim($_POST['sala'] ?? ''),
        'capacidade' => (int) ($_POST['capacidade'] ?? 30)
    ];

    if (empty($dados['nome'])) {
        $errors['nome'] = 'O nome é obrigatório.';
    }

    if (empty($dados['serie_id'])) {
        $errors['serie_id'] = 'Selecione uma série.';
    }

    if (empty($dados['turno'])) {
        $errors['turno'] = 'Selecione um turno.';
    }

    // Verificar duplicidade
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM turmas WHERE nome = ? AND ano_letivo = ? AND id != ? AND ativo = 1");
        $stmt->execute([$dados['nome'], $turma['ano_letivo'], $id]);
        if ($stmt->fetch()) {
            $errors['nome'] = 'Já existe uma turma com este nome para este ano.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE turmas SET nome = ?, serie_id = ?, turno = ?, sala = ?, capacidade = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $dados['nome'],
                $dados['serie_id'],
                $dados['turno'],
                $dados['sala'] ?: null,
                $dados['capacidade'],
                $id
            ]);

            setFlash('success', 'Turma atualizada com sucesso!');
            header("Location: view.php?id=$id");
            exit;
        } catch (PDOException $e) {
            $errors['geral'] = 'Erro ao salvar: ' . $e->getMessage();
        }
    }

    $turma = array_merge($turma, $dados);
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Editar Turma</h2>
        <p class="text-muted">Ano Letivo: <?= $turma['ano_letivo'] ?></p>
    </div>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>
</div>

<?php if (isset($errors['geral'])): ?>
    <div class="alert alert-danger"><?= $errors['geral'] ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Nome da Turma</label>
                    <input type="text" name="nome" class="form-control <?= isset($errors['nome']) ? 'error' : '' ?>"
                        value="<?= sanitize($turma['nome']) ?>" required>
                    <?php if (isset($errors['nome'])): ?>
                        <span class="form-error"><?= $errors['nome'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label required">Série/Ano</label>
                    <select name="serie_id" class="form-control <?= isset($errors['serie_id']) ? 'error' : '' ?>"
                        required>
                        <option value="">Selecione...</option>
                        <?php
                        $nivelAtual = '';
                        foreach ($series as $serie):
                            if ($serie['nivel'] !== $nivelAtual):
                                if ($nivelAtual)
                                    echo '</optgroup>';
                                $nivelAtual = $serie['nivel'];
                                echo '<optgroup label="' . nomeNivel($nivelAtual) . '">';
                            endif;
                            ?>
                            <option value="<?= $serie['id'] ?>" <?= $turma['serie_id'] == $serie['id'] ? 'selected' : '' ?>>
                                <?= sanitize($serie['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Turno</label>
                    <select name="turno" class="form-control" required>
                        <option value="manha" <?= $turma['turno'] === 'manha' ? 'selected' : '' ?>>Manhã</option>
                        <option value="tarde" <?= $turma['turno'] === 'tarde' ? 'selected' : '' ?>>Tarde</option>
                        <option value="noite" <?= $turma['turno'] === 'noite' ? 'selected' : '' ?>>Noite</option>
                        <option value="integral" <?= $turma['turno'] === 'integral' ? 'selected' : '' ?>>Integral</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Sala</label>
                    <input type="text" name="sala" class="form-control" value="<?= sanitize($turma['sala']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Capacidade</label>
                    <input type="number" name="capacidade" class="form-control" value="<?= $turma['capacidade'] ?>"
                        min="1" max="100">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
                <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>