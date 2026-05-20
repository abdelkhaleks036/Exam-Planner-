<?php
declare(strict_types=1);
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$module_id = (int)($_GET['id'] ?? 0);

if ($module_id > 0) {
    $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ? AND user_id = ?");
    $stmt->execute([$module_id, $user_id]);
}

header('Location: dashboard.php');
exit;