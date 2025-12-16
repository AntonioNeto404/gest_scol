<?php
/**
 * Lista de Alunos
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Alunos';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

// Paginação
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Busca
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$params = [];

if ($search) {
    $searchCondition = "AND (nome LIKE ? OR matricula LIKE ? OR cpf LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

// Contagem total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM alunos WHERE ativo = 1 $searchCondition");
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Buscar alunos
$stmt = $pdo->prepare("
    SELECT a.*, 
           (SELECT t.nome FROM turmas t 
            JOIN matriculas m ON m.turma_id = t.id 
            WHERE m.aluno_id = a.id AND m.status = 'ativa' 
            ORDER BY m.ano_letivo DESC LIMIT 1) as turma_atual
    FROM alunos a 
    WHERE a.ativo = 1 $searchCondition 
    ORDER BY a.nome ASC 
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$alunos = $stmt->fetchAll();
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Alunos</h2>
        <p class="text-muted"><?= number_format($total, 0, ',', '.') ?> alunos cadastrados</p>
    </div>
    <a href="create.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Novo Aluno
    </a>
</div>

<div class="card">
    <div class="card-header">
        <form method="GET" class="d-flex gap-md" style="flex: 1; max-width: 400px;">
            <input type="text" name="search" class="form-control" placeholder="Buscar por nome, matrícula ou CPF..."
                value="<?= sanitize($search) ?>">
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-search"></i>
            </button>
            <?php if ($search): ?>
                <a href="index.php" class="btn btn-outline">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-body" style="padding: 0;">
        <?php if (count($alunos) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Matrícula</th>
                            <th>Nome</th>
                            <th>Data Nasc.</th>
                            <th>Turma Atual</th>
                            <th>Telefone</th>
                            <th width="120">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alunos as $aluno): ?>
                            <tr>
                                <td><strong><?= sanitize($aluno['matricula']) ?></strong></td>
                                <td>
                                    <a href="view.php?id=<?= $aluno['id'] ?>">
                                        <?= sanitize($aluno['nome']) ?>
                                    </a>
                                </td>
                                <td><?= formatDate($aluno['data_nascimento']) ?></td>
                                <td>
                                    <?php if ($aluno['turma_atual']): ?>
                                        <span class="badge badge-primary"><?= sanitize($aluno['turma_atual']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($aluno['telefone'] ?? '-') ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="view.php?id=<?= $aluno['id'] ?>" class="btn btn-icon btn-sm btn-outline"
                                            title="Visualizar">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?= $aluno['id'] ?>" class="btn btn-icon btn-sm btn-outline"
                                            title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $aluno['id'] ?>" class="btn btn-icon btn-sm btn-outline"
                                            title="Excluir" onclick="return confirmDelete()">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php
            $baseUrl = 'index.php' . ($search ? "?search=" . urlencode($search) . "&" : "?");
            echo paginate($total, $perPage, $page, rtrim($baseUrl, '?&'));
            ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-user-graduate"></i></div>
                <h3>Nenhum aluno encontrado</h3>
                <?php if ($search): ?>
                    <p>Não encontramos alunos com o termo "<?= sanitize($search) ?>".</p>
                    <a href="index.php" class="btn btn-secondary">Limpar busca</a>
                <?php else: ?>
                    <p>Comece cadastrando seu primeiro aluno.</p>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Cadastrar Aluno
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>