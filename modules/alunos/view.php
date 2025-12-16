<?php
/**
 * Visualizar Aluno
 * Sistema de Gestão Escolar
 */

$pageTitle = 'Visualizar Aluno';
require_once __DIR__ . '/../../includes/header.php';

$pdo = db();

// Verificar ID
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    setFlash('error', 'Aluno não encontrado.');
    header('Location: index.php');
    exit;
}

// Buscar aluno
$stmt = $pdo->prepare("SELECT * FROM alunos WHERE id = ? AND ativo = 1");
$stmt->execute([$id]);
$aluno = $stmt->fetch();

if (!$aluno) {
    setFlash('error', 'Aluno não encontrado.');
    header('Location: index.php');
    exit;
}

// Buscar matrículas
$stmt = $pdo->prepare("
    SELECT m.*, t.nome as turma_nome, s.nome as serie_nome
    FROM matriculas m
    JOIN turmas t ON m.turma_id = t.id
    JOIN series s ON t.serie_id = s.id
    WHERE m.aluno_id = ?
    ORDER BY m.ano_letivo DESC, m.data_matricula DESC
");
$stmt->execute([$id]);
$matriculas = $stmt->fetchAll();

// Buscar mensalidades recentes
$stmt = $pdo->prepare("
    SELECT * FROM mensalidades 
    WHERE aluno_id = ? 
    ORDER BY ano_referencia DESC, mes_referencia DESC 
    LIMIT 6
");
$stmt->execute([$id]);
$mensalidades = $stmt->fetchAll();

// Calcular idade
$dataNasc = new DateTime($aluno['data_nascimento']);
$hoje = new DateTime();
$idade = $dataNasc->diff($hoje)->y;
?>

<div class="d-flex justify-between align-center mb-lg">
    <div>
        <h2><?= sanitize($aluno['nome']) ?></h2>
        <p class="text-muted">Matrícula: <?= sanitize($aluno['matricula']) ?></p>
    </div>
    <div class="d-flex gap-md">
        <a href="edit.php?id=<?= $id ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i> Editar
        </a>
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
</div>

<div class="d-flex gap-lg flex-wrap">
    <!-- Dados Pessoais -->
    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user"></i> Dados Pessoais</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted" width="140">Nome</td>
                    <td><strong><?= sanitize($aluno['nome']) ?></strong></td>
                </tr>
                <tr>
                    <td class="text-muted">Matrícula</td>
                    <td><span class="badge badge-primary"><?= sanitize($aluno['matricula']) ?></span></td>
                </tr>
                <tr>
                    <td class="text-muted">CPF</td>
                    <td><?= $aluno['cpf'] ? formatCpf($aluno['cpf']) : '-' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">RG</td>
                    <td><?= sanitize($aluno['rg']) ?: '-' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Data Nasc.</td>
                    <td><?= formatDate($aluno['data_nascimento']) ?> (<?= $idade ?> anos)</td>
                </tr>
                <tr>
                    <td class="text-muted">Sexo</td>
                    <td><?= $aluno['sexo'] === 'M' ? 'Masculino' : 'Feminino' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Naturalidade</td>
                    <td><?= sanitize($aluno['naturalidade']) ?: '-' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Nacionalidade</td>
                    <td><?= sanitize($aluno['nacionalidade']) ?: '-' ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Contato -->
    <div class="card" style="flex: 1; min-width: 300px;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-phone"></i> Contato</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td class="text-muted" width="100">Telefone</td>
                    <td><?= sanitize($aluno['telefone']) ?: '-' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">E-mail</td>
                    <td>
                        <?php if ($aluno['email']): ?>
                            <a href="mailto:<?= sanitize($aluno['email']) ?>"><?= sanitize($aluno['email']) ?></a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="text-muted">Endereço</td>
                    <td><?= nl2br(sanitize($aluno['endereco'])) ?: '-' ?></td>
                </tr>
            </table>

            <?php if ($aluno['observacoes']): ?>
                <h4 class="mt-lg mb-sm">Observações</h4>
                <p class="text-muted"><?= nl2br(sanitize($aluno['observacoes'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Matrículas -->
<div class="card mt-lg">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-signature"></i> Histórico de Matrículas</h3>
        <a href="/gest_scol/modules/matriculas/create.php?aluno_id=<?= $id ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus"></i> Nova Matrícula
        </a>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (count($matriculas) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ano Letivo</th>
                            <th>Série</th>
                            <th>Turma</th>
                            <th>Data Matrícula</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matriculas as $mat): ?>
                            <tr>
                                <td><strong><?= $mat['ano_letivo'] ?></strong></td>
                                <td><?= sanitize($mat['serie_nome']) ?></td>
                                <td><?= sanitize($mat['turma_nome']) ?></td>
                                <td><?= formatDate($mat['data_matricula']) ?></td>
                                <td><?= statusBadge($mat['status'], 'matricula') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="text-muted">Nenhuma matrícula registrada.</p>
                <a href="/gest_scol/modules/matriculas/create.php?aluno_id=<?= $id ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Fazer Matrícula
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Mensalidades -->
<div class="card mt-lg">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-money-bill-wave"></i> Últimas Mensalidades</h3>
        <a href="/gest_scol/modules/financeiro/mensalidades/?aluno_id=<?= $id ?>" class="btn btn-sm btn-outline">Ver
            todas</a>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (count($mensalidades) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Referência</th>
                            <th>Valor</th>
                            <th>Vencimento</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mensalidades as $msg): ?>
                            <tr>
                                <td><?= nomeMes($msg['mes_referencia']) ?>/<?= $msg['ano_referencia'] ?></td>
                                <td><?= formatMoney($msg['valor_final']) ?></td>
                                <td><?= formatDate($msg['vencimento']) ?></td>
                                <td><?= statusBadge($msg['status'], 'mensalidade') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p class="text-muted">Nenhuma mensalidade registrada.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>