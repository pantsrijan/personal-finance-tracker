<?php
require 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: dashboard.php");
        exit;
    }
    $error = "Invalid username/email or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to your Personal Finance Tracker">
    <title>Login - Personal Finance Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Personal Finance Tracker</h1>
    </header>

    <main>
        <h2>Log in</h2>
        <?php if (isset($_GET['registered'])): ?>
            <p style="color:#2e7d32;">Account created. Please log in.</p>
        <?php endif; ?>
        <form action="login.php" method="post">
            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">

            <label for="identifier">Username or email</label>
            <input type="text" id="identifier" name="identifier" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <p class="error"><?php echo e($error); ?></p>

            <button type="submit">Log in</button>
        </form>
        <p>Don't have an account? <a href="signup.php">Sign up</a></p>
    </main>

    <footer>
        <p>&copy; 2026 Srijan Pant</p>
    </footer>
</body>
</html>