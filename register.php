
<?php
session_start();
require_once __DIR__ . '/includes/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $dateOfBirth = $_POST['date_of_birth'] ?? '';
    $address = trim($_POST['address'] ?? '');

    if (
        $fullName === '' || $email === '' || $password === '' ||
        $phone === '' || $dateOfBirth === '' || $address === ''
    ) {
        $message = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must contain at least 8 characters.';
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOfBirth) ||
        !checkdate(
            (int) substr($dateOfBirth, 5, 2),
            (int) substr($dateOfBirth, 8, 2),
            (int) substr($dateOfBirth, 0, 4)
        ) ||
        $dateOfBirth > date('Y-m-d')
    ) {
        $message = 'Please enter a valid date of birth.';
    } else {
        $check = $conn->prepare(
            'SELECT user_id FROM users WHERE email = ? LIMIT 1'
        );

        if (!$check) {
            $message = 'Unable to process registration. Please try again.';
        } else {
            $check->bind_param('s', $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $message = 'This email is already registered.';
                $check->close();
            } else {
                $check->close();

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $role = 'patient';

                // Save both records together or save neither.
                $conn->begin_transaction();

                $userInsert = $conn->prepare(
                    'INSERT INTO users
                    (full_name, email, password, role)
                    VALUES (?, ?, ?, ?)'
                );

                if (!$userInsert) {
                    $conn->rollback();
                    $message = 'Unable to prepare registration.';
                } else {
                    $userInsert->bind_param(
                        'ssss',
                        $fullName,
                        $email,
                        $hashedPassword,
                        $role
                    );

                    if (!$userInsert->execute()) {
                        $userInsert->close();
                        $conn->rollback();
                        $message = 'Unable to create your account.';
                    } else {
                        $newUserId = $conn->insert_id;
                        $userInsert->close();

                        $patientInsert = $conn->prepare(
                            'INSERT INTO patients
                            (user_id, phone, date_of_birth, address)
                            VALUES (?, ?, ?, ?)'
                        );

                        if (!$patientInsert) {
                            $conn->rollback();
                            $message = 'Unable to create your patient profile.';
                        } else {
                            $patientInsert->bind_param(
                                'isss',
                                $newUserId,
                                $phone,
                                $dateOfBirth,
                                $address
                            );

                            if ($patientInsert->execute()) {
                                $patientInsert->close();
                                $conn->commit();

                                $message = 'Registration successful! You can now log in.';
                            } else {
                                $patientInsert->close();
                                $conn->rollback();
                                $message = 'Unable to create your patient profile. No account changes were saved.';
                            }
                        }
                    }
                }
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Maternal Care</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">

    <main class="auth-container">
        <div class="auth-logo">♡</div>

        <p class="auth-subtitle">JOIN MATERNAL CARE</p>
        <h1>Create Your Account</h1>
        <p class="auth-description">
            Create an account to manage your maternal healthcare appointments.
        </p>

        <?php if ($message !== ''): ?>
            <p role="status">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form action="" method="POST">
            <label for="full_name">Full Name</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="100"
                autocomplete="name"
                placeholder="Enter your full name"
                required
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                autocomplete="email"
                placeholder="Enter your email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                placeholder="At least 8 characters"
                required
            >
            
<label for="phone">Phone Number</label>
<input
    type="tel"
    id="phone"
    name="phone"
    maxlength="30"
    autocomplete="tel"
    required
>

<label for="date_of_birth">Date of Birth</label>
<input
    type="date"
    id="date_of_birth"
    name="date_of_birth"
    max="<?= date('Y-m-d') ?>"
    required
>

<label for="address">Address</label>
<input
    type="text"
    id="address"
    name="address"
    maxlength="255"
    autocomplete="street-address"
    required
>


            <button type="submit" class="auth-button">Create Account</button>
        </form>

        <p class="auth-register">
            Already have an account?
            <a href="login.php">Sign in here</a>
        </p>

        <p class="auth-footer">Your health and wellbeing matter.</p>
    </main>

</body>
</html>
