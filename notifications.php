
<?php
session_start();

require_once 'includes/config.php';

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Get notifications belonging to this user only.
$stmt = $conn->prepare(
    "SELECT notification_id, message, status, created_at
FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Notifications - MaternalCare</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="container">

    <h2>♡ My Notifications</h2>

    <p>Stay updated about your appointments.</p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($notification = $result->fetch_assoc()): ?>

            <div class="notification-card">

                <p>
                    <?= htmlspecialchars($notification['message']) ?>
                </p>

                <small>
                    <?= htmlspecialchars($notification['created_at']) ?>
                </small>

                <span>
                    <?= htmlspecialchars($notification['status']) ?>
                </span>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You have no notifications yet.</p>

    <?php endif; ?>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
