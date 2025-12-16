<?php
/**
 * Visualizar Matrícula
 */
$pageTitle = 'Detalhes da Matrícula';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula, a.id as aluno_id,
           t.nome as turma_nome, t.id as turma_id, s.nome as serie_nome, t.turno
    FROM matriculas m
    JOIN alunos a ON m.aluno_id = a.id
    JOIN turmas t ON m.turma_id = t.id
    JOIN series s ON t.serie_id = s.id
    WHERE m.id = ?
");
$stmt->execute([$id]);
$matricula = $stmt->fetch();

if (!$matricula) {
    setFlash('error', 'Matrícula não encontrada.');
    header('Location: index.php');
    exit;
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Detalhes da Matrícula</h2>
        <p class="text-muted">Ano Letivo: <?= $matricula['ano_letivo'] ?></p>
    </div>
    <a href="index.php?ano=<?= $matricula['ano_letivo'] ?>" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Voltar
    </a>
</div>

<div class="d-flex gap-lg flex-wrap">
    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-graduate"></i> Dados do Aluno</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted">Matrícula</td>
                    <td><strong><?= sanitize($matricula['aluno_matricula']) ?></strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Nome</td>
                    <td>
                        <a href="/gest_scol/modules/alunos/view.php?id=<?= $matricula['aluno_id'] ?>">
                            <?= sanitize($matricula['aluno_nome']) ?>
                        </a>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-users"></i> Dados da Turma</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted">Série</td>
                    <td><?= sanitize($matricula['serie_nome']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Turma</td>
                    <td>
                        <a href="/gest_scol/modules/turmas/view.php?id=<?= $matricula['turma_id'] ?>">
                            <?= sanitize($matricula['turma_nome']) ?>
                        </a>
                    </td>
                </tr>
                <tr>
                    <td class="text-muted">Turno</td>
                    <td><?= nomeTurno($matricula['turno']) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Status</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted">Data Matrícula</td>
                    <td><?= formatDate($matricula['data_matricula']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Status</td>
                    <td><?= statusBadge($matricula['status'], 'matricula') ?></td>
                </tr>
            </table>

            <?php if ($matricula['observacoes']): ?>
                <h4 class="mt-lg mb-sm">Observações</h4>
                <p class="text-muted"><?= nl2br(sanitize($matricula['observacoes'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>