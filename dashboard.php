<?php
require 'config.php';
require_login();
$uid = $_SESSION['user_id'];

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date('Y-m');
}
$monthStart = $month . '-01';
$monthEnd   = date('Y-m-t', strtotime($monthStart));
$monthLabel = date('F Y', strtotime($monthStart));

// Income and expense totals for this month
$totalIncome = 0;
$totalExpenses = 0;
$stmt = $conn->prepare("SELECT type, SUM(amount) AS total FROM transactions WHERE user_id = ? AND transaction_date BETWEEN ? AND ? GROUP BY type");
$stmt->bind_param("iss", $uid, $monthStart, $monthEnd);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    if ($r['type'] === 'income') $totalIncome = (float)$r['total'];
    else $totalExpenses = (float)$r['total'];
}
$stmt->close();

// Expenses grouped by category (JOIN)
$byCategory = [];
$stmt = $conn->prepare("SELECT COALESCE(c.name, 'Uncategorized') AS name, SUM(t.amount) AS total
                        FROM transactions t
                        LEFT JOIN categories c ON c.id = t.category_id
                        WHERE t.user_id = ? AND t.type = 'expense' AND t.transaction_date BETWEEN ? AND ?
                        GROUP BY c.name ORDER BY total DESC");
$stmt->bind_param("iss", $uid, $monthStart, $monthEnd);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $byCategory[$r['name']] = (float)$r['total'];
}
$stmt->close();

$balance = $totalIncome - $totalExpenses;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Monthly summary for Personal Finance Tracker">
  <title>Dashboard - Personal Finance Tracker</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Personal Finance Tracker</h1>
    <nav>
      <a href="dashboard.php">Dashboard</a>
      <a href="transactions.php">Transactions</a>
      <a href="logout.php">Log out</a>
    </nav>
  </header>

  <main class="wide">
    <h2>Welcome, <?php echo e($_SESSION['username']); ?></h2>
    <h3><?php echo e($monthLabel); ?> Summary</h3>
    <form method="get" action="dashboard.php" class="month-form">
      <label for="month">Month</label>
      <input type="month" id="month" name="month" value="<?php echo e($month); ?>">
      <button type="submit">View</button>
    </form>

    <div class="cards">
      <div class="card">
        <h3>Total Income</h3>
        <p class="amount income">$<?php echo number_format($totalIncome, 2); ?></p>
      </div>
      <div class="card">
        <h3>Total Expenses</h3>
        <p class="amount expense">$<?php echo number_format($totalExpenses, 2); ?></p>
      </div>
      <div class="card">
        <h3>Balance</h3>
        <p class="amount">$<?php echo number_format($balance, 2); ?></p>
      </div>
    </div>

    <h3>Spending by Category</h3>
    <div class="chart-box">
      <canvas id="spending-chart"></canvas>
    </div>
    <?php if (!$byCategory): ?>
      <p>No expenses recorded this month yet.</p>
    <?php endif; ?>

  </main>

  <footer>
    <p>&copy; 2026 Srijan Pant</p>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script>
    const chartLabels = <?php echo json_encode(array_keys($byCategory)); ?>;
    const chartValues = <?php echo json_encode(array_values($byCategory)); ?>;
  </script>
  <script src="js/app.js"></script>
</body>
</html>
