<?php
/**
 * Logout
 * Sistema de Gestão Escolar
 */

require_once __DIR__ . '/includes/auth.php';

logout();

header('Location: /gest_scol/index.php');
exit;
