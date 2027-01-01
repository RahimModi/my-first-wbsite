
<?php
session_start();

$base_url = '/sglasses';
$page_title = 'Track Order - Sglass';

require_once __DIR__ . '/config/database.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: {$base_url}/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if ($order_id <= 0) {
    header("Location: {$base_url}/my_orders.php");
    exit;
}

// Fetch only this customer's order
$stmt = $conn->prepare("
    SELECT *
    FROM orders
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: {$base_url}/my_orders.php");
    exit;
}

// Fetch order items
$item_stmt = $conn->prepare("
    SELECT *
    FROM order_items
    WHERE order_id = ?
");
$item_stmt->execute([$order_id]);
$items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

$status = strtolower(trim($order['order_status'] ?? 'pending'));

$steps = [
    'pending' => 'Order Placed',
    'confirmed' => 'Order Confirmed',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered'
];

$status_order = array_keys($steps);
$current_index = array_search($status, $status_order, true);

if ($current_index === false) {
    $current_index = 0;
}

// HELPER FUNCTIONS
function trackDate($date) {
    if (empty($date)) {
        return 'Waiting for update';
    }

    return date('d M Y, h:i A', strtotime($date));
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// FORMAT PRICE IN DOLLARS
function formatPrice($amount) {
    return '$' . number_format((float) $amount, 2);
}

include __DIR__ . '/includes/header.php';
?>

<div class="track-page">

    <div class="track-heading">
        <div>
            <p class="track-subtitle">YOUR PURCHASE</p>
            <h1>Track Your Order</h1>
            <p>Follow the progress of your Sglass order.</p>
        </div>

        <a href="<?= $base_url ?>/my_orders.php" class="track-back-btn">
            &larr; Back to Orders
        </a>
    </div>

    <div class="track-order-card">

        <div class="track-order-top">
            <div>
                <span class="track-label">ORDER NUMBER</span>
                <h2>#<?= (int) $order['id'] ?></h2>
            </div>

            <span class="track-status">
                <?= h(ucwords($status)) ?>
            </span>
        </div>

        <div class="track-divider"></div>

        <?php if ($status === 'cancelled'): ?>

            <div class="track-cancelled">
                <div class="track-cancel-icon">!</div>
                <h2>Order Cancelled</h2>
                <p>This order has been cancelled.</p>

                <?php if (!empty($order['cancelled_at'])): ?>
                    <small>
                        Cancelled on:
                        <?= h(trackDate($order['cancelled_at'])) ?>
                    </small>
                <?php endif; ?>

                <?php if (!empty($order['cancellation_reason'])): ?>
                    <p class="track-reason">
                        Reason: <?= h($order['cancellation_reason']) ?>
                    </p>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="track-timeline">

                <?php foreach ($steps as $key => $label): ?>

                    <?php
                    $step_index = array_search($key, $status_order, true);
                    $completed = $step_index <= $current_index;
                    $active = $step_index === $current_index;

                    $date = '';

                    if ($key === 'pending') {
                        $date = $order['created_at'] ?? '';
                    } elseif ($key === 'shipped') {
                        $date = $order['shipped_at'] ?? '';
                    } elseif ($key === 'delivered') {
                        $date = $order['delivered_at'] ?? '';
                    }
                    ?>

                    <div class="track-step <?= $completed ? 'completed' : '' ?> <?= $active ? 'active' : '' ?>">

                        <div class="track-step-marker">
                            <?= $completed ? '&#10003;' : '' ?>
                        </div>

                        <div class="track-step-content">
                            <h3><?= h($label) ?></h3>

                            <?php if (!empty($date)): ?>
                                <p><?= h(trackDate($date)) ?></p>
                            <?php elseif ($active): ?>
                                <p>Current order status</p>
                            <?php else: ?>
                                <p>Not completed yet</p>
                            <?php endif; ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <?php if (!empty($order['tracking_number'])): ?>
            <div class="track-number-box">
                <span>TRACKING NUMBER</span>
                <strong><?= h($order['tracking_number']) ?></strong>
            </div>
        <?php endif; ?>

    </div>

    <div class="track-details-grid">

        <!-- DELIVERY ADDRESS -->
        <div class="track-detail-card">
            <h3>Delivery Address</h3>

            <p><strong><?= h($order['full_name']) ?></strong></p>
            <p><?= h($order['address']) ?></p>

            <p>
                <?= h($order['city']) ?>,
                <?= h($order['state']) ?> -
                <?= h($order['pincode']) ?>
            </p>

            <p><?= h($order['country'] ?? 'India') ?></p>
            <p>Phone: <?= h($order['phone']) ?></p>
        </div>

        <!-- PAYMENT DETAILS -->
        <div class="track-detail-card">
            <h3>Payment Details</h3>

            <p>
                Payment Method:
                <strong><?= h($order['payment_method']) ?></strong>
            </p>

            <p>
                Payment Status:
                <strong><?= h($order['payment_status']) ?></strong>
            </p>

            <p class="track-total">
                Total: <?= formatPrice($order['total_amount']) ?>
            </p>

            <p>
                Order Date:
                <?= h(trackDate($order['created_at'])) ?>
            </p>
        </div>

    </div>

    <!-- ORDER PRODUCTS -->
    <div class="track-detail-card track-products">

        <h3>Items in This Order</h3>

        <?php if (!empty($items)): ?>

            <?php foreach ($items as $item): ?>

                <div class="track-product-row">

                    <div>
                        <strong><?= h($item['product_name']) ?></strong>
                        <p>Quantity: <?= (int) $item['quantity'] ?></p>
                    </div>

                    <strong>
                        <?= formatPrice($item['subtotal']) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Product details are not available.</p>

        <?php endif; ?>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
