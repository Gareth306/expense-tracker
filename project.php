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

$fromDate = isset($_GET['from']) ? trim($_GET['from']) : '';
$toDate = isset($_GET['to']) ? trim($_GET['to']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'date_desc';
$dateFilterEnabled = $fromDate !== '' && $toDate !== '';

$sortOptions = [
    'date_desc' => 'Date (newest)',
    'date_asc' => 'Date (oldest)',
    'amount_desc' => 'Amount (high → low)',
    'amount_asc' => 'Amount (low → high)',
    'desc_asc' => 'Description (A → Z)',
    'desc_desc' => 'Description (Z → A)',
];

$orderByMap = [
    'date_desc' => 'expense_date DESC, created_at DESC',
    'date_asc' => 'expense_date ASC, created_at ASC',
    'amount_desc' => 'amount DESC, expense_date DESC',
    'amount_asc' => 'amount ASC, expense_date ASC',
    'desc_asc' => 'description ASC',
    'desc_desc' => 'description DESC',
];

if (!isset($orderByMap[$sort])) {
    $sort = 'date_desc';
}

$query = 'SELECT id, description, amount, expense_date, created_at FROM expenses WHERE project_id = ?';
$params = [$projectId];
$types = 'i';

if ($dateFilterEnabled) {
    $query .= ' AND expense_date BETWEEN ? AND ?';
    $params[] = $fromDate;
    $params[] = $toDate;
    $types .= 'ss';
}

$query .= ' ORDER BY ' . $orderByMap[$sort];

$stmt = $mysqli->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$expenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total = 0.0;
foreach ($expenses as $expense) {
    $total += (float)$expense['amount'];
}
$expenseCount = count($expenses);
$average = $expenseCount > 0 ? $total / $expenseCount : 0.0;

$periodLabel = 'All time';
if ($dateFilterEnabled) {
    $periodLabel = htmlspecialchars(date('M j, Y', strtotime($fromDate))) . ' - ' . htmlspecialchars(date('M j, Y', strtotime($toDate)));
}

$queryParams = ['id' => $projectId];
if ($fromDate !== '') {
    $queryParams['from'] = $fromDate;
}
if ($toDate !== '') {
    $queryParams['to'] = $toDate;
}
$queryParams['sort'] = $sort;
$returnUrl = 'project.php?' . http_build_query($queryParams);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($project['name']) ?> | Expense Tracker</title>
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
        .stat-card {
            border: 0;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .table thead th {
            color: #64748b;
            font-weight: 600;
        }
        .action-btn {
            min-width: 72px;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a class="text-decoration-none" href="index.php">&larr; Projects</a>
            <h1 class="h3 mb-1"><?= htmlspecialchars($project['name']) ?></h1>
            <small class="text-muted">Created <?= htmlspecialchars(date('M j, Y', strtotime($project['created_at']))) ?></small>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6 col-xl-4">
            <div class="card brand-card h-100">
                <div class="card-body">
                    <div class="text-uppercase small">Total (<?= $periodLabel ?>)</div>
                    <div class="display-6 fw-semibold">$<?= number_format($total, 2) ?></div>
                    <div class="small">Across <?= $expenseCount ?> expenses</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Average expense</div>
                    <div class="h3 fw-semibold">$<?= number_format($average, 2) ?></div>
                    <div class="small text-muted">Keep an eye on your spend</div>
                </div>
            </div>
        </div>
        <div class="col-md-12 col-xl-4">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Current sort</div>
                    <div class="h5 mb-2"><?= htmlspecialchars($sortOptions[$sort]) ?></div>
                    <div class="small text-muted">Adjust in the filter panel</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Add Expense</h2>
                    <form method="post" action="add_expense.php">
                        <input type="hidden" name="project_id" value="<?= (int)$project['id'] ?>">
                        <div class="mb-2">
                            <label class="form-label" for="description">Description</label>
                            <input class="form-control" id="description" name="description" type="text" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="amount">Amount</label>
                            <input class="form-control" id="amount" name="amount" type="number" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="expense_date">Date</label>
                            <input class="form-control" id="expense_date" name="expense_date" type="date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Add Expense</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted">Filter & Sort</h2>
                    <form method="get" action="project.php">
                        <input type="hidden" name="id" value="<?= (int)$project['id'] ?>">
                        <div class="mb-2">
                            <label class="form-label" for="from">From</label>
                            <input class="form-control" id="from" name="from" type="date" value="<?= htmlspecialchars($fromDate) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="to">To</label>
                            <input class="form-control" id="to" name="to" type="date" value="<?= htmlspecialchars($toDate) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="sort">Sort By</label>
                            <select class="form-select" id="sort" name="sort">
                                <?php foreach ($sortOptions as $value => $label) : ?>
                                    <option value="<?= htmlspecialchars($value) ?>" <?= $sort === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-primary" type="submit">Apply Filter</button>
                            <a class="btn btn-outline-secondary" href="project.php?id=<?= (int)$project['id'] ?>">Clear</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Expenses</h2>
                        <span class="badge text-bg-primary"><?= $expenseCount ?> items</span>
                    </div>
                    <?php if (empty($expenses)) : ?>
                        <p class="text-muted mb-0">No expenses for this project yet.</p>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table align-middle table-hover">
                                <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Date</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($expenses as $expense) : ?>
                                    <tr>
                                        <td><?= htmlspecialchars($expense['description']) ?></td>
                                        <td><?= htmlspecialchars(date('M j, Y', strtotime($expense['expense_date']))) ?></td>
                                        <td class="text-end">$<?= number_format((float)$expense['amount'], 2) ?></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary action-btn"
                                               href="edit_expense.php?id=<?= (int)$expense['id'] ?>&project_id=<?= (int)$project['id'] ?>&return=<?= urlencode($returnUrl) ?>">
                                                Edit
                                            </a>
                                            <form class="d-inline" method="post" action="delete_expense.php">
                                                <input type="hidden" name="expense_id" value="<?= (int)$expense['id'] ?>">
                                                <input type="hidden" name="project_id" value="<?= (int)$project['id'] ?>">
                                                <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl) ?>">
                                                <button class="btn btn-sm btn-outline-danger action-btn js-delete" type="submit">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    const filterForm = document.querySelector('form[action="project.php"]');
    if (filterForm) {
        filterForm.addEventListener('submit', (event) => {
            const fromInput = document.getElementById('from');
            const toInput = document.getElementById('to');
            if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
                event.preventDefault();
                alert('The "From" date must be before the "To" date.');
            }
        });
    }

    const deleteButtons = document.querySelectorAll('.js-delete');
    deleteButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!confirm('Delete this expense? This cannot be undone.')) {
                event.preventDefault();
            }
        });
    });
</script>
</body>
</html>

