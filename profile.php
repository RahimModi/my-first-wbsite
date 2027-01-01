
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$success = "";
$error = "";

// UPDATE PROFILE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if (
        empty($name) ||
        empty($address) ||
        empty($city) ||
        empty($pincode) ||
        empty($country) ||
        empty($mobile)
    ) {
        $error = "Please fill in all fields.";
    } else {

        try {

            $stmt = $conn->prepare(
                "UPDATE users
                 SET name = ?,
                     address = ?,
                     city = ?,
                     pincode = ?,
                     country = ?,
                     mobile = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $name,
                $address,
                $city,
                $pincode,
                $country,
                $mobile,
                $user_id
            ]);

            $_SESSION['user_name'] = $name;

            $success = "Profile updated successfully!";

        } catch (PDOException $e) {

            $error = "Unable to update profile. Please try again.";

        }
    }
}

// GET USER DETAILS
$stmt = $conn->prepare(
    "SELECT id, name, email, address, city, pincode, country, mobile
     FROM users
     WHERE id = ?"
);

$stmt->execute([$user_id]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User account not found.");
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Sglass</title>

    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

</head>

<body class="account-page">

    <!-- HEADER -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- ACCOUNT LAYOUT -->
    <div class="account-layout">

        <!-- SIDEBAR -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- PROFILE CONTENT -->
        <main class="profile-content">

            <h1>My Profile</h1>

            <p class="profile-subtitle">
                Manage your personal information and account details.
            </p>

            <!-- SUCCESS MESSAGE -->
            <?php if ($success): ?>

                <div class="success-message">
                    <?= e($success) ?>
                </div>

            <?php endif; ?>

            <!-- ERROR MESSAGE -->
            <?php if ($error): ?>

                <div class="error-message">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <!-- PROFILE FORM -->
            <div class="profile-card">

                <div class="profile-heading">

                    <i class="fa fa-user-circle"></i>

                    <div>
                        <h2>Personal Information</h2>
                        <p>Update your account information below.</p>
                    </div>

                </div>

                <form method="POST" action="">

                    <div class="profile-form">

                        <!-- USERNAME -->
                        <div class="form-group">

                            <label>Username</label>

                            <input type="text"
                                   name="name"
                                   value="<?= e($user['name']) ?>"
                                   placeholder="Enter your username"
                                   required>

                        </div>

                        <!-- EMAIL -->
                        <div class="form-group">

                            <label>Email ID</label>

                            <input type="email"
                                   value="<?= e($user['email']) ?>"
                                   readonly>

                            <small>Email cannot be changed here.</small>

                        </div>

                        <!-- ADDRESS -->
                        <div class="form-group full-width">

                            <label>Address</label>

                            <textarea name="address"
                                      placeholder="Enter your address"
                                      required><?= e($user['address']) ?></textarea>

                        </div>

                        <!-- CITY -->
                        <div class="form-group">

                            <label>City</label>

                            <input type="text"
                                   name="city"
                                   value="<?= e($user['city']) ?>"
                                   placeholder="Enter city"
                                   required>

                        </div>

                        <!-- PINCODE -->
                        <div class="form-group">

                            <label>Pincode</label>

                            <input type="text"
                                   name="pincode"
                                   value="<?= e($user['pincode']) ?>"
                                   placeholder="Enter pincode"
                                   required>

                        </div>

                        <!-- COUNTRY -->
                        <div class="form-group">

                            <label>Country</label>

                            <input type="text"
                                   name="country"
                                   value="<?= e($user['country']) ?>"
                                   placeholder="Enter country"
                                   required>

                        </div>

                        <!-- MOBILE -->
                        <div class="form-group">

                            <label>Mobile Number</label>

                            <input type="tel"
                                   name="mobile"
                                   value="<?= e($user['mobile']) ?>"
                                   placeholder="Enter mobile number"
                                   required>

                        </div>

                    </div>

                    <!-- UPDATE BUTTON -->
                    <div class="profile-actions">

                        <button type="submit" class="update-btn">

                            <i class="fa fa-save"></i>

                            Update Profile

                        </button>

                    </div>

                </form>

            </div>

        </main>

    </div>

    <!-- FOOTER -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
