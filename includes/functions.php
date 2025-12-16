<?php
/**
 * Funções Utilitárias
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Sanitiza entrada de dados
 */
function sanitize($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Formata data para exibição (dd/mm/yyyy)
 */
function formatDate($date)
{
    if (empty($date))
        return '-';
    return date('d/m/Y', strtotime($date));
}

/**
 * Formata data para banco (yyyy-mm-dd)
 */
function formatDateDb($date)
{
    $parts = explode('/', $date);
    if (count($parts) === 3) {
        return $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    }
    return $date;
}

/**
 * Formata valor monetário
 */
function formatMoney($value)
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

/**
 * Formata CPF
 */
function formatCpf($cpf)
{
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

/**
 * Valida CPF
 */
function validaCpf($cpf)
{
    $cpf = preg_replace('/[^0-9]/', '', $cpf);

    if (strlen($cpf) != 11)
        return false;
    if (preg_match('/(\d)\1{10}/', $cpf))
        return false;

    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d)
            return false;
    }

    return true;
}

/**
 * Gera número de matrícula único
 */
function gerarMatricula($ano = null)
{
    $ano = $ano ?? date('Y');
    $pdo = db();

    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(matricula, 5) AS UNSIGNED)) as ultimo FROM alunos WHERE matricula LIKE '{$ano}%'");
    $result = $stmt->fetch();

    $proximo = ($result['ultimo'] ?? 0) + 1;
    return $ano . str_pad($proximo, 4, '0', STR_PAD_LEFT);
}

/**
 * Retorna nome do mês
 */
function nomeMes($mes)
{
    $meses = [
        1 => 'Janeiro',
        2 => 'Fevereiro',
        3 => 'Março',
        4 => 'Abril',
        5 => 'Maio',
        6 => 'Junho',
        7 => 'Julho',
        8 => 'Agosto',
        9 => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro'
    ];
    return $meses[$mes] ?? '';
}

/**
 * Retorna nome do turno
 */
function nomeTurno($turno)
{
    $turnos = [
        'manha' => 'Manhã',
        'tarde' => 'Tarde',
        'noite' => 'Noite',
        'integral' => 'Integral'
    ];
    return $turnos[$turno] ?? $turno;
}

/**
 * Retorna nome do nível
 */
function nomeNivel($nivel)
{
    $niveis = [
        'infantil' => 'Educação Infantil',
        'fundamental1' => 'Ensino Fundamental I',
        'fundamental2' => 'Ensino Fundamental II',
        'medio' => 'Ensino Médio'
    ];
    return $niveis[$nivel] ?? $nivel;
}

/**
 * Retorna badge de status
 */
function statusBadge($status, $tipo = 'matricula')
{
    $badges = [
        'matricula' => [
            'ativa' => '<span class="badge badge-success">Ativa</span>',
            'cancelada' => '<span class="badge badge-danger">Cancelada</span>',
            'transferida' => '<span class="badge badge-warning">Transferida</span>',
            'concluida' => '<span class="badge badge-info">Concluída</span>'
        ],
        'mensalidade' => [
            'pendente' => '<span class="badge badge-warning">Pendente</span>',
            'pago' => '<span class="badge badge-success">Pago</span>',
            'atrasado' => '<span class="badge badge-danger">Atrasado</span>',
            'cancelado' => '<span class="badge badge-secondary">Cancelado</span>'
        ]
    ];

    return $badges[$tipo][$status] ?? '<span class="badge">' . ucfirst($status) . '</span>';
}

/**
 * Paginação
 */
function paginate($total, $perPage, $currentPage, $baseUrl)
{
    $totalPages = ceil($total / $perPage);

    if ($totalPages <= 1)
        return '';

    $html = '<nav class="pagination-nav"><ul class="pagination">';

    // Anterior
    if ($currentPage > 1) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo;</a></li>';
    }

    // Páginas
    for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++) {
        $active = $i === $currentPage ? 'active' : '';
        $html .= '<li class="' . $active . '"><a href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }

    // Próximo
    if ($currentPage < $totalPages) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">&raquo;</a></li>';
    }

    $html .= '</ul></nav>';

    return $html;
}

/**
 * Flash messages
 */
function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Renderiza flash message
 */
function renderFlash()
{
    $flash = getFlash();
    if ($flash) {
        $class = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'error' ? 'alert-danger' : 'alert-info');
        echo '<div class="alert ' . $class . '">' . sanitize($flash['message']) . '</div>';
    }
}

/**
 * Obtém configuração do sistema
 */
function getConfig($chave, $default = null)
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT valor FROM configuracoes WHERE chave = ?");
    $stmt->execute([$chave]);
    $result = $stmt->fetch();
    return $result ? $result['valor'] : $default;
}

/**
 * Define configuração do sistema
 */
function setConfig($chave, $valor)
{
    $pdo = db();
    $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = ?");
    $stmt->execute([$chave, $valor, $valor]);
}
