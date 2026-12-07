<?php
require 'config.php';
require_login();
$uid = $_SESSION['user_id'];
$errors = [];

// This user's categories
$stmt = $conn->prepare("SELECT id, name FROM categories WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $uid);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$validCatIds = array_map('intval', array_column($categories, 'id'));

// Handle add / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        [$errors, $t] = validate_transaction($_POST, $validCatIds);
        if (!$errors) {
            $stmt = $conn->prepare("INSERT INTO transactions (user_id, category_id, type, amount, description, transaction_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisdss", $uid, $t['category_id'], $t['type'], $t['amount'], $t['description'], $t['date']);
            $stmt->execute();
            $stmt->close();
            header("Location: transactions.php?msg=added");
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
        $stmt->close();
        header("Location: transactions.php?msg=deleted");
        exit;
    }
}

// Filters (GET)
$fc   = (int)($_GET['category'] ?? 0);
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

$sql = "SELECT t.id, t.type, t.amount, t.description, t.transaction_date, c.name AS category
        FROM transactions t
        LEFT JOIN categories c ON c.id = t.category_id
        WHERE t.user_id = ?";
$types = "i";
$params = [$uid];
if ($fc > 0)                   { $sql .= " AND t.category_id = ?";        $types .= "i"; $params[] = $fc; }
if (valid_date($from))         { $sql .= " AND t.transaction_date >= ?";  $types .= "s"; $params[] = $from; }
if (valid_date($to))           { $sql .= " AND t.transaction_date <= ?";  $types .= "s"; $params[] = $to; }
$sql .= " ORDER BY t.transaction_date DESC, t.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View and add transactions in Personal Finance Tracker">
    <title>Transactions - Personal Finance Tracker</title>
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
        <?php if ($msg === 'added'): ?><p class="success">Transaction added.</p><?php endif; ?>
        <?php if ($msg === 'updated'): ?><p class="success">Transaction updated.</p><?php endif; ?>
        <?php if ($msg === 'deleted'): ?><p class="success">Transaction deleted.</p><?php endif; ?>

        <h2>Add a Transaction</h2>
        <?php if ($errors): ?><p class="error"><?php echo e(implode(" ", $errors)); ?></p><?php endif; ?>
        <form action="transactions.php" method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="action" value="add">
            <div>
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    <option value="income">Income</option>
                    <option value="expense" selected>Expense</option>
                </select>
            </div>
            <div>
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="amount">Amount ($)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" required>
            </div>
            <div>
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div>
                <label for="description">Description</label>
                <input type="text" id="description" name="description" maxlength="255" placeholder="Optional">
            </div>
            <div>
                <label>&nbsp;</label>
                <button type="submit">Add</button>
            </div>
        </form>

        <h2>Filter</h2>
        <form action="transactions.php" method="get" class="inline-form">
            <div>
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="0">All</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo $fc === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="from">From</label>
                <input type="date" id="from" name="from" value="<?php echo e($from); ?>">
            </div>
            <div>
                <label for="to">To</label>
                <input type="date" id="to" name="to" value="<?php echo e($to); ?>">
            </div>
            <div>
                <label>&nbsp;</label>
                <button type="submit">Apply</button>
            </div>
        </form>

        <h2>All Transactions</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th><th>Type</th><th>Category</th><th>Description</th><th>Amount</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="6">No transactions found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo e($r['transaction_date']); ?></td>
                            <td><?php echo e(ucfirst($r['type'])); ?></td>
                            <td><?php echo e($r['category'] ?? 'Uncategorized'); ?></td>
                            <td><?php echo e($r['description']); ?></td>
                            <td class="<?php echo e($r['type']); ?>">$<?php echo number_format($r['amount'], 2); ?></td>
                            <td>
                                <a href="edit_transaction.php?id=<?php echo (int)$r['id']; ?>">Edit</a>
                                <form action="transactions.php" method="post" class="inline-delete" onsubmit="return confirm('Delete this transaction?');">
                                    <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" class="btn-small btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 Srijan Pant</p>
    </footer>
</body>
</html>