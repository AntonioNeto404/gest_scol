<?php
/**
 * Diário de Classe - Chamada
 */
$pageTitle = 'Chamada';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

$turmaId = isset($_GET['turma_id']) ? (int) $_GET['turma_id'] : 0;
$data = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');

// Buscar turma
$stmt = $pdo->prepare("
    SELECT t.*, s.nome as serie_nome
    FROM turmas t
    JOIN series s ON t.serie_id = s.id
    WHERE t.id = ?
");
$stmt->execute([$turmaId]);
$turma = $stmt->fetch();

if (!$turma) {
    setFlash('error', 'Turma não encontrada.');
    header('Location: index.php');
    exit;
}

// Buscar alunos da turma
$stmt = $pdo->prepare("
    SELECT a.id, a.nome, a.matricula
    FROM alunos a
    JOIN matriculas m ON m.aluno_id = a.id
    WHERE m.turma_id = ? AND m.status = 'ativa' AND a.ativo = 1
    ORDER BY a.nome
");
$stmt->execute([$turmaId]);
$alunos = $stmt->fetchAll();

// Buscar disciplinas
$stmt = $pdo->query("SELECT * FROM disciplinas WHERE ativo = 1 ORDER BY nome");
$disciplinas = $stmt->fetchAll();

// Verificar se já existe diário para esta data
$stmt = $pdo->prepare("SELECT * FROM diario_classe WHERE turma_id = ? AND data_aula = ?");
$stmt->execute([$turmaId, $data]);
$diario = $stmt->fetch();

// Buscar presenças se existir diário
$presencas = [];
if ($diario) {
    $stmt = $pdo->prepare("SELECT aluno_id, presente FROM presencas WHERE diario_id = ?");
    $stmt->execute([$diario['id']]);
    while ($row = $stmt->fetch()) {
        $presencas[$row['aluno_id']] = $row['presente'];
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $disciplinaId = (int) ($_POST['disciplina_id'] ?? 0);
    $conteudo = trim($_POST['conteudo'] ?? '');
    $presentes = $_POST['presente'] ?? [];

    try {
        $pdo->beginTransaction();

        // Criar ou atualizar diário
        if ($diario) {
            $stmt = $pdo->prepare("UPDATE diario_classe SET disciplina_id = ?, conteudo = ? WHERE id = ?");
            $stmt->execute([$disciplinaId, $conteudo, $diario['id']]);
            $diarioId = $diario['id'];

            // Limpar presenças antigas
            $stmt = $pdo->prepare("DELETE FROM presencas WHERE diario_id = ?");
            $stmt->execute([$diarioId]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO diario_classe (turma_id, disciplina_id, professor_id, data_aula, conteudo)
                VALUES (?, ?, ?, ?, ?)
            ");
            // Usando o usuário logado como professor (simplificado para MVP)
            $stmt->execute([$turmaId, $disciplinaId, 1, $data, $conteudo]);
            $diarioId = $pdo->lastInsertId();
        }

        // Inserir presenças
        $stmt = $pdo->prepare("INSERT INTO presencas (diario_id, aluno_id, presente) VALUES (?, ?, ?)");
        foreach ($alunos as $aluno) {
            $presente = in_array($aluno['id'], $presentes) ? 1 : 0;
            $stmt->execute([$diarioId, $aluno['id'], $presente]);
        }

        $pdo->commit();
        setFlash('success', 'Chamada registrada com sucesso!');
        header("Location: chamada.php?turma_id=$turmaId&data=$data");
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        setFlash('error', 'Erro ao salvar: ' . $e->getMessage());
    }
}

$totalPresentes = $diario ? count(array_filter($presencas)) : 0;
$totalFaltas = $diario ? count($alunos) - $totalPresentes : 0;
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2><?= sanitize($turma['nome']) ?> - <?= sanitize($turma['serie_nome']) ?></h2>
        <p class="text-muted">Chamada do dia <?= formatDate($data) ?></p>
    </div>
    <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<!-- Navegação de datas -->
<div class="card mb-lg">
    <div class="card-body d-flex justify-between align-center">
        <?php
        $ontem = date('Y-m-d', strtotime($data . ' -1 day'));
        $amanha = date('Y-m-d', strtotime($data . ' +1 day'));
        ?>
        <a href="?turma_id=<?= $turmaId ?>&data=<?= $ontem ?>" class="btn btn-outline">
            <i class="fas fa-chevron-left"></i> Anterior
        </a>

        <form method="GET" class="d-flex gap-md align-center">
            <input type="hidden" name="turma_id" value="<?= $turmaId ?>">
            <input type="date" name="data" class="form-control" value="<?= $data ?>" onchange="this.form.submit()">
        </form>

        <a href="?turma_id=<?= $turmaId ?>&data=<?= $amanha ?>" class="btn btn-outline">
            Próximo <i class="fas fa-chevron-right"></i>
        </a>
    </div>
</div>

<?php if ($diario): ?>
    <div class="stats-grid mb-lg">
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $totalPresentes ?></div>
                <div class="stat-label">Presentes</div>
            </div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?= $totalFaltas ?></div>
                <div class="stat-label">Faltas</div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-list"></i> Registro de Chamada</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">Disciplina</label>
                    <select name="disciplina_id" class="form-control" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($disciplinas as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= ($diario && $diario['disciplina_id'] == $d['id']) ? 'selected' : '' ?>>
                                <?= sanitize($d['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="flex: 2;">
                    <label class="form-label">Conteúdo Ministrado</label>
                    <input type="text" name="conteudo" class="form-control"
                        value="<?= $diario ? sanitize($diario['conteudo']) : '' ?>"
                        placeholder="Descreva o conteúdo da aula">
                </div>
            </div>

            <h4 class="mb-md mt-lg">Lista de Presença</h4>
            <p class="text-muted mb-lg">Marque os alunos presentes:</p>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="select-all" onchange="toggleAll(this)">
                            </th>
                            <th>Matrícula</th>
                            <th>Nome do Aluno</th>
                            <th width="100">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alunos as $aluno):
                            $isPresente = isset($presencas[$aluno['id']]) ? $presencas[$aluno['id']] : 1;
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="presente[]" value="<?= $aluno['id'] ?>"
                                        class="presenca-check" <?= $isPresente ? 'checked' : '' ?>>
                                </td>
                                <td><strong><?= sanitize($aluno['matricula']) ?></strong></td>
                                <td><?= sanitize($aluno['nome']) ?></td>
                                <td class="status-cell">
                                    <span class="badge badge-success presente-badge"
                                        style="<?= $isPresente ? '' : 'display:none' ?>">Presente</span>
                                    <span class="badge badge-danger falta-badge"
                                        style="<?= $isPresente ? 'display:none' : '' ?>">Falta</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Salvar Chamada
                </button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleAll(source) {
        const checkboxes = document.querySelectorAll('.presenca-check');
        checkboxes.forEach(cb => {
            cb.checked = source.checked;
            updateStatus(cb);
        });
    }

    document.querySelectorAll('.presenca-check').forEach(cb => {
        cb.addEventListener('change', function () {
            updateStatus(this);
        });
    });

    function updateStatus(checkbox) {
        const row = checkbox.closest('tr');
        const presenteBadge = row.querySelector('.presente-badge');
        const faltaBadge = row.querySelector('.falta-badge');

        if (checkbox.checked) {
            presenteBadge.style.display = '';
            faltaBadge.style.display = 'none';
        } else {
            presenteBadge.style.display = 'none';
            faltaBadge.style.display = '';
        }
    }
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>