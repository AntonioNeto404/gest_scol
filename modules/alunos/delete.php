<?php
/**
 * Excluir Aluno (Soft Delete)
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();

$pdo = db();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id) {
    // Verificar se existe
    $stmt = $pdo->prepare("SELECT id FROM alunos WHERE id = ? AND ativo = 1");
    $stmt->execute([$id]);

    if ($stmt->fetch()) {
        // Soft delete
        $stmt = $pdo->prepare("UPDATE alunos SET ativo = 0 WHERE id = ?");
        $stmt->execute([$id]);

        setFlash('success', 'Aluno excluído com sucesso.');
    } else {
        setFlash('error', 'Aluno não encontrado.');
    }
} else {
    setFlash('error', 'ID inválido.');
}

header('Location: index.php');
exit;
