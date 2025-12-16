<?php
/**
 * Editar Professor
 */
$pageTitle = 'Editar Professor';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM professores WHERE id = ? AND ativo = 1");
$stmt->execute([$id]);
$prof = $stmt->fetch();

if (!$prof) {
    setFlash('error', 'Professor não encontrado.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $formacao = trim($_POST['formacao'] ?? '');

    if ($nome) {
        $stmt = $pdo->prepare("UPDATE professores SET nome = ?, telefone = ?, email = ?, formacao = ? WHERE id = ?");
        $stmt->execute([$nome, $telefone ?: null, $email ?: null, $formacao ?: null, $id]);
        setFlash('success', 'Professor atualizado!');
        header('Location: index.php');
        exit;
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <h2>Editar Professor</h2>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" value="<?= sanitize($prof['nome']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">CPF</label>
                    <input type="text" class="form-control" value="<?= formatCpf($prof['cpf']) ?>" disabled>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-control" value="<?= sanitize($prof['telefone']) ?>"
                        oninput="formatPhone(this)">
                </div>
                <div class="form-group">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" value="<?= sanitize($prof['email']) ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Formação</label>
                <textarea name="formacao" class="form-control" rows="2"><?= sanitize($prof['formacao']) ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>