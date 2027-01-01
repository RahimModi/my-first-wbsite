
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

?>

<aside class="account-sidebar">

    <!-- USER INFORMATION -->
    <div class="sidebar-user">
        <i class="fa fa-user-circle"></i>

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
