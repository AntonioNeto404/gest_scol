<?php
/**
 * Cadastro de Disciplina
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Nova Disciplina';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];

$disciplina = ['nome' => '', 'codigo' => '', 'carga_horaria' => 80];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $disciplina = [
        'nome' => trim($_POST['nome'] ?? ''),
        'codigo' => strtoupper(trim($_POST['codigo'] ?? '')),
        'carga_horaria' => (int) ($_POST['carga_horaria'] ?? 80)
    ];

    if (empty($disciplina['nome'])) {
        $errors['nome'] = 'O nome é obrigatório.';
    }

    if ($disciplina['codigo']) {
        $stmt = $pdo->prepare("SELECT id FROM disciplinas WHERE codigo = ?");
        $stmt->execute([$disciplina['codigo']]);
        if ($stmt->fetch()) {
            $errors['codigo'] = 'Este código já está em uso.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO disciplinas (nome, codigo, carga_horaria) VALUES (?, ?, ?)");
        $stmt->execute([$disciplina['nome'], $disciplina['codigo'] ?: null, $disciplina['carga_horaria']]);

        setFlash('success', 'Disciplina cadastrada com sucesso!');
        header('Location: index.php');
        exit;
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <h2>Nova Disciplina</h2>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Nome</label>
                    <input type="text" name="nome" class="form-control <?= isset($errors['nome']) ? 'error' : '' ?>"
                        value="<?= sanitize($disciplina['nome']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Código</label>
                    <input type="text" name="codigo" class="form-control <?= isset($errors['codigo']) ? 'error' : '' ?>"
                        value="<?= sanitize($disciplina['codigo']) ?>" placeholder="Ex: MAT"
                        style="text-transform: uppercase;">
                    <?php if (isset($errors['codigo'])): ?>
                        <span class="form-error"><?= $errors['codigo'] ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Carga Horária (h)</label>
                    <input type="number" name="carga_horaria" class="form-control"
                        value="<?= $disciplina['carga_horaria'] ?>" min="0">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>