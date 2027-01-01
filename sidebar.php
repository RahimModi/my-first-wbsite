
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

$user_id = $_SESSION['user_id'] ?? 0;

$sidebarImage = null;

// Get user's profile picture
if ($user_id && isset($conn)) {

    $stmt = $conn->prepare(
        "SELECT profile_image FROM users WHERE id = ?"
    );

    $stmt->execute([$user_id]);

    $sidebarUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!empty($sidebarUser['profile_image'])) {
        $sidebarImage = $base_url . '/' .
            htmlspecialchars($sidebarUser['profile_image'], ENT_QUOTES, 'UTF-8');
    }
}

?>

<aside class="account-sidebar">

    <!-- USER INFORMATION -->
    <div class="sidebar-user">

        <?php if ($sidebarImage): ?>

            <img src="<?= $sidebarImage ?>"
                 alt="Profile Picture"
                 class="sidebar-profile-image">

        <?php else: ?>

            <i class="fa fa-user-circle sidebar-default-icon"></i>

        <?php endif; ?>

        <div>
            <h3>My Account</h3>

            <p>
                Welcome,
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

    </div>

    <!-- SIDEBAR MENU -->
    <div class="sidebar-menu">

        <a href="<?= $base_url ?>/dashboard.php"
           class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fa fa-dashboard"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?= $base_url ?>/profile.php"
           class="<?= $current_page === 'profile.php' ? 'active' : '' ?>">
            <i class="fa fa-user"></i>
            <span>My Profile</span>
        </a>

        <a href="<?= $base_url ?>/cart.php"
           class="<?= $current_page === 'cart.php' ? 'active' : '' ?>">
            <i class="fa fa-shopping-cart"></i>
            <span>My Cart</span>
        </a>

        <a href="<?= $base_url ?>/wishlist.php"
           class="<?= $current_page === 'wishlist.php' ? 'active' : '' ?>">
            <i class="fa fa-heart"></i>
            <span>My Wishlist</span>
        </a>

        <a href="<?= $base_url ?>/my_orders.php"
           class="<?= $current_page === 'my_orders.php' ? 'active' : '' ?>">
            <i class="fa fa-shopping-bag"></i>
            <span>My Orders</span>
        </a>

        <a href="<?= $base_url ?>/change_password.php"
           class="<?= $current_page === 'change_password.php' ? 'active' : '' ?>">
            <i class="fa fa-lock"></i>
            <span>Change Password</span>
        </a>

    </div>

    <!-- LOGOUT -->
    <div class="sidebar-logout">

        <a href="<?= $base_url ?>/logout.php">
            <i class="fa fa-sign-out"></i>
            <span>Logout</span>
        </a>

    </div>

</aside>
