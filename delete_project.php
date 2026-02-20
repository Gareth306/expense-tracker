<?php
require_once __DIR__ . '/db.php';

$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;

if ($projectId <= 0) {
    header('Location: ' . APP_BASE_URL . 'index.php');
    exit;
}

$stmt = $mysqli->prepare('DELETE FROM projects WHERE id = ?');
$stmt->bind_param('i', $projectId);
$stmt->execute();
$stmt->close();

header('Location: ' . APP_BASE_URL . 'index.php');
exit;

