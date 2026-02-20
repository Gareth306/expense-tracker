<?php
require_once __DIR__ . '/db.php';

$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($projectId <= 0) {
    http_response_code(400);
    die('Invalid project.');
}

$stmt = $mysqli->prepare('SELECT id, name, created_at FROM projects WHERE id = ?');
$stmt->bind_param('i', $projectId);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$project) {
    http_response_code(404);
    die('Project not found.');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Project | Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="favicon.svg">
    <style>
        body {
            background: radial-gradient(circle at top, #eef3ff, #f8f9fb 40%, #ffffff 100%);
        }
        .brand-card {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            color: #fff;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="card brand-card mb-4">
        <div class="card-body">
            <div class="text-uppercase small">Editing</div>
            <h1 class="h4 mb-0"><?= htmlspecialchars($project['name']) ?></h1>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h6 text-uppercase text-muted">Update Project</h2>
            <form method="post" action="update_project.php">
                <input type="hidden" name="project_id" value="<?= (int)$project['id'] ?>">
                <div class="mb-3">
                    <label class="form-label" for="name">Project Name</label>
                    <input class="form-control" id="name" name="name" type="text"
                           value="<?= htmlspecialchars($project['name']) ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Save Changes</button>
                    <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

