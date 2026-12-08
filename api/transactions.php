<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

// Read-only API: only GET is allowed
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Authentication: must be logged in
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}
$uid = $_SESSION['user_id'];

// ---- GET one transaction: api/transactions.php?id=5 ----
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT t.id, t.type, t.amount, t.description, t.transaction_date AS date, c.name AS category
                            FROM transactions t
                            LEFT JOIN categories c ON c.id = t.category_id
                            WHERE t.id = ? AND t.user_id = ?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Transaction not found']);
        exit;
    }
    $row['id'] = (int)$row['id'];
    $row['amount'] = (float)$row['amount'];
    echo json_encode($row);
    exit;
}

// ---- GET the list: optional ?from=YYYY-MM-DD&to=YYYY-MM-DD ----
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';

$sql = "SELECT t.id, t.type, t.amount, t.description, t.transaction_date AS date, c.name AS category
        FROM transactions t
        LEFT JOIN categories c ON c.id = t.category_id
        WHERE t.user_id = ?";
$types = "i";
$params = [$uid];
if (valid_date($from)) { $sql .= " AND t.transaction_date >= ?"; $types .= "s"; $params[] = $from; }
if (valid_date($to))   { $sql .= " AND t.transaction_date <= ?"; $types .= "s"; $params[] = $to; }
$sql .= " ORDER BY t.transaction_date DESC, t.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($rows as &$r) {
    $r['id'] = (int)$r['id'];
    $r['amount'] = (float)$r['amount'];
}
unset($r);

echo json_encode(['count' => count($rows), 'transactions' => $rows]);