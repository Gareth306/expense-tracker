<?php
require_once __DIR__ . '/db.php';

$expenseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$returnUrl = isset($_GET['return']) ? trim($_GET['return']) : '';

if ($expenseId <= 0 || $projectId <= 0) {
    http_response_code(400);
    die('Invalid expense.');
}

$stmt = $mysqli->prepare(
    'SELECT e.id, e.description, e.amount, e.expense_date, p.name AS project_name
     FROM expenses e
     INNER JOIN projects p ON p.id = e.project_id
     WHERE e.id = ? AND e.project_id = ?'
);
$stmt->bind_param('ii', $expenseId, $projectId);
$stmt->execute();
$expense = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$expense) {
    http_response_code(404);
    die('Expense not found.');
}

if ($returnUrl === '') {
    $returnUrl = 'project.php?id=' . $projectId;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Expense | Expense Tracker</title>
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
            <h1 class="h4 mb-0"><?= htmlspecialchars($expense['project_name']) ?></h1>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h6 text-uppercase text-muted">Update Expense</h2>
            <form method="post" action="update_expense.php">
                <input type="hidden" name="expense_id" value="<?= (int)$expense['id'] ?>">
                <input type="hidden" name="project_id" value="<?= (int)$projectId ?>">
                <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl) ?>">
                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <input class="form-control" id="description" name="description" type="text"
                           value="<?= htmlspecialchars($expense['description']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="amount">Amount</label>
                    <input class="form-control" id="amount" name="amount" type="number" step="0.01" min="0"
                           value="<?= htmlspecialchars($expense['amount']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="expense_date">Date</label>
                    <input class="form-control" id="expense_date" name="expense_date" type="date"
                           value="<?= htmlspecialchars($expense['expense_date']) ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Save Changes</button>
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($returnUrl) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

