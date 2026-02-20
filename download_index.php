<?php
$indexFile = __DIR__ . '/index.php';

if (!is_file($indexFile) || !is_readable($indexFile)) {
    http_response_code(404);
    die('index.php not found.');
}

$fileSize = filesize($indexFile);
if ($fileSize === false) {
    http_response_code(500);
    die('Unable to read index.php.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="index.php"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($indexFile);
exit;
