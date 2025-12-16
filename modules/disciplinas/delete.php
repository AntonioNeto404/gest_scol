<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireLogin();

$pdo = db();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id) {
    $stmt = $pdo->prepare("UPDATE disciplinas SET ativo = 0 WHERE id = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Disciplina excluída.');
}

header('Location: index.php');
exit;
