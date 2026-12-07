<?php
require 'config.php';
header('Content-Type: application/json');

$username = trim($_GET['username'] ?? '');

if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
    echo json_encode(['available' => false, 'message' => 'Use 3-30 letters, numbers, or underscores.']);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
$taken = $stmt->num_rows > 0;
$stmt->close();

echo json_encode([
    'available' => !$taken,
    'message' => $taken ? 'That username is already taken.' : 'Username is available.'
]);