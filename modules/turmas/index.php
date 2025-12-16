<?php
/**
 * Lista de Turmas
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Turmas';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

$anoAtual = date('Y');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : $anoAtual;

// Buscar turmas do ano
$stmt = $pdo->prepare("
    SELECT t.*, s.nome as serie_nome, s.nivel,
           (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as total_alunos
    FROM turmas t
    JOIN series s ON t.serie_id = s.id
    WHERE t.ano_letivo = ? AND t.ativo = 1
    ORDER BY s.ordem, t.nome
");
$stmt->execute([$ano]);
$turmas = $stmt->fetchAll();

// Anos disponíveis
$stmt = $pdo->query("SELECT DISTINCT ano_letivo FROM turmas ORDER BY ano_letivo DESC");
$anos = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($anoAtual, $anos)) {
    array_unshift($anos, $anoAtual);
}
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Turmas</h2>
        <p class="text-muted"><?= count($turmas) ?> turmas em <?= $ano ?></p>
    </div>
    <div class="d-flex gap-md">
        <select class="form-control" onchange="window.location.href='?ano='+this.value" style="width: auto;">
            <?php foreach ($anos as $a): ?>
                <option value="<?= $a ?>" <?= $a == $ano ? 'selected' : '' ?>><?= $a ?></option>
            <?php endforeach; ?>
        </select>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nova Turma
        </a>
    </div>
</div>

<?php if (count($turmas) > 0): ?>
    <div class="d-flex gap-lg flex-wrap">
        <?php
        $nivelAtual = '';
        foreach ($turmas as $turma):
            if ($turma['nivel'] !== $nivelAtual):
                $nivelAtual = $turma['nivel'];
                ?>
                <div class="w-full">
                    <h3 class="mb-md mt-lg"><?= nomeNivel($nivelAtual) ?></h3>
                </div>
            <?php endif; ?>

            <div class="card" style="width: 280px;">
                <div class="card-body">
                    <div class="d-flex justify-between align-center mb-md">
                        <h3><?= sanitize($turma['nome']) ?></h3>
                        <span
                            class="badge badge-<?= $turma['turno'] === 'manha' ? 'warning' : ($turma['turno'] === 'tarde' ? 'info' : 'secondary') ?>">
                            <?= nomeTurno($turma['turno']) ?>
                        </span>
                    </div>

                    <p class="text-muted mb-md"><?= sanitize($turma['serie_nome']) ?></p>

                    <div class="d-flex justify-between align-center mb-md">
                        <span class="text-muted">Alunos</span>
                        <strong><?= $turma['total_alunos'] ?> / <?= $turma['capacidade'] ?></strong>
                    </div>

                    <div style="background: var(--gray-200); border-radius: var(--radius-full); height: 8px; overflow: hidden;">
                        <div
                            style="background: var(--primary-500); height: 100%; width: <?= min(100, ($turma['total_alunos'] / $turma['capacidade']) * 100) ?>%;">
                        </div>
                    </div>

                    <?php if ($turma['sala']): ?>
                        <p class="text-muted mt-md"><i class="fas fa-door-open"></i> Sala: <?= sanitize($turma['sala']) ?></p>
                    <?php endif; ?>

                    <div class="d-flex gap-sm mt-lg">
                        <a href="view.php?id=<?= $turma['id'] ?>" class="btn btn-sm btn-outline" style="flex: 1;">
                            <i class="fas fa-eye"></i> Ver
                        </a>
                        <a href="edit.php?id=<?= $turma['id'] ?>" class="btn btn-sm btn-outline">
                            <i class="fas fa-edit"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <div class="icon"><i class="fas fa-users"></i></div>
                <h3>Nenhuma turma cadastrada</h3>
                <p>Não há turmas para o ano <?= $ano ?>.</p>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Criar Turma
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>