<?php
require_once __DIR__ . '/db.php';

// Get filter parameters
$fromDate = isset($_GET['from']) ? trim($_GET['from']) : '';
$toDate = isset($_GET['to']) ? trim($_GET['to']) : '';
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$dateFilterEnabled = $fromDate !== '' && $toDate !== '';

// Build query conditions
$whereConditions = [];
$params = [];
$types = '';

if ($projectId > 0) {
    $whereConditions[] = 'e.project_id = ?';
    $params[] = $projectId;
    $types .= 'i';
}

if ($dateFilterEnabled) {
    $whereConditions[] = 'e.expense_date BETWEEN ? AND ?';
    $params[] = $fromDate;
    $params[] = $toDate;
    $types .= 'ss';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get overall statistics
$statsQuery = "SELECT 
    COUNT(DISTINCT e.id) AS expense_count,
    COUNT(DISTINCT e.project_id) AS project_count,
    COALESCE(SUM(e.amount), 0) AS total_amount,
    COALESCE(AVG(e.amount), 0) AS avg_amount,
    COALESCE(MIN(e.amount), 0) AS min_amount,
    COALESCE(MAX(e.amount), 0) AS max_amount
FROM expenses e
$whereClause";

$stmt = $mysqli->prepare($statsQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get expenses by project
$projectQuery = "SELECT 
    p.id,
    p.name,
    COUNT(e.id) AS expense_count,
    COALESCE(SUM(e.amount), 0) AS total_amount
FROM projects p
LEFT JOIN expenses e ON p.id = e.project_id";
if ($dateFilterEnabled) {
    $projectQuery .= " AND e.expense_date BETWEEN ? AND ?";
}
$projectQuery .= "
GROUP BY p.id, p.name
HAVING expense_count > 0
ORDER BY total_amount DESC";

$stmt = $mysqli->prepare($projectQuery);
if ($dateFilterEnabled) {
    $stmt->bind_param('ss', $fromDate, $toDate);
}
$stmt->execute();
$projectStats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get monthly breakdown
$monthlyQuery = "SELECT 
    DATE_FORMAT(e.expense_date, '%Y-%m') AS month,
    DATE_FORMAT(e.expense_date, '%M %Y') AS month_label,
    COUNT(e.id) AS expense_count,
    COALESCE(SUM(e.amount), 0) AS total_amount
FROM expenses e
$whereClause
GROUP BY DATE_FORMAT(e.expense_date, '%Y-%m'), DATE_FORMAT(e.expense_date, '%M %Y')
ORDER BY month DESC
LIMIT 12";

$stmt = $mysqli->prepare($monthlyQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$monthlyStats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get top expenses
$topExpensesQuery = "SELECT 
    e.id,
    e.project_id,
    e.description,
    e.amount,
    e.expense_date,
    p.name AS project_name
FROM expenses e
INNER JOIN projects p ON e.project_id = p.id
$whereClause
ORDER BY e.amount DESC
LIMIT 10";

$stmt = $mysqli->prepare($topExpensesQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$topExpenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get all projects for filter dropdown
$projectsResult = $mysqli->query('SELECT id, name FROM projects ORDER BY name');
$allProjects = $projectsResult->fetch_all(MYSQLI_ASSOC);
$projectsResult->free();

$periodLabel = 'All time';
if ($dateFilterEnabled) {
    $periodLabel = htmlspecialchars(date('M j, Y', strtotime($fromDate))) . ' - ' . htmlspecialchars(date('M j, Y', strtotime($toDate)));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports | Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="favicon.svg">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
        .table thead th {
            color: #64748b;
            font-weight: 600;
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a class="text-decoration-none" href="index.php">&larr; Projects</a>
            <h1 class="h3 mb-1">Reports & Analytics</h1>
            <small class="text-muted"><?= $periodLabel ?></small>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 text-uppercase text-muted mb-3">Filter Reports</h2>
            <form method="get" action="reports.php">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="project_id">Project</label>
                        <select class="form-select" id="project_id" name="project_id">
                            <option value="0">All Projects</option>
                            <?php foreach ($allProjects as $project) : ?>
                                <option value="<?= (int)$project['id'] ?>" <?= $projectId === (int)$project['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($project['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="from">From Date</label>
                        <input class="form-control" id="from" name="from" type="date" value="<?= htmlspecialchars($fromDate) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="to">To Date</label>
                        <input class="form-control" id="to" name="to" type="date" value="<?= htmlspecialchars($toDate) ?>">
                    </div>
                </div>
                <div class="mt-3 d-grid gap-2 d-md-flex">
                    <button class="btn btn-primary" type="submit">Apply Filters</button>
                    <a class="btn btn-outline-secondary" href="reports.php">Clear All</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Overall Statistics -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card hero-card h-100">
                <div class="card-body">
                    <div class="text-uppercase small">Total Expenses</div>
                    <div class="display-6 fw-semibold">$<?= number_format((float)$stats['total_amount'], 2) ?></div>
                    <div class="small"><?= (int)$stats['expense_count'] ?> transactions</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Average Expense</div>
                    <div class="h3 fw-semibold">$<?= number_format((float)$stats['avg_amount'], 2) ?></div>
                    <div class="small text-muted">Per transaction</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Largest Expense</div>
                    <div class="h3 fw-semibold">$<?= number_format((float)$stats['max_amount'], 2) ?></div>
                    <div class="small text-muted">Single transaction</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="text-uppercase text-muted small">Projects Tracked</div>
                    <div class="h3 fw-semibold"><?= (int)$stats['project_count'] ?></div>
                    <div class="small text-muted">With expenses</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Expenses by Project -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted mb-3">Expenses by Project</h2>
                    <?php if (empty($projectStats)) : ?>
                        <p class="text-muted mb-0">No expenses found for the selected filters.</p>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                <tr>
                                    <th>Project</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">%</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php 
                                $grandTotal = (float)$stats['total_amount'];
                                foreach ($projectStats as $proj) : 
                                    $projTotal = (float)$proj['total_amount'];
                                    $percentage = $grandTotal > 0 ? ($projTotal / $grandTotal) * 100 : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <a class="text-decoration-none" href="project.php?id=<?= (int)$proj['id'] ?>">
                                                <?= htmlspecialchars($proj['name']) ?>
                                            </a>
                                        </td>
                                        <td class="text-end"><?= (int)$proj['expense_count'] ?></td>
                                        <td class="text-end fw-semibold">$<?= number_format($projTotal, 2) ?></td>
                                        <td class="text-end">
                                            <span class="badge text-bg-secondary"><?= number_format($percentage, 1) ?>%</span>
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

        <!-- Monthly Breakdown -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted mb-3">Monthly Breakdown</h2>
                    <?php if (empty($monthlyStats)) : ?>
                        <p class="text-muted mb-0">No monthly data available.</p>
                    <?php else : ?>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle">
                                <thead>
                                <tr>
                                    <th>Month</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Total</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($monthlyStats as $month) : ?>
                                    <tr>
                                        <td><?= htmlspecialchars($month['month_label']) ?></td>
                                        <td class="text-end"><?= (int)$month['expense_count'] ?></td>
                                        <td class="text-end fw-semibold">$<?= number_format((float)$month['total_amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="height: 250px;">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Expenses -->
        <div class="col-lg-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted mb-3">Top 10 Largest Expenses</h2>
                    <?php if (empty($topExpenses)) : ?>
                        <p class="text-muted mb-0">No expenses found.</p>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table align-middle table-hover">
                                <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Project</th>
                                    <th>Date</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($topExpenses as $expense) : ?>
                                    <tr>
                                        <td><?= htmlspecialchars($expense['description']) ?></td>
                                        <td>
                                            <a class="text-decoration-none" href="project.php?id=<?= (int)$expense['project_id'] ?>">
                                                <?= htmlspecialchars($expense['project_name']) ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars(date('M j, Y', strtotime($expense['expense_date']))) ?></td>
                                        <td class="text-end fw-semibold">$<?= number_format((float)$expense['amount'], 2) ?></td>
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

<script>
    const filterForm = document.querySelector('form[action="reports.php"]');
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

    // Chart for Monthly Breakdown
    <?php if (!empty($monthlyStats)) : ?>
    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        const monthlyData = {
            labels: [<?= implode(',', array_map(function($m) { return "'" . htmlspecialchars($m['month_label'], ENT_QUOTES) . "'"; }, array_reverse($monthlyStats))) ?>],
            datasets: [{
                label: 'Total Expenses',
                data: [<?= implode(',', array_map(function($m) { return (float)$m['total_amount']; }, array_reverse($monthlyStats))) ?>],
                backgroundColor: 'rgba(59, 130, 246, 0.5)',
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 2
            }]
        };

        new Chart(monthlyCtx, {
            type: 'bar',
            data: monthlyData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
</script>
</body>
</html>

