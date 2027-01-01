```php
<?php

session_start();

$base_url = '/sglasses';
$page_title = 'Checkout - Sglass';

require_once __DIR__ . '/config/database.php';

// CHECK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: " . $base_url . "/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// CHECKOUT SECURITY TOKEN
if (empty($_SESSION['checkout_token'])) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
}

// GET USER DETAILS
$user_stmt = $conn->prepare("
    SELECT name, email, mobile, address, city, pincode, country
    FROM users
    WHERE id = ?
");

$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    exit("Unable to load customer information.");
}

// FETCH CART ITEMS
$cart_stmt = $conn->prepare("
    SELECT id, product_id, product_name, price, quantity
    FROM cart_items
    WHERE user_id = ?
    ORDER BY id DESC
");

$cart_stmt->execute([$user_id]);
$cart_items = $cart_stmt->fetchAll(PDO::FETCH_ASSOC);

// EMPTY CART
if (empty($cart_items) && empty($_SESSION['last_order_id'])) {
    header("Location: " . $base_url . "/cart.php");
    exit;
}

// CALCULATE TOTAL
$grand_total = 0;

foreach ($cart_items as $item) {
    $grand_total += (float) $item['price'] * (int) $item['quantity'];
}

// CHECK RECENT ORDER CONFIRMATION
$last_order_id = $_SESSION['last_order_id'] ?? null;
$show_success = false;
$success_order = null;

if ($last_order_id) {

    $success_stmt = $conn->prepare("
        SELECT id, total_amount, full_name, address, city, state, pincode
        FROM orders
        WHERE id = ? AND user_id = ?
    ");

    $success_stmt->execute([$last_order_id, $user_id]);
    $success_order = $success_stmt->fetch(PDO::FETCH_ASSOC);

    if ($success_order && empty($cart_items)) {
        $show_success = true;
    } else {
        unset($_SESSION['last_order_id']);
        $last_order_id = null;
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<div class="account-layout checkout-page">

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main class="dashboard-content">

        <div class="checkout-container">

            <?php if ($show_success): ?>

                <!-- ORDER SUCCESS -->

                <div class="order-success">

                    <div class="success-icon">
                        <i class="fa fa-check"></i>
                    </div>

                    <h1>Thank You For Your Order!</h1>

                    <p>Your order has been placed successfully.</p>

                    <div class="success-order-number">
                        Order Number:
                        <strong>#<?= (int) $success_order['id'] ?></strong>
                    </div>

                    <div class="success-order-details">

                        <div>
                            <span>Order Total</span>
                            <strong>
                                $<?= number_format((float) $success_order['total_amount'], 2) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Payment Method</span>
                            <strong>Cash on Delivery</strong>
                        </div>

                        <div>
                            <span>Payment Status</span>
                            <strong>Pending</strong>
                        </div>

                    </div>

                    <div class="success-delivery">

                        <h3>Delivery Address</h3>

                        <p>
                            <?= htmlspecialchars($success_order['full_name']) ?><br>

                            <?= htmlspecialchars($success_order['address']) ?><br>

                            <?= htmlspecialchars($success_order['city']) ?>,
                            <?= htmlspecialchars($success_order['state']) ?><br>

                            PIN: <?= htmlspecialchars($success_order['pincode']) ?>
                        </p>

                    </div>

                    <p class="success-message">
                        Your glasses will be delivered to your address.
                        Please pay when your order arrives.
                    </p>

                    <a href="<?= $base_url ?>/index.php"
                       class="success-shopping-btn">
                        Continue Shopping
                    </a>

                </div>

            <?php else: ?>

                <!-- CHECKOUT HEADING -->

                <div class="checkout-heading">

                    <div>
                        <h1>Checkout</h1>
                        <p>Complete your delivery details to place your order.</p>
                    </div>

                    <a href="<?= $base_url ?>/cart.php" class="back-to-cart">
                        <i class="fa fa-arrow-left"></i>
                        Back to Cart
                    </a>

                </div>

                <!-- ERROR MESSAGE -->

                <div
                    id="checkout-error"
                    class="checkout-error"
                    style="display:none;"
                ></div>

                <!-- CHECKOUT FORM -->

                <form
                    id="checkout-form"
                    action="<?= $base_url ?>/place_order.php"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['checkout_token']) ?>"
                    >

                    <div class="checkout-layout">

                        <section class="checkout-details">

                            <!-- DELIVERY INFORMATION -->

                            <div class="checkout-card">

                                <div class="checkout-card-heading">

                                    <span class="checkout-step">01</span>

                                    <div>
                                        <h2>Delivery Information</h2>
                                        <p>Enter your delivery details.</p>
                                    </div>

                                </div>

                                <div class="checkout-form-grid">

                                    <div class="checkout-field">

                                        <label for="full_name">Full Name *</label>

                                        <input
                                            type="text"
                                            id="full_name"
                                            name="full_name"
                                            value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                                            placeholder="Enter your full name"
                                            maxlength="100"
                                            required
                                        >

                                    </div>

                                    <div class="checkout-field">

                                        <label for="email">Email Address *</label>

                                        <input
                                            type="email"
                                            id="email"
                                            name="email"
                                            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                            placeholder="Enter your email"
                                            maxlength="100"
                                            required
                                        >

                                    </div>

                                    <div class="checkout-field">

                                        <label for="phone">Mobile Number *</label>

                                        <input
                                            type="tel"
                                            id="phone"
                                            name="phone"
                                            value="<?= htmlspecialchars($user['mobile'] ?? '') ?>"
                                            placeholder="Enter 10-digit mobile number"
                                            pattern="[0-9]{10}"
                                            maxlength="10"
                                            required
                                        >

                                    </div>

                                    <div class="checkout-field full-width">

                                        <label for="address">Full Address *</label>

                                        <textarea
                                            id="address"
                                            name="address"
                                            rows="3"
                                            placeholder="House number, street, area..."
                                            maxlength="255"
                                            required
                                        ><?= htmlspecialchars($user['address'] ?? '') ?></textarea>

                                    </div>

                                    <div class="checkout-field">

                                        <label for="city">City *</label>

                                        <input
                                            type="text"
                                            id="city"
                                            name="city"
                                            value="<?= htmlspecialchars($user['city'] ?? '') ?>"
                                            placeholder="Enter your city"
                                            required
                                        >

                                    </div>

                                    <div class="checkout-field">

                                        <label for="state">State *</label>

                                        <input
                                            type="text"
                                            id="state"
                                            name="state"
                                            value="Gujarat"
                                            placeholder="Enter your state"
                                            required
                                        >

                                    </div>

                                    <div class="checkout-field">

                                        <label for="pincode">PIN Code *</label>

                                        <input
                                            type="text"
                                            id="pincode"
                                            name="pincode"
                                            value="<?= htmlspecialchars($user['pincode'] ?? '') ?>"
                                            placeholder="6-digit PIN code"
                                            pattern="[0-9]{6}"
                                            maxlength="6"
                                            required
                                        >

                                    </div>

                                </div>

                            </div>

                            <!-- PAYMENT METHOD -->

                            <div class="checkout-card payment-card">

                                <div class="checkout-card-heading">

                                    <span class="checkout-step">02</span>

                                    <div>
                                        <h2>Payment Method</h2>
                                        <p>Select your preferred payment method.</p>
                                    </div>

                                </div>

                                <label class="cod-option">

                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="COD"
                                        checked
                                    >

                                    <span class="cod-icon">
                                        <i class="fa fa-money"></i>
                                    </span>

                                    <span class="cod-text">

                                        <strong>Cash on Delivery</strong>

                                        <small>
                                            Pay when your order arrives at your doorstep.
                                        </small>

                                    </span>

                                    <span class="cod-check">
                                        <i class="fa fa-check"></i>
                                    </span>

                                </label>

                            </div>

                            <!-- PLACE ORDER BUTTON -->

                            <div class="checkout-submit-section">

                                <div class="checkout-submit-info">
                                    <i class="fa fa-lock"></i>
                                    <span>Secure Checkout</span>
                                </div>

                                <button
                                    type="submit"
                                    class="place-order-btn"
                                    id="place-order-btn"
                                >
                                    Place Order
                                    <i class="fa fa-arrow-right"></i>
                                </button>

                                <p class="checkout-note">
                                    By placing your order, you agree to complete
                                    payment when your order is delivered.
                                </p>

                            </div>

                        </section>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </main>

</div>

<!-- AJAX ORDER PLACEMENT -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const checkoutForm = document.getElementById('checkout-form');

    if (!checkoutForm) {
        return;
    }

    checkoutForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (!checkoutForm.reportValidity()) {
            return;
        }

        const button = document.getElementById('place-order-btn');
        const errorBox = document.getElementById('checkout-error');

        errorBox.style.display = 'none';

        button.disabled = true;
        button.innerHTML = 'Processing...';

        try {

            const response = await fetch(
                '<?= $base_url ?>/place_order.php',
                {
                    method: 'POST',
                    body: new FormData(checkoutForm)
                }
            );

            const result = await response.json();

            if (result.success) {

                // SHOW SUCCESS MESSAGE WITHOUT REDIRECT

                const container = document.querySelector('.checkout-container');

                const successHTML = `
                    <div class="order-success">

                        <div class="success-icon">
                            <i class="fa fa-check"></i>
                        </div>

                        <h1>Thank You For Your Order!</h1>

                        <p>Your order has been placed successfully.</p>

                        <div class="success-order-number">
                            Order Number:
                            <strong>#${Number(result.order_id)}</strong>
                        </div>

                        <div class="success-payment">
                            <i class="fa fa-money"></i>
                            Cash on Delivery
                        </div>

                        <p class="success-message">
                            Your glasses will be delivered to your address.
                            Please pay when your order arrives.
                        </p>

                        <a href="<?= $base_url ?>/index.php"
                           class="success-shopping-btn">
                            Continue Shopping
                        </a>

                    </div>
                `;

                container.innerHTML = successHTML;

                // UPDATE HEADER CART COUNT

                const cartCount = document.getElementById('cart-count');

                if (cartCount) {
                    cartCount.textContent = '0';
                }

            } else {

                errorBox.textContent =
                    result.message || 'Unable to place your order.';

                errorBox.style.display = 'block';

                button.disabled = false;

                button.innerHTML =
                    'Place Order <i class="fa fa-arrow-right"></i>';
            }

        } catch (error) {

            errorBox.textContent =
                'Something went wrong. Please try again.';

            errorBox.style.display = 'block';

            button.disabled = false;

            button.innerHTML =
                'Place Order <i class="fa fa-arrow-right"></i>';

        }

    });

});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```