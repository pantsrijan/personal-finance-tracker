<?php
require 'config.php';
require_login();
$uid = $_SESSION['user_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

// Load the transaction, but only if it belongs to this user
$stmt = $conn->prepare("SELECT id, type, category_id, amount, description, transaction_date FROM transactions WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    die("Transaction not found.");
}

$stmt = $conn->prepare("SELECT id, name FROM categories WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $uid);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$validCatIds = array_map('intval', array_column($categories, 'id'));

// Values shown in the form
$form = [
    'type' => $row['type'],
    'category_id' => $row['category_id'],
    'amount' => $row['amount'],
    'date' => $row['transaction_date'],
    'description' => $row['description'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$errors, $t] = validate_transaction($_POST, $validCatIds);
    $form = ['type' => $t['type'], 'category_id' => $t['category_id'], 'amount' => $t['amount'], 'date' => $t['date'], 'description' => $t['description']];

    if (!$errors) {
        $stmt = $conn->prepare("UPDATE transactions SET type = ?, category_id = ?, amount = ?, description = ?, transaction_date = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sidssii", $t['type'], $t['category_id'], $t['amount'], $t['description'], $t['date'], $id, $uid);
        $stmt->execute();
        $stmt->close();
        header("Location: transactions.php?msg=updated");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaction - Personal Finance Tracker</title>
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

    <main>
        <h2>Edit Transaction</h2>
        <form action="edit_transaction.php" method="post">
            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int)$id; ?>">

            <label for="type">Type</label>
            <select id="type" name="type" required>
                <option value="income" <?php echo $form['type'] === 'income' ? 'selected' : ''; ?>>Income</option>
                <option value="expense" <?php echo $form['type'] === 'expense' ? 'selected' : ''; ?>>Expense</option>
            </select>

            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$form['category_id'] === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="amount">Amount ($)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?php echo e($form['amount']); ?>" required>

            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="<?php echo e($form['date']); ?>" required>

            <label for="description">Description</label>
            <input type="text" id="description" name="description" maxlength="255" value="<?php echo e($form['description']); ?>">

            <p class="error"><?php echo e(implode(" ", $errors)); ?></p>

            <button type="submit">Save changes</button>
        </form>
        <p><a href="transactions.php">Cancel</a></p>
    </main>

    <footer>
        <p>&copy; 2026 Srijan Pant</p>
    </footer>
</body>
</html>