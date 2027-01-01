
<?php

session_start();

$base_url = '/sglasses';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: " . $base_url . "/login.php");
    exit;
}

$page_title = "My Wishlist - Sglass";

$user_id = (int)$_SESSION['user_id'];

// DEFINE YOUR 8 PRODUCTS
$products = [];

for ($i = 1; $i <= 8; $i++) {
    $products[$i] = [
        'name' => 'Glasses ' . $i,
        'price' => 50.00,
        'image' => $base_url . '/assets/images/g-' . $i . '.jpg'
    ];
}

// REMOVE PRODUCT FROM WISHLIST
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['remove_wishlist'])
) {

    $product_id = (int)($_POST['product_id'] ?? 0);

    $stmt = $conn->prepare(
        "DELETE FROM wishlist
         WHERE user_id = ? AND product_id = ?"
    );

    $stmt->execute([$user_id, $product_id]);

    header("Location: " . $base_url . "/wishlist.php");
    exit;
}

// GET USER WISHLIST
$stmt = $conn->prepare(
    "SELECT product_id, created_at
     FROM wishlist
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$user_id]);

$wishlist_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// KEEP ONLY VALID PRODUCTS
$wishlist_products = [];

foreach ($wishlist_items as $item) {

    $product_id = (int)$item['product_id'];

    if (isset($products[$product_id])) {

        $wishlist_products[] = [
            'id' => $product_id,
            'name' => $products[$product_id]['name'],
            'price' => $products[$product_id]['price'],
            'image' => $products[$product_id]['image']
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($page_title) ?></title>

    <link rel="stylesheet"
          href="<?= $base_url ?>/assets/css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

</head>

<body class="account-page">

    <!-- HEADER -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- ACCOUNT LAYOUT -->
    <div class="account-layout">

        <!-- SIDEBAR -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="dashboard-content wishlist-content">

            <h1>
                <i class="fa fa-heart"></i>
                My Wishlist
            </h1>

            <p class="welcome-text">
                Your favourite glasses are saved here.
            </p>

            <?php if (count($wishlist_products) > 0): ?>

                <!-- WISHLIST PRODUCTS -->

                <div class="wishlist-grid">

                    <?php foreach ($wishlist_products as $product): ?>

                        <div class="wishlist-card">

                            <!-- PRODUCT IMAGE -->
                            <div class="wishlist-product-image">

                                <img
                                    src="<?= htmlspecialchars($product['image']) ?>"
                                    alt="<?= htmlspecialchars($product['name']) ?>"
                                >

                            </div>

                            <!-- PRODUCT DETAILS -->
                            <div class="wishlist-product-details">

                                <h3>
                                    <?= htmlspecialchars($product['name']) ?>
                                </h3>

                                <p class="wishlist-price">
                                    $<?= number_format($product['price'], 2) ?>
                                </p>

                                <!-- ADD TO CART -->
                                <form action="<?= $base_url ?>/add_to_cart.php"
                                      method="POST"
                                      class="wishlist-cart-form">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= $product['id'] ?>">

                                    <button type="submit"
                                            class="wishlist-cart-btn">

                                        <i class="fa fa-shopping-cart"></i>
                                        Add to Cart

                                    </button>

                                </form>

                                <!-- REMOVE FROM WISHLIST -->
                                <form action="<?= $base_url ?>/wishlist.php"
                                      method="POST">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= $product['id'] ?>">

                                    <button type="submit"
                                            name="remove_wishlist"
                                            class="wishlist-remove-btn">

                                        <i class="fa fa-trash"></i>
                                        Remove

                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- EMPTY WISHLIST -->

                <div class="empty-wishlist">

                    <i class="fa fa-heart-o"></i>

                    <h2>Your Wishlist is Empty!</h2>

                    <p>
                        You haven't added any glasses to your wishlist yet.
                    </p>

                </div>

            <?php endif; ?>


            <!-- CONTINUE SHOPPING BUTTON -->

            <div class="continue-shopping">

                <a href="<?= $base_url ?>/index.php#shop">

                    <i class="fa fa-arrow-left"></i>

                    Continue Shopping

                </a>

            </div>

        </main>

    </div>

    <!-- FOOTER -->
    <?php include __DIR__ . '/includes/footer.php'; ?>


    <!-- WISHLIST ADD TO CART JAVASCRIPT -->

    <script>
    document.addEventListener("DOMContentLoaded", function () {

        document.querySelectorAll(".wishlist-cart-form").forEach(function (form) {

            form.addEventListener("submit", async function (event) {

                event.preventDefault();

                const button = form.querySelector("button");
                button.disabled = true;

                try {

                    const response = await fetch(form.action, {
                        method: "POST",
                        body: new FormData(form)
                    });

                    const result = await response.json();

                    if (result.login_required) {
                        window.location.href = "/sglasses/login.php";
                        return;
                    }

                    if (!response.ok || !result.success) {
                        alert(result.message || "Unable to add product.");
                        return;
                    }

                    alert(result.message);

                    // UPDATE HEADER CART COUNT
                    const cartCount = document.getElementById("cart-count");

                    if (cartCount) {
                        cartCount.textContent = result.cart_count;

                        cartCount.style.display =
                            Number(result.cart_count) > 0 ? "flex" : "none";
                    }

                } catch (error) {

                    console.error("Cart Error:", error);
                    alert("Something went wrong. Please try again.");

                } finally {

                    button.disabled = false;

                }

            });

        });

    });
    </script>

</body>

</html>
