<?php
/**
 * Cadastro de Turma
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Nova Turma';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];

// Buscar séries
$stmt = $pdo->query("SELECT * FROM series ORDER BY ordem");
$series = $stmt->fetchAll();

$turma = [
    'nome' => '',
    'serie_id' => '',
    'ano_letivo' => date('Y'),
    'turno' => '',
    'sala' => '',
    'capacidade' => 30
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $turma = [
        'nome' => trim($_POST['nome'] ?? ''),
        'serie_id' => (int) ($_POST['serie_id'] ?? 0),
        'ano_letivo' => (int) ($_POST['ano_letivo'] ?? date('Y')),
        'turno' => $_POST['turno'] ?? '',
        'sala' => trim($_POST['sala'] ?? ''),
        'capacidade' => (int) ($_POST['capacidade'] ?? 30)
    ];

    if (empty($turma['nome'])) {
        $errors['nome'] = 'O nome é obrigatório.';
    }

    if (empty($turma['serie_id'])) {
        $errors['serie_id'] = 'Selecione uma série.';
    }

    if (empty($turma['turno'])) {
        $errors['turno'] = 'Selecione um turno.';
    }

    // Verificar duplicidade
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM turmas WHERE nome = ? AND ano_letivo = ? AND ativo = 1");
        $stmt->execute([$turma['nome'], $turma['ano_letivo']]);
        if ($stmt->fetch()) {
            $errors['nome'] = 'Já existe uma turma com este nome para este ano.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO turmas (nome, serie_id, ano_letivo, turno, sala, capacidade)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $turma['nome'],
                $turma['serie_id'],
                $turma['ano_letivo'],
                $turma['turno'],
                $turma['sala'] ?: null,
                $turma['capacidade']
            ]);

            setFlash('success', 'Turma criada com sucesso!');
            header('Location: index.php?ano=' . $turma['ano_letivo']);
            exit;
        } catch (PDOException $e) {
            $errors['geral'] = 'Erro ao salvar: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Nova Turma</h2>
        <p class="text-muted">Configure os dados da turma</p>
    </div>
    <a href="index.php" class="btn btn-outline">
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
                        value="<?= sanitize($turma['nome']) ?>" placeholder="Ex: 5º Ano A" required>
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
                    <?php if (isset($errors['serie_id'])): ?>
                        <span class="form-error"><?= $errors['serie_id'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label required">Ano Letivo</label>
                    <select name="ano_letivo" class="form-control" required>
                        <?php for ($y = date('Y') + 1; $y >= date('Y') - 2; $y--): ?>
                            <option value="<?= $y ?>" <?= $turma['ano_letivo'] == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Turno</label>
                    <select name="turno" class="form-control <?= isset($errors['turno']) ? 'error' : '' ?>" required>
                        <option value="">Selecione...</option>
                        <option value="manha" <?= $turma['turno'] === 'manha' ? 'selected' : '' ?>>Manhã</option>
                        <option value="tarde" <?= $turma['turno'] === 'tarde' ? 'selected' : '' ?>>Tarde</option>
                        <option value="noite" <?= $turma['turno'] === 'noite' ? 'selected' : '' ?>>Noite</option>
                        <option value="integral" <?= $turma['turno'] === 'integral' ? 'selected' : '' ?>>Integral</option>
                    </select>
                    <?php if (isset($errors['turno'])): ?>
                        <span class="form-error"><?= $errors['turno'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Sala</label>
                    <input type="text" name="sala" class="form-control" value="<?= sanitize($turma['sala']) ?>"
                        placeholder="Ex: Sala 101">
                </div>

                <div class="form-group">
                    <label class="form-label">Capacidade</label>
                    <input type="number" name="capacidade" class="form-control" value="<?= $turma['capacidade'] ?>"
                        min="1" max="100">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Criar Turma
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>