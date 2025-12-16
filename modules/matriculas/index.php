<?php
/**
 * Lista de Matrículas
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Matrículas';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

$anoAtual = date('Y');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : $anoAtual;
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Buscar matrículas
$sql = "
    SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula,
           t.nome as turma_nome, s.nome as serie_nome
    FROM matriculas m
    JOIN alunos a ON m.aluno_id = a.id
    JOIN turmas t ON m.turma_id = t.id
    JOIN series s ON t.serie_id = s.id
    WHERE m.ano_letivo = ?
";
$params = [$ano];

if ($status) {
    $sql .= " AND m.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY m.data_matricula DESC, a.nome";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$matriculas = $stmt->fetchAll();

// Anos disponíveis
$stmt = $pdo->query("SELECT DISTINCT ano_letivo FROM matriculas ORDER BY ano_letivo DESC");
$anos = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($anoAtual, $anos))
    array_unshift($anos, $anoAtual);
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2>Gestão de Matrículas</h2>
        <p class="text-muted"><?= count($matriculas) ?> matrículas em <?= $ano ?></p>
    </div>
    <div class="d-flex gap-md">
        <select class="form-control" onchange="updateFilters()" id="filtro-ano" style="width: auto;">
            <?php foreach ($anos as $a): ?>
                <option value="<?= $a ?>" <?= $a == $ano ? 'selected' : '' ?>><?= $a ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" onchange="updateFilters()" id="filtro-status" style="width: auto;">
            <option value="">Todos</option>
            <option value="ativa" <?= $status === 'ativa' ? 'selected' : '' ?>>Ativas</option>
            <option value="cancelada" <?= $status === 'cancelada' ? 'selected' : '' ?>>Canceladas</option>
            <option value="transferida" <?= $status === 'transferida' ? 'selected' : '' ?>>Transferidas</option>
        </select>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nova Matrícula
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (count($matriculas) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Matrícula</th>
                            <th>Aluno</th>
                            <th>Série</th>
                            <th>Turma</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th width="80">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriculas as $mat): ?>
                            <tr>
                                <td><strong><?= sanitize($mat['aluno_matricula']) ?></strong></td>
                                <td>
                                    <a href="/gest_scol/modules/alunos/view.php?id=<?= $mat['aluno_id'] ?>">
                                        <?= sanitize($mat['aluno_nome']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($mat['serie_nome']) ?></td>
                                <td>
                                    <a href="/gest_scol/modules/turmas/view.php?id=<?= $mat['turma_id'] ?>">
                                        <?= sanitize($mat['turma_nome']) ?>
                                    </a>
                                </td>
                                <td><?= formatDate($mat['data_matricula']) ?></td>
                                <td><?= statusBadge($mat['status'], 'matricula') ?></td>
                                <td>
                                    <a href="view.php?id=<?= $mat['id'] ?>" class="btn btn-icon btn-sm btn-outline">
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
                <div class="icon"><i class="fas fa-file-signature"></i></div>
                <h3>Nenhuma matrícula encontrada</h3>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nova Matrícula
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function updateFilters() {
        const ano = document.getElementById('filtro-ano').value;
        const status = document.getElementById('filtro-status').value;
        let url = '?ano=' + ano;
        if (status) url += '&status=' + status;
        window.location.href = url;
    }
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>