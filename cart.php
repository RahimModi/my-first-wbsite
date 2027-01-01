
<?php

session_start();

$base_url = '/sglasses';
$page_title = 'My Shopping Cart';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: {$base_url}/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// =====================================
// REMOVE PRODUCT
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_product'])) {

    $cart_id = (int) ($_POST['cart_id'] ?? 0);

    if ($cart_id > 0) {
        $stmt = $conn->prepare("
            DELETE FROM cart_items
            WHERE id = ? AND user_id = ?
        ");

        $stmt->execute([$cart_id, $user_id]);
    }

    header("Location: {$base_url}/cart.php");
    exit;
}

// =====================================
// UPDATE QUANTITY AJAX
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_quantity'])) {

    header('Content-Type: application/json; charset=utf-8');

    $cart_id = (int) ($_POST['cart_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if ($cart_id <= 0 || $quantity < 1 || $quantity > 99) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid quantity.'
        ]);
        exit;
    }

    try {

        // VERIFY CART ITEM BELONGS TO CUSTOMER
        $stmt = $conn->prepare("
            SELECT id
            FROM cart_items
            WHERE id = ? AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$cart_id, $user_id]);

        if (!$stmt->fetchColumn()) {
            throw new Exception('Cart item not found.');
        }

        // UPDATE QUANTITY AND SUBTOTAL
        $stmt = $conn->prepare("
            UPDATE cart_items
            SET quantity = ?, subtotal = price * ?
            WHERE id = ? AND user_id = ?
        ");

        $stmt->execute([
            $quantity,
            $quantity,
            $cart_id,
            $user_id
        ]);

        // FETCH UPDATED CART
        $stmt = $conn->prepare("
            SELECT *
            FROM cart_items
            WHERE user_id = ?
        ");

        $stmt->execute([$user_id]);

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grand_total = 0;
        $cart_count = 0;

        foreach ($items as $item) {
            $grand_total += (float) $item['subtotal'];
            $cart_count += (int) $item['quantity'];
        }

        // FETCH UPDATED SUBTOTAL
        $stmt = $conn->prepare("
            SELECT subtotal
            FROM cart_items
            WHERE id = ? AND user_id = ?
        ");

        $stmt->execute([$cart_id, $user_id]);

        $subtotal = $stmt->fetchColumn();

        if ($subtotal === false) {
            throw new Exception('Unable to calculate subtotal.');
        }

        echo json_encode([
            'success' => true,
            'quantity' => $quantity,
            'cart_id' => $cart_id,
            'subtotal' => number_format((float) $subtotal, 2, '.', ''),
            'grand_total' => number_format($grand_total, 2, '.', ''),
            'total_products' => count($items),
            'cart_count' => $cart_count
        ]);

    } catch (Throwable $e) {

        error_log('Cart quantity update error: ' . $e->getMessage());

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to update quantity.'
        ]);
    }

    exit;
}

// =====================================
// FETCH CART PRODUCTS
// =====================================

$stmt = $conn->prepare("
    SELECT *
    FROM cart_items
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->execute([$user_id]);

$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$grand_total = 0;
$total_quantity = 0;

foreach ($cart_items as $item) {
    $grand_total += (float) $item['subtotal'];
    $total_quantity += (int) $item['quantity'];
}

// HEADER
include __DIR__ . '/includes/header.php';

?>

<style>

/* =====================================
   PREMIUM SHOPPING CART
===================================== */

.cart-page {
    background: #f8f8f8;
    min-height: 75vh;
    padding-bottom: 60px;
}

.cart-container {
    max-width: 1250px;
    width: 95%;
    margin: 0 auto;
    padding: 40px 0;
}

/* HEADING */

.cart-heading {
    margin-bottom: 30px;
}

.cart-heading h1 {
    font-size: 28px;
    font-weight: 700;
    color: #222;
    margin-bottom: 8px;
}

.cart-heading h1 i {
    margin-right: 10px;
}

.cart-heading p {
    color: #888;
    font-size: 14px;
}

/* CART LAYOUT */

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 350px;
    gap: 25px;
    align-items: start;
}

/* LEFT PRODUCT SECTION */

.cart-products {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 10px;
    padding: 25px;
}

.cart-products > h2 {
    font-size: 19px;
    font-weight: 650;
    color: #222;
    margin-bottom: 25px;
}

/* PRODUCT CARD */

.cart-product {
    display: grid;
    grid-template-columns: 125px minmax(0, 1fr) auto;
    gap: 22px;
    align-items: center;
    padding: 22px 0;
    border-bottom: 1px solid #eee;
}

.cart-product:first-of-type {
    padding-top: 5px;
}

.cart-product-image {
    width: 125px;
    height: 125px;
    background: #f7f7f7;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.cart-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 8px;
}

.cart-product-details h3 {
    font-size: 16px;
    font-weight: 650;
    color: #222;
    margin-bottom: 9px;
}

.cart-product-price {
    color: #e91e63;
    font-size: 15px;
    font-weight: 650;
    margin-bottom: 15px;
}

/* QUANTITY */

.quantity-form {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 13px;
}

.quantity-form > span {
    font-size: 12px;
    color: #888;
}

.quantity-controls {
    display: flex;
    align-items: center;
    height: 34px;
    border: 1px solid #e5e5e5;
    border-radius: 5px;
    overflow: hidden;
}

.quantity-btn {
    width: 32px;
    height: 32px;
    background: #fff;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: #333;
}

.quantity-btn:hover:not(:disabled) {
    background: #f3f3f3;
}

.quantity-btn:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.quantity-value {
    width: 38px;
    height: 32px;
    border: none;
    border-left: 1px solid #eee;
    border-right: 1px solid #eee;
    text-align: center;
    font-size: 13px;
    font-weight: 600;
    outline: none;
}

.quantity-value::-webkit-inner-spin-button,
.quantity-value::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.remove-form button {
    border: none;
    background: transparent;
    color: #999;
    font-size: 12px;
    cursor: pointer;
}

.remove-form button:hover {
    color: #e91e63;
}

.remove-form button i {
    margin-right: 5px;
}

/* PRODUCT SUBTOTAL */

.cart-product-subtotal {
    text-align: right;
    align-self: center;
}

.cart-product-subtotal span {
    display: block;
    color: #999;
    font-size: 12px;
    margin-bottom: 8px;
}

.cart-product-subtotal h3 {
    font-size: 17px;
    font-weight: 700;
    color: #222;
}

/* CONTINUE SHOPPING */

.continue-shopping {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-top: 25px;
    color: #333;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.continue-shopping:hover {
    color: #e91e63;
}

/* =====================================
   ORDER SUMMARY
===================================== */

.cart-summary {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 10px;
    overflow: hidden;
    height: fit-content;
    box-shadow: 0 5px 25px rgba(0, 0, 0, .04);
}

.summary-header {
    padding: 22px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.summary-header h2 {
    font-size: 19px;
    color: #222;
    font-weight: 700;
    margin: 0;
}

.summary-header span {
    font-size: 11px;
    font-weight: 600;
    color: #666;
    background: #f4f4f4;
    padding: 7px 11px;
    border-radius: 20px;
}

.summary-content {
    padding: 23px;
}

.cart-summary .summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 19px;
    color: #777;
    font-size: 14px;
}

.cart-summary .summary-row span:last-child {
    color: #222;
    font-weight: 600;
}

.cart-summary .free-shipping {
    color: #23965a !important;
    font-weight: 700 !important;
}

.summary-divider {
    height: 1px;
    background: #eee;
    margin: 23px 0;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 24px;
}

.summary-total span {
    font-size: 15px;
    font-weight: 700;
    color: #222;
}

.summary-total small {
    display: block;
    font-size: 11px;
    color: #999;
    margin-top: 5px;
}

.summary-total h2 {
    color: #222;
    font-size: 23px;
    font-weight: 750;
    margin: 0;
}

/* CHECKOUT BUTTON */

.checkout-btn {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    padding: 16px 19px;
    background: #222;
    color: #fff;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 650;
    transition: .3s ease;
}

.checkout-btn:hover {
    background: #e91e63;
    color: #fff;
}

.checkout-btn i {
    transition: transform .3s ease;
}

.checkout-btn:hover i {
    transform: translateX(5px);
}

/* SECURE CHECKOUT */

.checkout-security {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    color: #999;
    font-size: 12px;
    margin: 18px 0;
}

/* PAYMENT NOTE */

.payment-note {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    background: #fafafa;
    border: 1px solid #eee;
    border-radius: 6px;
}

.payment-note > i {
    color: #e91e63;
    font-size: 21px;
}

.payment-note strong {
    display: block;
    font-size: 12px;
    color: #333;
}

.payment-note p {
    font-size: 11px;
    color: #888;
    margin: 4px 0 0;
}

/* EMPTY CART */

.empty-cart {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 10px;
    text-align: center;
    padding: 75px 20px;
}

.empty-cart > i {
    font-size: 55px;
    color: #ddd;
    margin-bottom: 20px;
}

.empty-cart h2 {
    color: #222;
    font-size: 22px;
    margin-bottom: 10px;
}

.empty-cart p {
    color: #888;
    font-size: 14px;
    margin-bottom: 25px;
}

.empty-cart a {
    display: inline-block;
    padding: 13px 25px;
    background: #222;
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
}

.empty-cart a:hover {
    background: #e91e63;
}

/* RESPONSIVE */

@media (max-width: 1000px) {
    .cart-layout {
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 18px;
    }

    .cart-product {
        grid-template-columns: 100px minmax(0, 1fr);
    }

    .cart-product-image {
        width: 100px;
        height: 110px;
    }

    .cart-product-subtotal {
        grid-column: 2;
        text-align: left;
    }
}

@media (max-width: 750px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .cart-container {
        width: 94%;
        padding-top: 25px;
    }
}

@media (max-width: 480px) {
    .cart-products {
        padding: 16px;
    }

    .cart-product {
        grid-template-columns: 85px minmax(0, 1fr);
        gap: 13px;
    }

    .cart-product-image {
        width: 85px;
        height: 95px;
    }

    .cart-product-details h3 {
        font-size: 14px;
    }

    .cart-product-subtotal {
        grid-column: 2;
    }

    .quantity-form {
        flex-wrap: wrap;
        gap: 7px;
    }

    .summary-content {
        padding: 18px;
    }
}

</style>

<!-- =====================================
     SHOPPING CART PAGE
===================================== -->

<main class="cart-page">

    <div class="account-layout">

        <!-- SIDEBAR -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="dashboard-content">

            <div class="cart-container">

                <!-- PAGE HEADING -->
                <div class="cart-heading">

                    <h1>
                        <i class="fa fa-shopping-cart"></i>
                        My Shopping Cart
                    </h1>

                    <p>
                        Review your selected glasses before checkout.
                    </p>

                </div>

                <?php if (!empty($cart_items)): ?>

                    <div class="cart-layout">

                        <!-- CART PRODUCTS -->
                        <section class="cart-products">

                            <h2>
                                Your Items (
                                <span id="total-products">
                                    <?= count($cart_items) ?>
                                </span>
                                )
                            </h2>

                            <?php foreach ($cart_items as $item): ?>

                                <div
                                    class="cart-product"
                                    id="cart-item-<?= (int) $item['id'] ?>"
                                >

                                    <!-- PRODUCT IMAGE -->
                                    <div class="cart-product-image">

                                        <img
                                            src="<?= $base_url ?>/assets/images/g-<?= (int) $item['product_id'] ?>.jpg"
                                            alt="<?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>"
                                            onerror="this.onerror=null;this.src='<?= $base_url ?>/assets/images/no-image.jpg';"
                                        >

                                    </div>

                                    <!-- PRODUCT DETAILS -->
                                    <div class="cart-product-details">

                                        <h3>
                                            <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </h3>

                                        <p class="cart-product-price">
                                            $<?= number_format((float) $item['price'], 2) ?>
                                        </p>

                                        <!-- QUANTITY CONTROLS -->
                                        <div class="quantity-form">

                                            <span>Quantity:</span>

                                            <div class="quantity-controls">

                                                <button
                                                    type="button"
                                                    class="quantity-btn minus-btn"
                                                    data-cart-id="<?= (int) $item['id'] ?>"
                                                    <?= (int) $item['quantity'] <= 1 ? 'disabled' : '' ?>
                                                >−</button>

                                                <input
                                                    type="number"
                                                    class="quantity-value"
                                                    id="quantity-<?= (int) $item['id'] ?>"
                                                    value="<?= (int) $item['quantity'] ?>"
                                                    min="1"
                                                    max="99"
                                                    data-cart-id="<?= (int) $item['id'] ?>"
                                                >

                                                <button
                                                    type="button"
                                                    class="quantity-btn plus-btn"
                                                    data-cart-id="<?= (int) $item['id'] ?>"
                                                    <?= (int) $item['quantity'] >= 99 ? 'disabled' : '' ?>
                                                >+</button>

                                            </div>

                                        </div>

                                        <!-- REMOVE PRODUCT -->
                                        <form
                                            action="<?= $base_url ?>/cart.php"
                                            method="POST"
                                            class="remove-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="cart_id"
                                                value="<?= (int) $item['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="remove_product"
                                                value="1"
                                                onclick="return confirm('Are you sure you want to remove this product?')"
                                            >
                                                <i class="fa fa-trash"></i>
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                    <!-- PRODUCT SUBTOTAL -->
                                    <div class="cart-product-subtotal">

                                        <span>Subtotal</span>

                                        <h3 id="subtotal-<?= (int) $item['id'] ?>">
                                            $<?= number_format((float) $item['subtotal'], 2) ?>
                                        </h3>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                            <!-- CONTINUE SHOPPING -->
                            <a
                                href="<?= $base_url ?>/index.php#shop"
                                class="continue-shopping"
                            >
                                <i class="fa fa-arrow-left"></i>
                                Continue Shopping
                            </a>

                        </section>

                        <!-- ORDER SUMMARY -->
                        <aside class="cart-summary">

                            <div class="summary-header">

                                <h2>Order Summary</h2>

                                <span>
                                    <?= count($cart_items) ?> Items
                                </span>

                            </div>

                            <div class="summary-content">

                                <div class="summary-row">

                                    <span>Total Products</span>

                                    <span id="summary-products">
                                        <?= count($cart_items) ?>
                                    </span>

                                </div>

                                <div class="summary-row">

                                    <span>Subtotal</span>

                                    <span id="summary-subtotal">
                                        $<?= number_format($grand_total, 2) ?>
                                    </span>

                                </div>

                                <div class="summary-row">

                                    <span>Shipping</span>

                                    <span class="free-shipping">
                                        FREE
                                    </span>

                                </div>

                                <div class="summary-divider"></div>

                                <!-- GRAND TOTAL -->
                                <div class="summary-total">

                                    <div>
                                        <span>Grand Total</span>
                                        <small>Inclusive of all charges</small>
                                    </div>

                                    <h2 id="grand-total">
                                        $<?= number_format($grand_total, 2) ?>
                                    </h2>

                                </div>

                                <!-- CHECKOUT -->
                                <a
                                    href="<?= $base_url ?>/checkout.php"
                                    class="checkout-btn"
                                >
                                    <span>Proceed to Checkout</span>
                                    <i class="fa fa-arrow-right"></i>
                                </a>

                                
        

                            

                                </div>

                            </div>

                        </aside>

                    </div>

                <?php else: ?>

                    <!-- EMPTY CART -->
                    <div class="empty-cart">

                        <i class="fa fa-shopping-bag"></i>

                        <h2>Your Shopping Cart Is Empty!</h2>

                        <p>
                            You haven't added any glasses to your cart yet.
                        </p>

                        <a href="<?= $base_url ?>/index.php#shop">
                            <i class="fa fa-shopping-cart"></i>
                            Start Shopping
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</main>

<!-- =====================================
     QUANTITY AJAX JAVASCRIPT
===================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const cartUrl = <?= json_encode($base_url . '/cart.php') ?>;

    async function updateQuantity(cartId, newQuantity) {

        const quantityInput = document.getElementById('quantity-' + cartId);
        const cartItem = document.getElementById('cart-item-' + cartId);

        if (!quantityInput || !cartItem) {
            return;
        }

        if (
            !Number.isInteger(newQuantity) ||
            newQuantity < 1 ||
            newQuantity > 99
        ) {
            alert('Quantity must be between 1 and 99.');

            quantityInput.value = quantityInput.dataset.previousValue;

            return;
        }

        const buttons = cartItem.querySelectorAll('.quantity-btn');

        buttons.forEach(button => {
            button.disabled = true;
        });

        quantityInput.disabled = true;

        const formData = new FormData();

        formData.append('change_quantity', '1');
        formData.append('cart_id', cartId);
        formData.append('quantity', newQuantity);

        try {

            const response = await fetch(cartUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Request failed.');
            }

            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || 'Unable to update cart.');
            }

            // UPDATE QUANTITY
            quantityInput.value = result.quantity;
            quantityInput.dataset.previousValue = result.quantity;

            // UPDATE PRODUCT SUBTOTAL
            document.getElementById('subtotal-' + cartId).textContent =
                '$' + result.subtotal;

            // UPDATE CART TOTALS
            document.getElementById('grand-total').textContent =
                '$' + result.grand_total;

            document.getElementById('summary-subtotal').textContent =
                '$' + result.grand_total;

            // UPDATE PRODUCT COUNTS
            document.getElementById('total-products').textContent =
                result.total_products;

            document.getElementById('summary-products').textContent =
                result.total_products;

            // UPDATE HEADER CART COUNT
            const cartCount = document.getElementById('cart-count');

            if (cartCount) {

                cartCount.textContent = result.cart_count;

                cartCount.style.display =
                    Number(result.cart_count) > 0 ? 'flex' : 'none';
            }

            // UPDATE QUANTITY BUTTONS
            cartItem.querySelector('.minus-btn').disabled =
                result.quantity <= 1;

            cartItem.querySelector('.plus-btn').disabled =
                result.quantity >= 99;

        } catch (error) {

            console.error(error);

            alert('Unable to update quantity. Please try again.');

            window.location.reload();

        } finally {

            quantityInput.disabled = false;

            buttons.forEach(button => {

                const currentQuantity = parseInt(quantityInput.value, 10);

                if (button.classList.contains('minus-btn')) {
                    button.disabled = currentQuantity <= 1;
                }

                if (button.classList.contains('plus-btn')) {
                    button.disabled = currentQuantity >= 99;
                }

            });

        }

    }

    // PLUS AND MINUS BUTTONS
    document.querySelectorAll('.quantity-btn').forEach(button => {

        button.addEventListener('click', function () {

            const cartId = this.dataset.cartId;

            const quantityInput = document.getElementById(
                'quantity-' + cartId
            );

            const currentQuantity = parseInt(quantityInput.value, 10);

            let newQuantity = currentQuantity;

            if (this.classList.contains('plus-btn')) {
                newQuantity++;
            }

            if (this.classList.contains('minus-btn')) {
                newQuantity--;
            }

            updateQuantity(cartId, newQuantity);

        });

    });

    // MANUAL QUANTITY INPUT
    document.querySelectorAll('.quantity-value').forEach(input => {

        input.dataset.previousValue = input.value;

        input.addEventListener('change', function () {

            updateQuantity(
                this.dataset.cartId,
                parseInt(this.value, 10)
            );

        });

        input.addEventListener('keydown', function (event) {

            if (event.key === 'Enter') {
                event.preventDefault();
                this.blur();
            }

        });

    });

});

</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
