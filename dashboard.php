
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$page_title = "My Dashboard - Sglass";

// Get cart count
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(quantity), 0)
     FROM cart_items
     WHERE user_id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$cart_count = (int)$stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($page_title) ?></title>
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

        <!-- MAIN CONTENT -->
        <main class="dashboard-content">

            <h1>My Dashboard</h1>

            <p class="welcome-text">
                Welcome back,
                <strong>
                    <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
                </strong>
            </p>

            <div class="dashboard-cards">

                <!-- PROFILE CARD -->
                <a href="<?= $base_url ?>/profile.php"
                   class="dashboard-card">

                    <i class="fa fa-user-circle"></i>

                    <h3>My Profile</h3>

                    <p>View and update your personal information.</p>

                    <span>Manage Profile →</span>

                </a>

                <!-- CART CARD -->
                <a href="<?= $base_url ?>/cart.php"
                   class="dashboard-card">

                    <i class="fa fa-shopping-cart"></i>

                    <h3>My Cart</h3>

                    <p>View and manage your selected products.</p>

                    <span>View Cart →</span>

                    <small>
                        <?= $cart_count ?> items in your cart
                    </small>

                </a>
                <a href="<?= $base_url ?>/wishlist.php"
                   class="dashboard-card">

                    <i class="fa fa-heart"></i>

                    <h3>My wishlist</h3>

                    <p>View and manage your selected products.</p>

                    <span>view your wishlist →</span>

                    
                </a>
                

                <!-- MY ORDERS CARD -->
        <a href="<?= $base_url ?>/my_orders.php"
             class="dashboard-card">

             <i class="fa fa-shopping-bag"></i>

             <h3>My Orders</h3>

            <p>View and track your placed orders.</p>

            <span>View Orders →</span>

        </a>
                <a href="<?= $base_url ?>/change_password.php"
                   class="dashboard-card">

                    <i class="fa fa-lock"></i>

                    <h3>change password</h3>

                    <p>you can change passwrd.</p>

                    <span>change password→</span>

                    

                </a>
            </div>

        </main>

    </div>

    <!-- FOOTER -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
