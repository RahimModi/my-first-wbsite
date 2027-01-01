
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // GET CART COUNTER
    // =====================================

    const cartCount = document.getElementById("cart-count");


    // =====================================
    // UPDATE CART COUNTER
    // =====================================

    async function updateCartCount() {

        try {

            const response = await fetch("/sglasses/get_cart_count.php");

            if (!response.ok) {
                throw new Error("Unable to get cart count.");
            }

            const result = await response.json();

            if (result.success && cartCount) {

                cartCount.textContent = result.cart_count;

                cartCount.style.display =
                    Number(result.cart_count) > 0 ? "flex" : "none";

            }

        } catch (error) {

            console.error("Cart Count Error:", error);

        }

    }


    // UPDATE COUNTER WHEN PAGE LOADS
    updateCartCount();


    // =====================================
    // BUY NOW BUTTON
    // ADD PRODUCT AND REDIRECT TO CART
    // =====================================

    document.querySelectorAll(".buy-now-form").forEach(function (form) {

        form.addEventListener("submit", async function (event) {

            event.preventDefault();

            const button = form.querySelector("button");

            if (button) {
                button.disabled = true;
            }

            try {

                const response = await fetch(form.action, {
                    method: "POST",
                    body: new FormData(form)
                });

                const result = await response.json();

                // USER NOT LOGGED IN
                if (result.login_required) {

                    window.location.href = "/sglasses/login.php";
                    return;

                }

                // PRODUCT NOT ADDED
                if (!response.ok || !result.success) {

                    alert(result.message || "Unable to add product.");
                    return;

                }

                // UPDATE CART COUNT
                if (cartCount) {

                    cartCount.textContent = result.cart_count;

                    cartCount.style.display =
                        Number(result.cart_count) > 0 ? "flex" : "none";

                }

                // REDIRECT TO MY CART
                window.location.href = "/sglasses/cart.php";

            } catch (error) {

                console.error("Buy Now Error:", error);

                alert("Something went wrong. Please try again.");

            } finally {

                if (button) {
                    button.disabled = false;
                }

            }

        });

    });

});
