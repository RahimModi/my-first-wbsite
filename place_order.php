
<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';

function sendResponse($success, $message, $order_id = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'order_id' => $order_id
    ]);
    exit;
}

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Please log in to continue.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request.');
}

$user_id = (int) $_SESSION['user_id'];

// CHECK CSRF TOKEN
if (
    !isset($_POST['csrf_token'], $_SESSION['checkout_token']) ||
    !hash_equals($_SESSION['checkout_token'], $_POST['csrf_token'])
) {
    sendResponse(false, 'Session expired. Please refresh checkout.');
}

// GET FORM DATA
$full_name = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$address   = trim($_POST['address'] ?? '');
$city      = trim($_POST['city'] ?? '');
$state     = trim($_POST['state'] ?? '');
$pincode   = trim($_POST['pincode'] ?? '');
$country   = 'India';

if (
    $full_name === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^[0-9]{10}$/', $phone) ||
    $address === '' ||
    $city === '' ||
    $state === '' ||
    !preg_match('/^[0-9]{6}$/', $pincode) ||
    ($_POST['payment_method'] ?? '') !== 'COD'
) {
    sendResponse(false, 'Please check your delivery details.');
}

try {

    $conn->beginTransaction();

    // FETCH CART
    $stmt = $conn->prepare("
        SELECT id, product_id, product_name, price, quantity
        FROM cart_items
        WHERE user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart_items)) {
        throw new Exception('Your cart is empty.');
    }

    // CALCULATE TOTAL
    $grand_total = 0;

    foreach ($cart_items as $item) {

        $price = (float)$item['price'];
        $quantity = (int)$item['quantity'];

        if ($price < 0 || $quantity < 1) {
            throw new Exception('Invalid cart item.');
        }

        $grand_total += $price * $quantity;
    }

    // INSERT ORDER
    $order_stmt = $conn->prepare("
        INSERT INTO orders (
            user_id,
            full_name,
            email,
            phone,
            address,
            city,
            state,
            pincode,
            country,
            total_amount,
            payment_method,
            payment_status,
            order_status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'COD', 'Pending', 'Pending')
    ");

    $order_stmt->execute([
        $user_id,
        $full_name,
        $email,
        $phone,
        $address,
        $city,
        $state,
        $pincode,
        $country,
        $grand_total
    ]);

    $order_id = (int)$conn->lastInsertId();

    // INSERT ORDER ITEMS
    $item_stmt = $conn->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            price,
            quantity,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($cart_items as $item) {

        $price = (float)$item['price'];
        $quantity = (int)$item['quantity'];
        $subtotal = $price * $quantity;

        $item_stmt->execute([
            $order_id,
            (int)$item['product_id'],
            $item['product_name'],
            $price,
            $quantity,
            $subtotal
        ]);
    }

    // CLEAR CART
    $delete_stmt = $conn->prepare("
        DELETE FROM cart_items
        WHERE user_id = ?
    ");

    $delete_stmt->execute([$user_id]);

    $conn->commit();

    // PREVENT REUSING THE SAME CHECKOUT TOKEN
    unset($_SESSION['checkout_token']);

    $_SESSION['last_order_id'] = $order_id;

    sendResponse(true, 'Your order has been placed successfully.', $order_id);

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log('Sglass order error: ' . $e->getMessage());

    sendResponse(
        false,
        'We could not place your order. Please try again.'
    );
}
