
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$name = $_SESSION['full_name'] ?? 'Patient';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maternal Care | Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header class="site-header">
        <div class="brand">
            <span class="brand-icon">♡</span>
            <span>Maternal Care</span>
        </div>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Log Out</a>
            <a href="chatbot.php">MaternalCare Assistant</a>
            <a href="notifications.php">My Notifications</a>
            <a href="my_medical_records.php">My Medical Records</a>
        </nav>
    </header>

    <main class="dashboard">
        <section class="welcome">
            <p class="eyebrow">YOUR HEALTH, OUR PRIORITY</p>
            <h1>Welcome, <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>!</h1>
            <p>We're here to support you through every step of your maternal health journey.</p>
        </section>

        <h2>Your Care Dashboard</h2>

        <section class="dashboard-grid">
            <article class="dashboard-card">
                <div class="card-icon">📅</div>
                <h3>Book an Appointment</h3>
                <p>Request a maternal healthcare appointment at a time that works for you.</p>
                <a class="action-link" href="book_appointment.php">Book Now →</a>
            </article>

            <article class="dashboard-card">
                <div class="card-icon">🩺</div>
                <h3>My Appointments</h3>
                <p>View your appointment dates and check their current status.</p>
                <a class="action-link" href="my_appointments.php">View Appointments →</a>
            </article>
       
            <article class="dashboard-card">
                <div class="card-icon">👩‍⚕️</div>
                <h3>Healthcare Providers</h3>
                <p>Meet our maternal healthcare professionals and view their specializations and contact details.</p>
                <a class="action-link" href="providers.php">View Providers →</a>
            </article>
        </section>

        <section class="care-note">

            <h3>A little reminder 💚</h3>
            <p>Keep up with your scheduled healthcare visits and contact your healthcare provider if you have questions about your care.</p>
        </section>
    </main>

    <footer class="site-footer">
        <p>Maternal Care · Supporting healthier journeys for mothers</p>
    </footer>

</body>
</html>
