
<?php

require_once __DIR__ . '/config/database.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($name) || empty($email) || empty($password)) {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Enter a valid email address.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $error = "This email is already registered.";

        } else {

            // Hash password before saving
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert new user
            $sql = "INSERT INTO users (name, email, password)
                    VALUES (?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt->execute([$name, $email, $hashedPassword])) {

                $success = "Account created successfully! You can login now.";

            } else {

                $error = "Registration failed.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - Sglasses</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>


<body>

    <h2>Create Account</h2>

    <p style="color:red;">
        <?php echo htmlspecialchars($error); ?>
    </p>

    <p style="color:green;">
        <?php echo htmlspecialchars($success); ?>
    </p>

    <form method="POST" action="">

        <label>Full Name:</label><br>
        <input type="text" name="name" required>
        <br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required>
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login Here</a>
    </p>

</body>
</html>
<?php include __DIR__ . '/includes/header.php'; ?>
