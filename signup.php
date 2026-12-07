<?php
require 'config.php';
$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) $errors[] = "Username must be 3-30 letters, numbers, or underscores.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))       $errors[] = "Enter a valid email address.";
    if (strlen($password) < 8)                            $errors[] = "Password must be at least 8 characters.";
    if ($password !== $confirm)                           $errors[] = "Passwords do not match.";

    if (!$errors) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "That username or email is already taken.";
        $stmt->close();
    }

        if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hash);
        $stmt->execute();
        $newId = $conn->insert_id;
        $stmt->close();

        // Default categories for the new user
        $defaults = ['Salary', 'Freelance', 'Rent', 'Food', 'Transportation', 'Entertainment', 'Shopping', 'Other'];
        $cat = $conn->prepare("INSERT INTO categories (user_id, name) VALUES (?, ?)");
        foreach ($defaults as $name) {
            $cat->bind_param("is", $newId, $name);
            $cat->execute();
        }
        $cat->close();

        header("Location: login.php?registered=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create an account for Personal Finance Tracker">
    <title>Sign Up - Personal Finance Tracker</title>
    <link rel="stylesheet" href="css/style.css?v=2">
</head>
<body>
    <header>
        <h1>Personal Finance Tracker</h1>
    </header>

    <main>
        <h2>Create an account</h2>
        <form id="signup-form" action="signup.php" method="post">
            <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?php echo e($username); ?>" required>
            <div id="username-status" class="status"></div>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="8">

            <label for="confirm">Confirm password</label>
            <input type="password" id="confirm" name="confirm" required minlength="8">

            <p id="form-error" class="error"><?php echo e(implode(" ", $errors)); ?></p>

            <button type="submit">Sign up</button>
        </form>
        <p>Already have an account? <a href="login.php">Log in</a></p>
    </main>

    <footer>
        <p>&copy; 2026 Srijan Pant</p>
    </footer>

    <script src="js/app.js?v=2"></script>
</body>
</html>