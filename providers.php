
<?php
session_start();

require_once 'includes/config.php';
// Check whether the logged-in user is an administrator.
$isAdmin = (
    isset($_SESSION['user_id'])
    && isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin'
);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get healthcare providers from the database
$sql = "SELECT provider_id, full_name, specialization, phone, email
        FROM healthcare_providers
        ORDER BY full_name ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load healthcare providers. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthcare Providers</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">

    <div class="appointments-container">

        <div class="appointments-header">
            <h1>Our Healthcare Providers</h1>
            <?php if ($isAdmin): ?>
    <p>
        <a class="action-link" href="add_provider.php">
            + Add Healthcare Provider
        </a>
    </p>
<?php endif; ?>
            <p>Meet the professionals supporting your maternal healthcare journey.</p>
            <?php if (isset($_GET['added'])): ?>
    <p>Healthcare provider added successfully!</p>
<?php elseif (isset($_GET['updated'])): ?>
    <p>Healthcare provider updated successfully!</p>
<?php elseif (isset($_GET['deleted'])): ?>
    <p>Healthcare provider deleted successfully!</p>
<?php elseif (isset($_GET['delete_blocked'])): ?>
    <p>This provider has appointments and cannot be deleted.</p>
<?php elseif (isset($_GET['delete_error'])): ?>
    <p>Unable to delete this provider.</p>
<?php endif; ?>
        </div>

     <?php if ($result->num_rows > 0): ?>

       <div class="dashboard-grid">

          <?php while ($provider = $result->fetch_assoc()): ?>

            <div class="dashboard-card">

             <div class="card-icon">👩‍⚕️</div>

            <h3>
                 <?= htmlspecialchars($provider['full_name'], ENT_QUOTES, 'UTF-8') ?>
             </h3>

            <p>
                <strong>Specialization:</strong><br>
                 <?= htmlspecialchars($provider['specialization'], ENT_QUOTES, 'UTF-8') ?>
            </p>

             <p>
                 <strong>Phone:</strong><br>
                 <?= htmlspecialchars($provider['phone'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?>
            </p>

             <p>
                <strong>Email:</strong><br>
                <?= htmlspecialchars($provider['email'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?>
            </p>

             <a class="action-link" href="book_appointment.php">
                 Book an Appointment
                        </a>
            <?php if ($isAdmin): ?>
    <a class="action-link"
       href="edit_provider.php?id=<?= (int) $provider['provider_id'] ?>">
        Edit Provider
    </a>
<?php endif; ?> 
    <?php if ($isAdmin): ?>
    <form method="POST" action="delete_provider.php"
          onsubmit="return confirm('Are you sure you want to delete this provider?');">

        <input type="hidden" name="provider_id"
               value="<?= (int) $provider['provider_id'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit" name="delete_provider">
            Delete Provider
        </button>
    </form>
<?php endif; ?>       

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <p>No healthcare providers are currently listed.</p>

        <?php endif; ?>

        <?php $result->free(); ?>

        <p>
            <a class="appointments-link" href="dashboard.php">
                Back to Dashboard
            </a>
        </p>

    </div>

</body>
</html>
