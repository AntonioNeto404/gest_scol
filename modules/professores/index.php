<?php
/**
 * Lista de Professores
 */
$pageTitle = 'Professores';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$stmt = $pdo->query("SELECT * FROM professores WHERE ativo = 1 ORDER BY nome");
$professores = $stmt->fetchAll();
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Professores</h2>
        <p class="text-muted"><?= count($professores) ?> professores cadastrados</p>
    </div>
    <a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Professor</a>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (count($professores) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Telefone</th>
                            <th>E-mail</th>
                            <th width="120">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($professores as $p): ?>
                            <tr>
                                <td><strong><?= sanitize($p['nome']) ?></strong></td>
                                <td><?= $p['cpf'] ? formatCpf($p['cpf']) : '-' ?></td>
                                <td><?= sanitize($p['telefone']) ?: '-' ?></td>
                                <td><?= sanitize($p['email']) ?: '-' ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-icon btn-sm btn-outline">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $p['id'] ?>" class="btn btn-icon btn-sm btn-outline"
                                            onclick="return confirmDelete()">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <h3>Nenhum professor cadastrado</h3>
                <a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Cadastrar</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>