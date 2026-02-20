<?php
require_once __DIR__ . '/db.php';

$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
$expenseDate = isset($_POST['expense_date']) ? trim($_POST['expense_date']) : '';

if ($projectId <= 0 || $description === '' || $amount <= 0 || $expenseDate === '') {
    header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
    exit;
}

$stmt = $mysqli->prepare(
    'INSERT INTO expenses (project_id, description, amount, expense_date) VALUES (?, ?, ?, ?)'
);
$stmt->bind_param('isds', $projectId, $description, $amount, $expenseDate);
$stmt->execute();
$stmt->close();

header('Location: ' . APP_BASE_URL . 'project.php?id=' . $projectId);
exit;

