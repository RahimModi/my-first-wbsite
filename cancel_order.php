
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: {$base_url}/login.php");
    exit;
}

// ALLOW POST REQUEST ONLY
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: {$base_url}/my_orders.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;

// CSRF TOKEN VALIDATION
$submitted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['csrf_token'] ?? '';

if (
    empty($submitted_token) ||
    empty($session_token) ||
    !hash_equals($session_token, $submitted_token)
) {
    $_SESSION['order_message'] = [
        'type' => 'error',
        'text' => 'Security verification failed. Please try again.'
    ];

    header("Location: {$base_url}/my_orders.php");
    exit;
}

// VALIDATE ORDER ID
if ($order_id <= 0) {
    $_SESSION['order_message'] = [
        'type' => 'error',
        'text' => 'Invalid order.'
    ];

    header("Location: {$base_url}/my_orders.php");
    exit;
}

try {

    // START TRANSACTION
    $conn->beginTransaction();

    // FETCH AND LOCK CUSTOMER ORDER
    $stmt = $conn->prepare("
        SELECT id, order_status, payment_status
        FROM orders
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([
        $order_id,
        $user_id
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    // CHECK ORDER EXISTS
    if (!$order) {
        $conn->rollBack();

        $_SESSION['order_message'] = [
            'type' => 'error',
            'text' => 'Order not found.'
        ];

        header("Location: {$base_url}/my_orders.php");
        exit;
    }

    // CHECK CURRENT ORDER STATUS
    $current_status = strtolower(trim($order['order_status'] ?? ''));

    // ONLY THESE ORDERS CAN BE CANCELLED
    $allowed_statuses = [
        'pending',
        'confirmed',
        'processing'
    ];

    if (!in_array($current_status, $allowed_statuses, true)) {

        $conn->rollBack();

        $_SESSION['order_message'] = [
            'type' => 'error',
            'text' => 'This order can no longer be cancelled.'
        ];

        header("Location: {$base_url}/my_orders.php");
        exit;
    }

    // CANCEL ORDER
    $update = $conn->prepare("
        UPDATE orders
        SET
            order_status = 'Cancelled',
            cancellation_reason = ?,
            cancelled_at = NOW()
        WHERE id = ? AND user_id = ?
    ");

    $reason = 'Cancelled by customer';

    $update->execute([
        $reason,
        $order_id,
        $user_id
    ]);

    // COMMIT TRANSACTION
    $conn->commit();

    // SUCCESS MESSAGE
    $_SESSION['order_message'] = [
        'type' => 'success',
        'text' => 'Your order has been cancelled successfully.'
    ];

} catch (Throwable $e) {

    // ROLLBACK IF SOMETHING GOES WRONG
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('Order cancellation error: ' . $e->getMessage());

    $_SESSION['order_message'] = [
        'type' => 'error',
        'text' => 'Something went wrong. Please try again.'
    ];
}

// REDIRECT TO MY ORDERS
header("Location: {$base_url}/my_orders.php");
exit;
