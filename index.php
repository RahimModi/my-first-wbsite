
<?php

session_start();

$base_url = '/sglasses';
$page_title = 'Sglasses - Home';
$message_status = '';

require_once __DIR__ . '/config/database.php';

// =====================================
// GET USER WISHLIST PRODUCTS
// =====================================

$wishlist_ids = [];

if (isset($_SESSION['user_id'])) {

    try {
        $stmt = $conn->prepare(
            "SELECT product_id FROM wishlist WHERE user_id = ?"
        );

        $stmt->execute([$_SESSION['user_id']]);

        $wishlist_ids = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $wishlist_ids = [];
    }
}

// =====================================
// SHOW SUCCESS MESSAGE AFTER REDIRECT
// =====================================

if (isset($_SESSION['form_success'])) {
    $message_status = 'success';
    unset($_SESSION['form_success']);
}

// =====================================
// CALLBACK FORM PROCESSING
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_callback'])
) {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (
        $name === '' ||
        $phone === '' ||
        $email === '' ||
        $message === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)
    ) {

        $message_status = 'Please enter valid details.';

    } else {

        try {

            $sql = "INSERT INTO form_submissions
                    (name, phone, email, message)
                    VALUES (:name, :phone, :email, :message)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':phone' => $phone,
                ':email' => $email,
                ':message' => $message
            ]);

            $_SESSION['form_success'] = true;

            header('Location: ' . $base_url . '/index.php#contact');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $message_status = 'Database error. Please try again.';

        }
    }
}

include __DIR__ . '/includes/header.php';

?>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<main>

    <!-- HOME SECTION -->

    <section class="hero-section" id="home">

        <img src="<?= $base_url ?>/assets/images/Group1.jpg"
             class="hero-image"
             alt="Glasses">

        <div class="text-content">
            <h1>WELCOME TO</h1>
            <h2>GLASSES SHOP</h2>
            <a href="#shop" class="buy-btn">Buy Now</a>
        </div>

        <div class="nav-container">
            <button class="nav-btn nav-btn-white-btn"
                    type="button"
                    aria-label="Previous">&#60;</button>

            <button class="nav-btn nav-btn-pink-btn"
                    type="button"
                    aria-label="Next">&#62;</button>
        </div>

    </section>


    <!-- ABOUT SECTION -->

    <section class="about-section" id="about">

        <div class="container">

            <div class="about-text">

                <h2 class="about-heading">
                    <span class="highlight-a">A</span>
                    <span class="bout">bout</span>
                    <span class="our-shop">our shop</span>
                </h2>

                <p>
                    It is a long established fact that a reader will be distracted
                    by the readable content of a page when looking at its layout.
                    The point of using Lorem Ipsum is that it has a more-or-less
                    normal distribution of letters.
                </p>

                <a href="#shop" class="read-more-btn">Read More</a>

            </div>

            <div class="about-image">
                <img src="<?= $base_url ?>/assets/images/anti-blue-light-blue-bloc.jpg"
                     alt="Glasses"
                     class="about-img">
            </div>

        </div>

    </section>


    <!-- OUR GLASSES SECTION -->

    <section class="ourglasses-section" id="shop">

        <div class="container ourglasses-container">

            <h2 class="heading-ourglasses">
                <span class="highlight-o">O</span><span class="ur">ur</span>
                <span class="glasses-title">Glasses</span>
            </h2>

            <div class="glasses-grid">

                <?php for ($i = 1; $i <= 8; $i++): ?>

                    <?php
                    // CHECK WHETHER PRODUCT IS IN WISHLIST
                    $is_wishlisted = in_array($i, $wishlist_ids, true);
                    ?>

                    <div class="glass-card">

                        <!-- PRODUCT IMAGE AND WISHLIST -->

                        <div class="product-image-wrapper">

                            <img
                                src="<?= $base_url ?>/assets/images/g-<?= $i ?>.jpg"
                                alt="Glasses <?= $i ?>"
                            >

                            <!-- ADD TO WISHLIST -->

                            <form action="<?= $base_url ?>/add_to_wishlist.php"
                                  method="POST"
                                  class="wishlist-form">

                                <input type="hidden"
                                       name="product_id"
                                       value="<?= $i ?>">

                                <button type="submit"
                                        class="wishlist-btn <?= $is_wishlisted ? 'wishlisted' : '' ?>"
                                        title="Add to Wishlist"
                                        aria-label="Add Glasses <?= $i ?> to Wishlist">

                                    <i class="fa <?= $is_wishlisted ? 'fa-heart' : 'fa-heart-o' ?>"></i>

                                </button>

                            </form>

                        </div>

                        <p>$50</p>

                        <!-- EXISTING ADD TO CART -->

                        <form action="<?= $base_url ?>/add_to_cart.php"
                              method="POST"
                              class="buy-now-form">

                            <input type="hidden"
                                   name="product_id"
                                   value="<?= $i ?>">

                            <button type="submit" class="buuy-btn">
                                Buy now
                            </button>

                        </form>

                    </div>

                <?php endfor; ?>

            </div>

            <div class="button">
                <a href="#glasses" class="see-more-btn">See More</a>
            </div>

        </div>

    </section>


    <!-- BEST QUALITY SECTION -->

    <section class="best-quality" id="best-quality">

        <div class="container">

            <div class="quality-text">

                <h2>
                    <span class="big-grey">B</span><span class="small-grey">est</span>
                    <span class="black-bold">Quality</span>
                </h2>

                <ul>
                    <li>
                        <span class="highlight-no1">
                            <b>01</b> It is a long established fact that a reader will be distracted
                        </span>
                    </li>

                    <li>
                        <span class="no">
                            <b>02</b> by the readable content of a page when looking at its
                        </span>
                    </li>

                    <li>
                        <span class="no">
                            <b>03</b> layout. The point of using Lorem Ipsum is that it has a
                        </span>
                    </li>

                    <li>
                        <span class="no">
                            <b>04</b> more-to-less normal distribution of letters,
                        </span>
                    </li>
                </ul>

            </div>

            <div class="quality-image">
                <img src="<?= $base_url ?>/assets/images/BESTQUALITY.jpg"
                     alt="Best Quality Glasses">
            </div>

        </div>

    </section>


    <!-- SPECIAL OFFER SECTION -->

    <section class="book-section" id="special-offer">

        <div class="specialoffer-section">

            <div class="left">

                <img src="<?= $base_url ?>/assets/images/book offer.jpg"
                     alt="Glasses special offer"
                     class="offer-image">

                <div class="price-tag">$60</div>

            </div>

            <div class="right">

                <div class="offer-content">

                    <h2>BOOK<br>OUR<br>SPECIAL<br>OFFER</h2>

                    <a href="#contact" class="offer-btn">See More offer</a>

                </div>

            </div>

        </div>

    </section>


    <!-- STYLISH GLASSES SECTION -->

    <section class="hero-2" id="glasses">

        <h2>
            <span class="big-letters">B</span><span class="small-letters">uy</span>
            your stylish <span class="glass">glasses</span>
        </h2>

        <img src="<?= $base_url ?>/assets/images/STYLISH.jpg"
             class="main-glasses"
             alt="Stylish glasses">

        <p class="desc">
            It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using<br>
            Ipsum is that it has a more-or-less normal distribution of letters.<br>
            It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using<br>
            Lorem Ipsum is that it has a more-or-less normal distribution of letters.
        </p>

        <a href="#contact" class="book-btn">Book now</a>

    </section>


    <!-- CUSTOMER REVIEW SECTION -->

    <section class="customer-section" id="customer-review">

        <h2>
            <span class="big-letter">W</span><span class="small-letters">hat</span>
            Says Our Customer
        </h2>

        <p class="description">
            There are many variations of passages of Lorem Ipsum available,
            but the majority have suffered alter-
            <br>tion some form, by injected humour, or randomised words which
            don't look even slightly believ-<br>
            able.There are many variations of passages of Lorem Ipsum available,
            but the majority have suffered alter-
            <br>tion some form, by injected humour, or randomised words which
            don't look even slightly believ-<br>able.
        </p>

        <img src="<?= $base_url ?>/assets/images/ellipse.jpg"
             class="customer-image"
             alt="Customer">

        <p class="customer-name">Jacksmith Sand</p>

    </section>


    <!-- CALLBACK SECTION -->

    <section class="callback-section" id="contact">

        <h2>Request A Callback</h2>

        <?php if ($message_status === 'success'): ?>

            <p class="success-message">
                Your callback request has been submitted successfully!
            </p>

        <?php elseif ($message_status !== ''): ?>

            <p class="error-message">
                <?= htmlspecialchars($message_status) ?>
            </p>

        <?php endif; ?>

        <form class="callback-form" action="#contact" method="POST">

            <input type="text"
                   name="name"
                   placeholder="Enter Your Name"
                   maxlength="100"
                   required>

            <input type="tel"
                   name="phone"
                   placeholder="Enter Your Phone Number"
                   maxlength="20"
                   required>

            <input type="email"
                   name="email"
                   placeholder="Enter Your Email"
                   maxlength="150"
                   required>

            <textarea name="message"
                      placeholder="Enter Your Message"
                      rows="5"
                      required></textarea>

            <button type="submit" name="submit_callback">SEND</button>

        </form>

    </section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="/sglasses/assets/js/cart.js"></script>
<script src="/sglasses/assets/js/wishlist.js"></script>
