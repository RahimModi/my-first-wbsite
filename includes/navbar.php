
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CART QUANTITY
$cart_count = 0;

if (isset($_SESSION['user_id'])) {

    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(quantity), 0)
         FROM cart_items
         WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $cart_count = (int) $stmt->fetchColumn();
}

// PROFILE IMAGE
$navbarImage = null;

if (isset($_SESSION['user_id'])) {

    $stmt = $conn->prepare(
        "SELECT profile_image FROM users WHERE id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!empty($profile['profile_image'])) {
        $navbarImage = $base_url . '/' .
            htmlspecialchars($profile['profile_image'], ENT_QUOTES, 'UTF-8');
    }
}

?>

<nav class="nav-links" aria-label="Main navigation">

    <a href="<?= $base_url ?>/index.php#home">HOME</a>
    <a href="<?= $base_url ?>/index.php#about">ABOUT</a>
    <a href="<?= $base_url ?>/index.php#shop">SHOP</a>
    <a href="<?= $base_url ?>/index.php#glasses">GLASSES</a>
    <a href="<?= $base_url ?>/index.php#contact">CONTACT US</a>

</nav>

<div class="icon-links">

    <?php if (isset($_SESSION['user_id'])): ?>

        <span class="user-name">
            Welcome,
            <?= htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>
        </span>

        <!-- PROFILE PICTURE -->
        <a href="<?= $base_url ?>/profile.php"
           class="navbar-profile-link"
           title="My Profile">

            <?php if ($navbarImage): ?>

                <img src="<?= $navbarImage ?>"
                     class="navbar-profile-image"
                     alt="My Profile">

            <?php else: ?>

                <i class="fa fa-user-circle navbar-default-user"></i>

            <?php endif; ?>

        </a>

        <a href="<?= $base_url ?>/logout.php">LOGOUT</a>

    <?php else: ?>

        <a href="<?= $base_url ?>/login.php"
           class="dashboard-icon"
           title="Login">

            <i class="fa fa-user-circle"></i>

        </a>

        <a href="<?= $base_url ?>/login.php">LOGIN</a>

    <?php endif; ?>

    <!-- SEARCH ICON -->
    <a href="#search" aria-label="Search">
        <img src="<?= $base_url ?>/assets/images/search.icon.jpg"
             class="icon-img"
             alt="Search Icon">
    </a>

    <!-- SHOPPING CART -->
    <a href="<?= $base_url ?>/cart.php"
       class="shopping-bag-link"
       aria-label="Shopping bag">

        <img src="<?= $base_url ?>/assets/images/shopping-bag.jpg"
             class="icon-img"
             alt="Shopping Bag">

        <span id="cart-count" class="cart-count">
            <?= (int)$cart_count ?>
        </span>

    </a>

</div>
