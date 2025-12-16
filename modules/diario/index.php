<?php
/**
 * Diário de Classe - Selecionar Turma
 */
$pageTitle = 'Diário de Classe';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

// Buscar turmas do ano atual
$stmt = $pdo->prepare("
    SELECT t.*, s.nome as serie_nome,
           (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as total_alunos
    FROM turmas t
    JOIN series s ON t.serie_id = s.id
    WHERE t.ano_letivo = ? AND t.ativo = 1
    ORDER BY s.ordem, t.nome
");
$stmt->execute([date('Y')]);
$turmas = $stmt->fetchAll();
?>

<div class="mb-lg">
    <h2>Diário de Classe</h2>
    <p class="text-muted">Selecione uma turma para fazer a chamada</p>
</div>

<?php if (count($turmas) > 0): ?>
    <div class="d-flex gap-lg flex-wrap">
        <?php foreach ($turmas as $turma): ?>
            <a href="chamada.php?turma_id=<?= $turma['id'] ?>" class="card" style="width: 280px; text-decoration: none;">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; margin-bottom: 1rem; color: var(--primary-500);">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3><?= sanitize($turma['nome']) ?></h3>
                    <p class="text-muted mb-md"><?= sanitize($turma['serie_nome']) ?></p>
                    <div class="d-flex justify-between">
                        <span class="badge badge-<?= $turma['turno'] === 'manha' ? 'warning' : 'info' ?>">
                            <?= nomeTurno($turma['turno']) ?>
                        </span>
                        <span class="text-muted"><?= $turma['total_alunos'] ?> alunos</span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <div class="icon"><i class="fas fa-users"></i></div>
                <h3>Nenhuma turma encontrada</h3>
                <p class="text-muted">Não há turmas cadastradas para o ano atual.</p>
                <a href="/gest_scol/modules/turmas/create.php" class="btn btn-primary">Criar Turma</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>