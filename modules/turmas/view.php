<?php
/**
 * Visualizar Turma
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Visualizar Turma';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    setFlash('error', 'Turma não encontrada.');
    header('Location: index.php');
    exit;
}

// Buscar turma
$stmt = $pdo->prepare("
    SELECT t.*, s.nome as serie_nome, s.nivel
    FROM turmas t
    JOIN series s ON t.serie_id = s.id
    WHERE t.id = ? AND t.ativo = 1
");
$stmt->execute([$id]);
$turma = $stmt->fetch();

if (!$turma) {
    setFlash('error', 'Turma não encontrada.');
    header('Location: index.php');
    exit;
}

// Buscar alunos matriculados
$stmt = $pdo->prepare("
    SELECT a.*, m.data_matricula, m.status
    FROM alunos a
    JOIN matriculas m ON m.aluno_id = a.id
    WHERE m.turma_id = ? AND m.status = 'ativa' AND a.ativo = 1
    ORDER BY a.nome
");
$stmt->execute([$id]);
$alunos = $stmt->fetchAll();

// Buscar disciplinas e professores
$stmt = $pdo->prepare("
    SELECT td.*, d.nome as disciplina_nome, p.nome as professor_nome
    FROM turma_disciplinas td
    JOIN disciplinas d ON td.disciplina_id = d.id
    LEFT JOIN professores p ON td.professor_id = p.id
    WHERE td.turma_id = ?
    ORDER BY d.nome
");
$stmt->execute([$id]);
$disciplinas = $stmt->fetchAll();
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2><?= sanitize($turma['nome']) ?></h2>
        <p class="text-muted"><?= sanitize($turma['serie_nome']) ?> - <?= $turma['ano_letivo'] ?></p>
    </div>
    <div class="d-flex gap-md">
        <a href="edit.php?id=<?= $id ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i> Editar
        </a>
        <a href="index.php?ano=<?= $turma['ano_letivo'] ?>" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
</div>

<!-- Info Cards -->
<div class="stats-grid mb-xl">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= count($alunos) ?></div>
            <div class="stat-label">Alunos Matriculados</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-book"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= count($disciplinas) ?></div>
            <div class="stat-label">Disciplinas</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-door-open"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= $turma['sala'] ?: '-' ?></div>
            <div class="stat-label">Sala</div>
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-content">
            <div class="stat-value"><?= nomeTurno($turma['turno']) ?></div>
            <div class="stat-label">Turno</div>
        </div>
    </div>
</div>

<div class="d-flex gap-lg flex-wrap">
    <!-- Lista de Alunos -->
    <div class="card" style="flex: 2; min-width: 400px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-graduate"></i> Alunos da Turma</h3>
            <a href="/gest_scol/modules/matriculas/create.php?turma_id=<?= $id ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Adicionar
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (count($alunos) > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th width="40">#</th>
                                <th>Matrícula</th>
                                <th>Nome</th>
                                <th>Data Matrícula</th>
                                <th width="80">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alunos as $i => $aluno): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong><?= sanitize($aluno['matricula']) ?></strong></td>
                                    <td>
                                        <a href="/gest_scol/modules/alunos/view.php?id=<?= $aluno['id'] ?>">
                                            <?= sanitize($aluno['nome']) ?>
                                        </a>
                                    </td>
                                    <td><?= formatDate($aluno['data_matricula']) ?></td>
                                    <td>
                                        <a href="/gest_scol/modules/alunos/view.php?id=<?= $aluno['id'] ?>"
                                            class="btn btn-icon btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p class="text-muted">Nenhum aluno matriculado nesta turma.</p>
                    <a href="/gest_scol/modules/matriculas/create.php?turma_id=<?= $id ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Matricular Aluno
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Disciplinas -->
    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-book"></i> Disciplinas</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (count($disciplinas) > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Disciplina</th>
                                <th>Professor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($disciplinas as $disc): ?>
                                <tr>
                                    <td><?= sanitize($disc['disciplina_nome']) ?></td>
                                    <td><?= $disc['professor_nome'] ? sanitize($disc['professor_nome']) : '<span class="text-muted">-</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p class="text-muted">Nenhuma disciplina vinculada.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>