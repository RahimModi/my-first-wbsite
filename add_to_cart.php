
<?php

session_start();

require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        'success' => false,
        'login_required' => true,
        'message' => 'Please login first.'
    ]);

    exit;
}

// CHECK POST REQUEST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode([
        'success' => false,
        'login_required' => false,
        'message' => 'Invalid request.'
    ]);

    exit;
}

// GET PRODUCT ID
$product_id = (int)($_POST['product_id'] ?? 0);

// DEFINE PRODUCTS
$products = [];

for ($i = 1; $i <= 8; $i++) {

    $products[$i] = [
        'name' => 'Glasses ' . $i,
        'price' => 50.00
    ];

}

// CHECK PRODUCT
if (!isset($products[$product_id])) {

    echo json_encode([
        'success' => false,
        'login_required' => false,
        'message' => 'Invalid product.'
    ]);

    exit;
}

$product = $products[$product_id];

try {

    // ADD NEW PRODUCT OR INCREASE EXISTING QUANTITY
    $sql = "INSERT INTO cart_items
            (user_id, product_id, product_name, price, quantity, subtotal)
            VALUES (?, ?, ?, ?, 1, ?)

            ON DUPLICATE KEY UPDATE

            quantity = quantity + 1,
            subtotal = price * quantity";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $_SESSION['user_id'],
        $product_id,
        $product['name'],
        $product['price'],
        $product['price']
    ]);

    // GET UPDATED CART COUNT
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(quantity), 0)
         FROM cart_items
         WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $cart_count = (int)$stmt->fetchColumn();

    // SEND SUCCESS RESPONSE
    echo json_encode([
        'success' => true,
        'login_required' => false,
        'cart_count' => $cart_count,
        'message' => 'Product added successfully!'
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'login_required' => false,
        'message' => 'Unable to add product to cart. Please try again.'
    ]);

}

exit;

?>
