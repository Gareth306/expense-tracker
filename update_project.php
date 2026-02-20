<?php
require_once __DIR__ . '/db.php';

$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$name = isset($_POST['name']) ? trim($_POST['name']) : '';

if ($projectId <= 0 || $name === '') {
    header('Location: ' . APP_BASE_URL . 'index.php');
    exit;
}

$stmt = $mysqli->prepare('UPDATE projects SET name = ? WHERE id = ?');
$stmt->bind_param('si', $name, $projectId);
$stmt->execute();
$stmt->close();

header('Location: ' . APP_BASE_URL . 'index.php');
exit;

