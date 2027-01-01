
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// Form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Check empty fields
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {

        $error = "Please fill all fields.";

    } elseif (strlen($new_password) < 8) {

        $error = "New password must contain at least 8 characters.";

    } elseif ($new_password !== $confirm_password) {

        $error = "New password and confirm password do not match.";

    } elseif ($current_password === $new_password) {

        $error = "New password must be different from your current password.";

    } else {

        // Get current password from database
        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE id = ?"
        );

        $stmt->execute([$_SESSION['user_id']]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($current_password, $user['password'])) {

            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            // Update password
            $update = $conn->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );

            $update->execute([
                $hashed_password,
                $_SESSION['user_id']
            ]);

            $message = "Your password has been changed successfully.";

        } else {

            $error = "Your current password is incorrect.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password - Sglass</title>

    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

</head>

<body class="account-page">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="account-layout">

        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="dashboard-content">

            <h1>Change Password</h1>

            <p>Update your account password here.</p>

            <?php if ($message): ?>
                <p class="success-message">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <?php if ($error): ?>
                <p class="error-message">
                    <?= htmlspecialchars($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="change-password-form">

                <div class="form-group">

                    <label>Current Password</label>

                    <input type="password"
                           name="current_password"
                           placeholder="Enter current password"
                           required>

                </div>

                <div class="form-group">

                    <label>New Password</label>

                    <input type="password"
                           name="new_password"
                           placeholder="Enter new password"
                           minlength="8"
                           required>

                </div>

                <div class="form-group">

                    <label>Confirm New Password</label>

                    <input type="password"
                           name="confirm_password"
                           placeholder="Confirm new password"
                           minlength="8"
                           required>

                </div>

                <button type="submit" class="buuy-btn">
                    Change Password
                </button>

            </form>

        </main>

    </div>

</body>

</html>
