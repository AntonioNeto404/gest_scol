<?php
/**
 * Lista de Disciplinas
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Disciplinas';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

$stmt = $pdo->query("SELECT * FROM disciplinas WHERE ativo = 1 ORDER BY nome");
$disciplinas = $stmt->fetchAll();
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Disciplinas</h2>
        <p class="text-muted"><?= count($disciplinas) ?> disciplinas cadastradas</p>
    </div>
    <a href="create.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Nova Disciplina
    </a>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (count($disciplinas) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Carga Horária</th>
                            <th width="120">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($disciplinas as $disc): ?>
                            <tr>
                                <td><strong><?= sanitize($disc['codigo']) ?></strong></td>
                                <td><?= sanitize($disc['nome']) ?></td>
                                <td><?= $disc['carga_horaria'] ?>h</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="edit.php?id=<?= $disc['id'] ?>" class="btn btn-icon btn-sm btn-outline"
                                            title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $disc['id'] ?>" class="btn btn-icon btn-sm btn-outline"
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
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fas fa-book"></i></div>
                <h3>Nenhuma disciplina cadastrada</h3>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Cadastrar Disciplina
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>