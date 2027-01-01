
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cart quantity
$cart_count = 0;

if (isset($_SESSION['user_id'])) {

    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(quantity), 0)
         FROM cart_items
         WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $cart_count = (int)$stmt->fetchColumn();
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

        <!-- USERNAME -->
        <span class="user-name">
            Welcome,
            <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
        </span>

        <!-- DASHBOARD ICON -->
        <a href="<?= $base_url ?>/dashboard.php"
           class="dashboard-icon"
           title="My Dashboard"
           aria-label="My Dashboard">

            <i class="fa fa-user-circle"></i>


        </a>

        <!-- LOGOUT -->
        <a href="<?= $base_url ?>/logout.php">
            LOGOUT
        </a>

    <?php else: ?>

        <!-- DASHBOARD ICON -->
        <a href="<?= $base_url ?>/dashboard.php"
           class="dashboard-icon"
           title="My Dashboard"
           aria-label="My Dashboard">

            <i class="fa fa-user-circle"></i>

        </a>

        <!-- LOGIN -->
        <a href="<?= $base_url ?>/login.php">
            LOGIN
        </a>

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
