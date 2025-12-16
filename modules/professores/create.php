<?php
/**
 * Cadastro de Professor
 */
$pageTitle = 'Novo Professor';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];
$prof = ['nome' => '', 'cpf' => '', 'telefone' => '', 'email' => '', 'formacao' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prof = [
        'nome' => trim($_POST['nome'] ?? ''),
        'cpf' => preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'formacao' => trim($_POST['formacao'] ?? '')
    ];

    if (empty($prof['nome']))
        $errors['nome'] = 'Nome obrigatório.';
    if (empty($prof['cpf']))
        $errors['cpf'] = 'CPF obrigatório.';
    elseif (!validaCpf($prof['cpf']))
        $errors['cpf'] = 'CPF inválido.';

    if ($prof['cpf'] && empty($errors['cpf'])) {
        $stmt = $pdo->prepare("SELECT id FROM professores WHERE cpf = ?");
        $stmt->execute([$prof['cpf']]);
        if ($stmt->fetch())
            $errors['cpf'] = 'CPF já cadastrado.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO professores (nome, cpf, telefone, email, formacao) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$prof['nome'], $prof['cpf'], $prof['telefone'] ?: null, $prof['email'] ?: null, $prof['formacao'] ?: null]);
        setFlash('success', 'Professor cadastrado!');
        header('Location: index.php');
        exit;
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <h2>Novo Professor</h2>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" name="nome" class="form-control <?= isset($errors['nome']) ? 'error' : '' ?>"
                        value="<?= sanitize($prof['nome']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label required">CPF</label>
                    <input type="text" name="cpf" class="form-control <?= isset($errors['cpf']) ? 'error' : '' ?>"
                        value="<?= sanitize($prof['cpf']) ?>" oninput="formatCPF(this)" required>
                    <?php if (isset($errors['cpf'])): ?><span
                            class="form-error"><?= $errors['cpf'] ?></span><?php endif; ?>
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