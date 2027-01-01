
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$success = "";
$error = "";

// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// GET USER DETAILS
$stmt = $conn->prepare(
    "SELECT id, name, email, address, city, pincode, country, mobile, profile_image
     FROM users
     WHERE id = ?"
);

$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User account not found.");
}

// CREATE CSRF TOKEN
if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// UPDATE PROFILE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['profile_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');

        $profileImage = $user['profile_image'];
        $newImagePath = null;

        if (
            empty($name) ||
            empty($address) ||
            empty($city) ||
            empty($pincode) ||
            empty($country) ||
            empty($mobile)
        ) {
            $error = "Please fill in all fields.";
        }

        // HANDLE PROFILE IMAGE
        if (!$error && isset($_FILES['profile_image']) &&
            $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
                $error = "Image upload failed. Please try again.";
            } elseif ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
                $error = "Image size must be less than 2 MB.";
            } else {

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($_FILES['profile_image']['tmp_name']);

                if (!isset($allowedTypes[$mimeType])) {
                    $error = "Only JPG, PNG and WEBP images are allowed.";
                } else {

                    $uploadDirectory = __DIR__ . '/uploads/profile/';

                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)
                    ) {
                        $error = "Unable to create the image upload folder.";
                    } else {

                        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

                        $destination = $uploadDirectory . $fileName;

                        if (move_uploaded_file(
                            $_FILES['profile_image']['tmp_name'],
                            $destination
                        )) {
                            $newImagePath = 'uploads/profile/' . $fileName;
                            $profileImage = $newImagePath;
                        } else {
                            $error = "Unable to save the profile picture.";
                        }
                    }
                }
            }
        }

        // SAVE PROFILE DETAILS
        if (!$error) {

            try {

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET name = ?,
                         address = ?,
                         city = ?,
                         pincode = ?,
                         country = ?,
                         mobile = ?,
                         profile_image = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $name,
                    $address,
                    $city,
                    $pincode,
                    $country,
                    $mobile,
                    $profileImage,
                    $user_id
                ]);

                $_SESSION['user_name'] = $name;

                $success = "Profile updated successfully!";

                // Refresh user details
                $stmt = $conn->prepare(
                    "SELECT id, name, email, address, city, pincode, country, mobile, profile_image
                     FROM users
                     WHERE id = ?"
                );

                $stmt->execute([$user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

            } catch (PDOException $e) {

                if ($newImagePath && is_file(__DIR__ . '/' . $newImagePath)) {
                    unlink(__DIR__ . '/' . $newImagePath);
                }

                $error = "Unable to update profile. Please try again.";
            }
        }
    }
}

// PROFILE IMAGE
$profileImageUrl = !empty($user['profile_image'])
    ? $base_url . '/' . e($user['profile_image'])
    : $base_url . '/assets/images/no-image.jpg';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Sglass</title>

    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/css/style.css?v=10">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

</head>

<body class="account-page">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="account-layout">

        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="profile-content">

            <h1>My Profile</h1>

            <p class="profile-subtitle">
                Manage your personal information and account details.
            </p>

            <?php if ($success): ?>
                <div class="success-message">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            

               

                <form method="POST"
                      action=""
                      enctype="multipart/form-data">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['profile_csrf']) ?>">

                    <!-- PROFILE PICTURE -->
                    <div class="profile-picture-section">

                        <img
                            src="<?= $profileImageUrl ?>"
                            alt="Profile Picture"
                            class="profile-picture"
                            id="profilePreview"
                        >

                        <div class="profile-picture-info">

                            <h3>Profile Picture</h3>

                            <p>Choose a JPG, PNG or WEBP image (maximum 2 MB).</p>

                            <label for="profile_image" class="choose-image-btn">
                                <i class="fa fa-camera"></i>
                                Choose Photo
                            </label>

                            <input
                                type="file"
                                name="profile_image"
                                id="profile_image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                hidden
                            >

                        </div>

                    </div>

                    <div class="profile-form">

                        <div class="form-group">
                            <label>Username</label>
                            <input type="text"
                                   name="name"
                                   value="<?= e($user['name']) ?>"
                                   placeholder="Enter your username"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Email ID</label>
                            <input type="email"
                                   value="<?= e($user['email']) ?>"
                                   readonly>
                            <small>Email cannot be changed here.</small>
                        </div>

                        <div class="form-group full-width">
                            <label>Address</label>
                            <textarea name="address"
                                      placeholder="Enter your address"
                                      required><?= e($user['address']) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>City</label>
                            <input type="text"
                                   name="city"
                                   value="<?= e($user['city']) ?>"
                                   placeholder="Enter city"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text"
                                   name="pincode"
                                   value="<?= e($user['pincode']) ?>"
                                   placeholder="Enter pincode"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Country</label>
                            <input type="text"
                                   name="country"
                                   value="<?= e($user['country']) ?>"
                                   placeholder="Enter country"
                                   required>
                        </div>

                        <div class="form-group">
                            <label>Mobile Number</label>
                            <input type="tel"
                                   name="mobile"
                                   value="<?= e($user['mobile']) ?>"
                                   placeholder="Enter mobile number"
                                   required>
                        </div>

                    </div>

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

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        const imageInput = document.getElementById('profile_image');
        const preview = document.getElementById('profilePreview');

        imageInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                preview.src = URL.createObjectURL(this.files[0]);
            }
        });
    </script>

</body>
</html>
