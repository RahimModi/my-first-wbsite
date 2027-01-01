
<?php

session_start();

$base_url = '/sglasses';
$page_title = 'My Orders - Sglass';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: " . $base_url . "/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// HELPER FUNCTIONS
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatPrice($amount) {
    return '$' . number_format((float) $amount, 2);
}

function getOrderStatusClass($status) {
    $status = strtolower(trim($status));

    $classes = [
        'delivered' => 'delivered',
        'shipped' => 'shipped',
        'confirmed' => 'confirmed',
        'cancelled' => 'cancelled',
        'processing' => 'processing',
        'pending' => 'pending'
    ];

    return $classes[$status] ?? 'pending';
}

function canCancelOrder($status) {
    return in_array(
        strtolower(trim($status)),
        ['pending', 'confirmed', 'processing'],
        true
    );
}

// FETCH ORDERS
$order_stmt = $conn->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$order_stmt->execute([$user_id]);
$orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

// FETCH ORDER ITEMS
$item_stmt = $conn->prepare("
    SELECT *
    FROM order_items
    WHERE order_id = ?
    ORDER BY id ASC
");

foreach ($orders as $key => $order) {
    $item_stmt->execute([(int) $order['id']]);
    $orders[$key]['items'] = $item_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ORDER STATISTICS
$total_orders = count($orders);
$processing_orders = 0;
$delivered_orders = 0;
$cancelled_orders = 0;

foreach ($orders as $order) {

    $status = strtolower(trim($order['order_status'] ?? 'pending'));

    if (in_array($status, ['pending', 'confirmed', 'processing', 'shipped'], true)) {
        $processing_orders++;
    }

    if ($status === 'delivered') {
        $delivered_orders++;
    }

    if ($status === 'cancelled') {
        $cancelled_orders++;
    }
}

// CANCELLATION MESSAGE
$order_message = $_SESSION['order_message'] ?? null;
unset($_SESSION['order_message']);

// HEADER
require_once __DIR__ . '/includes/header.php';

?>

<!-- FONT AWESOME ICONS -->
<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<!-- PAGE CSS -->
<link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css?v=9">

<div class="account-layout my-orders-page">

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="dashboard-content">

        <div class="orders-container">

            <!-- PAGE HEADER -->
            <div class="orders-topbar">

                <div>
                    <span class="orders-small-heading">MY ACCOUNT</span>
                    <h1>My Orders</h1>
                    <p>Track your purchases and manage your orders.</p>
                </div>

                <a href="<?= $base_url ?>/index.php" class="orders-shop-btn">
                    <i class="fa fa-shopping-bag"></i>
                    Continue Shopping
                </a>

            </div>

            <!-- CANCELLATION MESSAGE -->
            <?php if (!empty($order_message)): ?>

                <div class="order-alert <?= e($order_message['type'] ?? 'error') ?>">

                    <i class="fa <?= ($order_message['type'] ?? '') === 'success'
                        ? 'fa-check-circle'
                        : 'fa-exclamation-circle' ?>"></i>

                    <?= e($order_message['text'] ?? '') ?>

                </div>

            <?php endif; ?>

            <!-- STATISTICS -->
            <div class="orders-stats">

                <div class="order-stat-card">
                    <div class="order-stat-icon total">
                        <i class="fa fa-shopping-bag"></i>
                    </div>
                    <div>
                        <span>Total Orders</span>
                        <h2><?= $total_orders ?></h2>
                    </div>
                </div>

                <div class="order-stat-card">
                    <div class="order-stat-icon processing">
                        <i class="fa fa-clock-o"></i>
                    </div>
                    <div>
                        <span>In Progress</span>
                        <h2><?= $processing_orders ?></h2>
                    </div>
                </div>

                <div class="order-stat-card">
                    <div class="order-stat-icon delivered">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <div>
                        <span>Delivered</span>
                        <h2><?= $delivered_orders ?></h2>
                    </div>
                </div>

                <div class="order-stat-card">
                    <div class="order-stat-icon cancelled">
                        <i class="fa fa-times-circle"></i>
                    </div>
                    <div>
                        <span>Cancelled</span>
                        <h2><?= $cancelled_orders ?></h2>
                    </div>
                </div>

            </div>

            <!-- ORDER HEADING -->
            <div class="orders-section-heading">

                <div>
                    <h2>Your Purchases</h2>
                    <p>All your current and previous orders.</p>
                </div>

                <span class="orders-count">
                    <?= $total_orders ?> Orders
                </span>

            </div>

            <!-- ORDER LIST -->
            <?php if (!empty($orders)): ?>

                <div class="orders-list">

                    <?php foreach ($orders as $order): ?>

                        <?php

                        $status = strtolower(trim($order['order_status'] ?? 'pending'));

                        $status_class = getOrderStatusClass($status);

                        $items = $order['items'];

                        $item_count = 0;

                        foreach ($items as $item) {
                            $item_count += (int) $item['quantity'];
                        }

                        $can_cancel = canCancelOrder($status);

                        ?>

                        <article class="new-order-card">

                            <!-- ORDER HEADER -->
                            <div class="new-order-header">

                                <div class="new-order-id">
                                    <span>ORDER ID</span>
                                    <h3>#<?= (int) $order['id'] ?></h3>
                                </div>

                                <div class="new-order-date">
                                    <span>ORDER PLACED</span>
                                    <p>
                                        <?= !empty($order['created_at'])
                                            ? date('d M Y', strtotime($order['created_at']))
                                            : 'N/A' ?>
                                    </p>
                                </div>

                                <div class="new-order-status">
                                    <span class="new-status <?= e($status_class) ?>">
                                        <i class="fa fa-circle"></i>
                                        <?= e(ucwords($status)) ?>
                                    </span>
                                </div>

                            </div>

                            <!-- PRODUCTS -->
                            <div class="new-order-products">

                                <?php if (!empty($items)): ?>

                                    <?php foreach ($items as $item): ?>

                                        <div class="new-order-product">

                                            <div class="new-product-image">

                                                <img
                                                    src="<?= $base_url ?>/assets/images/g-<?= (int) $item['product_id'] ?>.jpg"
                                                    alt="<?= e($item['product_name']) ?>"
                                                    onerror="this.onerror=null;this.src='<?= $base_url ?>/assets/images/no-image.jpg';"
                                                >

                                            </div>

                                            <div class="new-product-info">

                                                <h3><?= e($item['product_name']) ?></h3>

                                                <p>
                                                    Quantity:
                                                    <?= (int) $item['quantity'] ?>
                                                </p>

                                                <span>
                                                    Unit Price:
                                                    <?= formatPrice($item['price']) ?>
                                                </span>

                                            </div>

                                            <div class="new-product-price">

                                                <span>Subtotal</span>

                                                <strong>
                                                    <?= formatPrice($item['subtotal']) ?>
                                                </strong>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <p class="no-order-items">
                                        Product details are not available.
                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- ORDER FOOTER -->
                            <div class="new-order-footer">

                                <div class="new-order-info">

                                    <div>
                                        <i class="fa fa-cube"></i>
                                        <?= $item_count ?> Items
                                    </div>

                                    <div>
                                        <i class="fa fa-credit-card"></i>
                                        <?= e($order['payment_method'] ?? 'COD') ?>
                                    </div>

                                    <div>
                                        <i class="fa fa-money"></i>
                                        Payment:
                                        <?= e($order['payment_status'] ?? 'Pending') ?>
                                    </div>

                                </div>

                                <div class="new-order-total">

                                    <div>
                                        <span>Order Total</span>
                                        <h2>
                                            <?= formatPrice($order['total_amount']) ?>
                                        </h2>
                                    </div>

                                </div>

                            </div>

                            <!-- ACTION BUTTONS -->
                            <div class="order-actions">

                                <a
                                    href="<?= $base_url ?>/track_order.php?order_id=<?= (int) $order['id'] ?>"
                                    class="order-track-btn">

                                    <i class="fa fa-map-marker"></i>
                                    Track Order

                                </a>

                                <?php if ($can_cancel): ?>

                                    <form
                                        action="<?= $base_url ?>/cancel_order.php"
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to cancel this order?');">

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int) $order['id'] ?>">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>">

                                        <button
                                            type="submit"
                                            class="order-cancel-btn">

                                            <i class="fa fa-times-circle"></i>
                                            Cancel Order

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                            <!-- ORDER DETAILS -->
                            <details class="order-details">

                                <summary>
                                    <span>View Order Details</span>
                                    <i class="fa fa-chevron-down"></i>
                                </summary>

                                <div class="order-details-content">

                                    <h4>Delivery Information</h4>

                                    <div class="delivery-details-grid">

                                        <div>
                                            <span>Customer Name</span>
                                            <strong><?= e($order['full_name'] ?? '') ?></strong>
                                        </div>

                                        <div>
                                            <span>Email Address</span>
                                            <strong><?= e($order['email'] ?? '') ?></strong>
                                        </div>

                                        <div>
                                            <span>Phone Number</span>
                                            <strong><?= e($order['phone'] ?? '') ?></strong>
                                        </div>

                                        <div>
                                            <span>City</span>
                                            <strong><?= e($order['city'] ?? '') ?></strong>
                                        </div>

                                        <div>
                                            <span>State</span>
                                            <strong><?= e($order['state'] ?? '') ?></strong>
                                        </div>

                                        <div>
                                            <span>Pincode</span>
                                            <strong><?= e($order['pincode'] ?? '') ?></strong>
                                        </div>

                                    </div>

                                    <div class="delivery-address">
                                        <span>Delivery Address</span>
                                        <strong><?= e($order['address'] ?? '') ?></strong>
                                    </div>

                                </div>

                            </details>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- EMPTY ORDERS -->
                <div class="new-empty-orders">

                    <div class="empty-order-icon">
                        <i class="fa fa-shopping-bag"></i>
                    </div>

                    <h2>No Orders Yet!</h2>

                    <p>
                        You haven't placed any orders yet.
                        Discover our collection and find glasses
                        that match your style.
                    </p>

                    <a href="<?= $base_url ?>/index.php">
                        Explore Collection
                        <i class="fa fa-arrow-right"></i>
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
