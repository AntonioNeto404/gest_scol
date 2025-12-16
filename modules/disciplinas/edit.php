<?php
/**
 * Editar Disciplina
 */
$pageTitle = 'Editar Disciplina';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM disciplinas WHERE id = ? AND ativo = 1");
$stmt->execute([$id]);
$disciplina = $stmt->fetch();

if (!$disciplina) {
    setFlash('error', 'Disciplina não encontrada.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
    $carga = (int) ($_POST['carga_horaria'] ?? 80);

    if ($nome) {
        $stmt = $pdo->prepare("UPDATE disciplinas SET nome = ?, codigo = ?, carga_horaria = ? WHERE id = ?");
        $stmt->execute([$nome, $codigo ?: null, $carga, $id]);
        setFlash('success', 'Disciplina atualizada!');
        header('Location: index.php');
        exit;
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <h2>Editar Disciplina</h2>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Nome</label>
                    <input type="text" name="nome" class="form-control" value="<?= sanitize($disciplina['nome']) ?>"
                        required>
                </div>
                <div class="form-group">
                    <label class="form-label">Código</label>
                    <input type="text" name="codigo" class="form-control"
                        value="<?= sanitize($disciplina['codigo']) ?>">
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