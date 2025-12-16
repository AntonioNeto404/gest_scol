<?php
/**
 * Cadastro de Aluno
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Novo Aluno';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$errors = [];
$aluno = [
    'nome' => '',
    'cpf' => '',
    'rg' => '',
    'data_nascimento' => '',
    'sexo' => '',
    'naturalidade' => '',
    'nacionalidade' => 'Brasileira',
    'telefone' => '',
    'email' => '',
    'endereco' => '',
    'observacoes' => ''
];

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aluno = [
        'nome' => trim($_POST['nome'] ?? ''),
        'cpf' => preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? ''),
        'rg' => trim($_POST['rg'] ?? ''),
        'data_nascimento' => $_POST['data_nascimento'] ?? '',
        'sexo' => $_POST['sexo'] ?? '',
        'naturalidade' => trim($_POST['naturalidade'] ?? ''),
        'nacionalidade' => trim($_POST['nacionalidade'] ?? 'Brasileira'),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'endereco' => trim($_POST['endereco'] ?? ''),
        'observacoes' => trim($_POST['observacoes'] ?? '')
    ];

    // Validações
    if (empty($aluno['nome'])) {
        $errors['nome'] = 'O nome é obrigatório.';
    }

    if (empty($aluno['data_nascimento'])) {
        $errors['data_nascimento'] = 'A data de nascimento é obrigatória.';
    }

    if (empty($aluno['sexo'])) {
        $errors['sexo'] = 'Selecione o sexo.';
    }

    if ($aluno['cpf']) {
        if (!validaCpf($aluno['cpf'])) {
            $errors['cpf'] = 'CPF inválido.';
        } else {
            // Verificar se já existe
            $stmt = $pdo->prepare("SELECT id FROM alunos WHERE cpf = ?");
            $stmt->execute([$aluno['cpf']]);
            if ($stmt->fetch()) {
                $errors['cpf'] = 'Este CPF já está cadastrado.';
            }
        }
    }

    if ($aluno['email'] && !filter_var($aluno['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'E-mail inválido.';
    }

    // Se não houver erros, salvar
    if (empty($errors)) {
        try {
            $matricula = gerarMatricula();

            $stmt = $pdo->prepare("
                INSERT INTO alunos (matricula, nome, cpf, rg, data_nascimento, sexo, naturalidade, 
                                   nacionalidade, telefone, email, endereco, observacoes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $matricula,
                $aluno['nome'],
                $aluno['cpf'] ?: null,
                $aluno['rg'] ?: null,
                $aluno['data_nascimento'],
                $aluno['sexo'],
                $aluno['naturalidade'] ?: null,
                $aluno['nacionalidade'],
                $aluno['telefone'] ?: null,
                $aluno['email'] ?: null,
                $aluno['endereco'] ?: null,
                $aluno['observacoes'] ?: null
            ]);

            $alunoId = $pdo->lastInsertId();

            setFlash('success', "Aluno cadastrado com sucesso! Matrícula: $matricula");
            header("Location: view.php?id=$alunoId");
            exit;

        } catch (PDOException $e) {
            $errors['geral'] = 'Erro ao salvar: ' . $e->getMessage();
        }
    }
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Novo Aluno</h2>
        <p class="text-muted">Preencha os dados do aluno</p>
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
        <form method="POST" id="form-aluno">
            <h4 class="mb-lg">Dados Pessoais</h4>

            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label required">Nome Completo</label>
                    <input type="text" name="nome" class="form-control <?= isset($errors['nome']) ? 'error' : '' ?>"
                        value="<?= sanitize($aluno['nome']) ?>" required>
                    <?php if (isset($errors['nome'])): ?>
                        <span class="form-error"><?= $errors['nome'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">CPF</label>
                    <input type="text" name="cpf" class="form-control <?= isset($errors['cpf']) ? 'error' : '' ?>"
                        value="<?= sanitize($aluno['cpf']) ?>" placeholder="000.000.000-00" oninput="formatCPF(this)">
                    <?php if (isset($errors['cpf'])): ?>
                        <span class="form-error"><?= $errors['cpf'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">RG</label>
                    <input type="text" name="rg" class="form-control" value="<?= sanitize($aluno['rg']) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Data de Nascimento</label>
                    <input type="date" name="data_nascimento"
                        class="form-control <?= isset($errors['data_nascimento']) ? 'error' : '' ?>"
                        value="<?= sanitize($aluno['data_nascimento']) ?>" required>
                    <?php if (isset($errors['data_nascimento'])): ?>
                        <span class="form-error"><?= $errors['data_nascimento'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label required">Sexo</label>
                    <select name="sexo" class="form-control <?= isset($errors['sexo']) ? 'error' : '' ?>" required>
                        <option value="">Selecione...</option>
                        <option value="M" <?= $aluno['sexo'] === 'M' ? 'selected' : '' ?>>Masculino</option>
                        <option value="F" <?= $aluno['sexo'] === 'F' ? 'selected' : '' ?>>Feminino</option>
                    </select>
                    <?php if (isset($errors['sexo'])): ?>
                        <span class="form-error"><?= $errors['sexo'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Naturalidade</label>
                    <input type="text" name="naturalidade" class="form-control"
                        value="<?= sanitize($aluno['naturalidade']) ?>" placeholder="Cidade/UF">
                </div>

                <div class="form-group">
                    <label class="form-label">Nacionalidade</label>
                    <input type="text" name="nacionalidade" class="form-control"
                        value="<?= sanitize($aluno['nacionalidade']) ?>">
                </div>
            </div>

            <h4 class="mb-lg mt-xl">Contato</h4>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-control" value="<?= sanitize($aluno['telefone']) ?>"
                        placeholder="(00) 00000-0000" oninput="formatPhone(this)">
                </div>

                <div class="form-group">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'error' : '' ?>"
                        value="<?= sanitize($aluno['email']) ?>">
                    <?php if (isset($errors['email'])): ?>
                        <span class="form-error"><?= $errors['email'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Endereço</label>
                <textarea name="endereco" class="form-control" rows="2"><?= sanitize($aluno['endereco']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="observacoes" class="form-control"
                    rows="3"><?= sanitize($aluno['observacoes']) ?></textarea>
                <span class="form-hint">Informações adicionais, alergias, necessidades especiais, etc.</span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Aluno
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>