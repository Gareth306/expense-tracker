<?php
require_once __DIR__ . '/db.php';

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
if ($name === '') {
    header('Location: ' . APP_BASE_URL . 'index.php');
    exit;
}

$stmt = $mysqli->prepare('INSERT INTO projects (name) VALUES (?)');
$stmt->bind_param('s', $name);
$stmt->execute();
$stmt->close();

header('Location: ' . APP_BASE_URL . 'index.php');
exit;

