<?php
require_once __DIR__ . '/db.php';

$expenseId = isset($_POST['expense_id']) ? (int)$_POST['expense_id'] : 0;
$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$returnUrl = isset($_POST['return']) ? trim($_POST['return']) : '';

if ($expenseId <= 0 || $projectId <= 0) {
    header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
    exit;
}
$stmt = $mysqli->prepare('DELETE FROM expenses WHERE id = ? AND project_id = ?');
$stmt->bind_param('ii', $expenseId, $projectId);
$stmt->execute();
$stmt->close();

if ($returnUrl !== '' && str_starts_with($returnUrl, 'project.php')) {
    header('Location: ' . APP_BASE_URL . $returnUrl);
    exit;
}

header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
exit;

