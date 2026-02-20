<?php
require_once __DIR__ . '/db.php';

$expenseId = isset($_POST['expense_id']) ? (int)$_POST['expense_id'] : 0;
$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
$expenseDate = isset($_POST['expense_date']) ? trim($_POST['expense_date']) : '';
$returnUrl = isset($_POST['return']) ? trim($_POST['return']) : '';

if ($expenseId <= 0 || $projectId <= 0 || $description === '' || $amount <= 0 || $expenseDate === '') {
    header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
    exit;
}

$stmt = $mysqli->prepare(
    'UPDATE expenses SET description = ?, amount = ?, expense_date = ? WHERE id = ? AND project_id = ?'
);
$stmt->bind_param('sdsii', $description, $amount, $expenseDate, $expenseId, $projectId);
$stmt->execute();
$stmt->close();

if ($returnUrl !== '' && str_starts_with($returnUrl, 'project.php')) {
    header('Location: ' . APP_BASE_URL . $returnUrl);
    exit;
}

header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
exit;

