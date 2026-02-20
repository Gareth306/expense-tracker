<?php
require_once __DIR__ . '/db.php';

$projects = [];
$result = $mysqli->query('SELECT id, name, created_at FROM projects ORDER BY created_at DESC');
if ($result) {
    $projects = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}

$summary = [
    'project_count' => 0,
    'total_expenses' => 0.0,
];
$result = $mysqli->query('SELECT COUNT(*) AS project_count FROM projects');
if ($result) {
    $summary['project_count'] = (int)$result->fetch_assoc()['project_count'];
    $result->free();
}
$result = $mysqli->query('SELECT COALESCE(SUM(amount), 0) AS total_expenses FROM expenses');
if ($result) {
    $summary['total_expenses'] = (float)$result->fetch_assoc()['total_expenses'];
    $result->free();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Expense Tracker 1.1</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="favicon.svg">
    <style>
        body {
            background: radial-gradient(circle at top, #eef3ff, #f8f9fb 40%, #ffffff 100%);
        }
        .hero-card {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            color: #fff;
        }
        .stat-card {
            border: 0;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .list-group-item {
            border: 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .list-group-item:last-child {
            border-bottom: 0;
        }
        .action-btn {
            min-width: 72px;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="card hero-card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h3 mb-1">Expense Tracker</h1>
                <p class="mb-0">Track projects, monitor spending, and stay on budget.</p>
            </div>
            <div class="text-end">
                <div class="text-uppercase small">Total spend</div>
                <div class="h3 mb-0">$<?= number_format($summary['total_expenses'], 2) ?></div>
                <div class="mt-2 d-flex gap-2 justify-content-end">
                    <a href="download_index.php" class="btn btn-outline-light btn-sm">Download index.php</a>
                    <a href="reports.php" class="btn btn-light btn-sm">View Reports</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Projects</div>
                    <div class="h3 mb-0"><?= $summary['project_count'] ?></div>
                    <div class="small text-muted">Active tracking spaces</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Total expenses</div>
                    <div class="h3 mb-0">$<?= number_format($summary['total_expenses'], 2) ?></div>
                    <div class="small text-muted">Across all projects</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Create Project</h2>
                    <form method="post" action="add_project.php">
                        <div class="mb-3">
                            <label class="form-label" for="name">Project Name</label>
                            <input class="form-control" id="name" name="name" type="text" required>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Create Project</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Projects</h2>
                        <span class="badge text-bg-primary"><?= $summary['project_count'] ?> total</span>
                    </div>
                    <?php if (empty($projects)) : ?>
                        <p class="text-muted mb-0">No projects yet. Create one to start tracking expenses.</p>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($projects as $project) : ?>
                                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <a class="text-decoration-none fw-semibold"
                                           href="project.php?id=<?= (int)$project['id'] ?>">
                                            <?= htmlspecialchars($project['name']) ?>
                                        </a>
                                        <div class="small text-muted">
                                            Created <?= htmlspecialchars(date('M j, Y', strtotime($project['created_at']))) ?>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-primary action-btn"
                                           href="edit_project.php?id=<?= (int)$project['id'] ?>">
                                            Edit
                                        </a>
                                        <form method="post" action="delete_project.php">
                                            <input type="hidden" name="project_id" value="<?= (int)$project['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger action-btn js-delete-project" type="submit">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const deleteProjectButtons = document.querySelectorAll('.js-delete-project');
    deleteProjectButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!confirm('Delete this project and all its expenses?')) {
                event.preventDefault();
            }
        });
    });
</script>
</body>
</html>

