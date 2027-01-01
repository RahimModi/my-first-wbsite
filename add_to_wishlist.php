
<?php

session_start();

require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

    // Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /sglasses/index.php");
    exit;
}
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
        'message' => 'Invalid request.'
    ]);

    exit;
}

// GET PRODUCT ID
$product_id = (int)($_POST['product_id'] ?? 0);

// CHECK VALID PRODUCT (8 PRODUCTS)
if ($product_id < 1 || $product_id > 8) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid product.'
    ]);

    exit;
}

$user_id = (int)$_SESSION['user_id'];

try {

    // CHECK WHETHER PRODUCT IS ALREADY IN WISHLIST
    $stmt = $conn->prepare(
        "SELECT id FROM wishlist
         WHERE user_id = ? AND product_id = ?"
    );

    $stmt->execute([$user_id, $product_id]);

    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {

        // REMOVE PRODUCT
        $stmt = $conn->prepare(
            "DELETE FROM wishlist
             WHERE user_id = ? AND product_id = ?"
        );

        $stmt->execute([$user_id, $product_id]);

        echo json_encode([
            'success' => true,
            'action' => 'removed',
            'is_wishlisted' => false,
            'message' => 'Removed from wishlist.'
        ]);

    } else {

        // ADD PRODUCT
        $stmt = $conn->prepare(
            "INSERT INTO wishlist (user_id, product_id)
             VALUES (?, ?)"
        );

        $stmt->execute([$user_id, $product_id]);

        echo json_encode([
            'success' => true,
            'action' => 'added',
            'is_wishlisted' => true,
            'message' => 'Added to wishlist!'
        ]);

    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to update wishlist.'
    ]);

}

exit;

?>
