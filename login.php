
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $message = 'Please enter a valid email and password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT user_id, full_name, email, password, role
             FROM Users
             WHERE email = ?
             LIMIT 1'
        );

        if (!$stmt) {
            $message = 'Unable to process login. Please try again.';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result(
                    $userId,
                    $fullName,
                    $userEmail,
                    $hashedPassword,
                    $role
                );

                $stmt->fetch();

                if (password_verify($password, $hashedPassword)) {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $userId;
                    $_SESSION['full_name'] = $fullName;
                    $_SESSION['email'] = $userEmail;
                    $_SESSION['role'] = $role;

                    $stmt->close();

                  if ($_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
} else {
    header('Location: dashboard.php');
}
exit;
                }
            }

            if ($stmt->num_rows >= 0) {
                $message = 'Incorrect email or password.';
            }

            $stmt->close();
        }
    }
}
?>


        
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Maternal Care</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

    <main class="auth-container">
        <div class="auth-logo">♡</div>

        <p class="auth-subtitle">WELCOME TO MATERNAL CARE</p>
        <h1>Welcome Back</h1>
        <p class="auth-description">
            Sign in to manage your appointments and stay connected to your care.
        </p>

        <?php if ($message !== ''): ?>
            <p role="alert">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form action="" method="POST">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                autocomplete="email"
                placeholder="Enter your email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                placeholder="Enter your password"
                required
            >

            <button type="submit" class="auth-button">Sign In</button>
        </form>

        <p class="auth-register">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

        <p class="auth-footer">Your health and wellbeing matter.</p>
    </main>

</body>
</html>
