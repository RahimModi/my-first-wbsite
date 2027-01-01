
document.addEventListener("DOMContentLoaded", function () {

    const wishlistForms = document.querySelectorAll(".wishlist-form");

    wishlistForms.forEach(function (form) {

        form.addEventListener("submit", async function (event) {

            event.preventDefault();

            const button = form.querySelector(".wishlist-btn");
            const heartIcon = button.querySelector("i");

            if (!button || !heartIcon) return;

            button.disabled = true;

            try {

                const response = await fetch(form.action, {
                    method: "POST",
                    body: new FormData(form),
                    headers: {
                        "X-Requested-With": "XMLHttpRequest"
                    }
                });

                const result = await response.json();

                // CHECK LOGIN
                if (result.login_required) {
                    window.location.href = "/sglasses/login.php";
                    return;
                }

                // CHECK RESPONSE
                if (!response.ok || !result.success) {
                    alert(result.message || "Unable to update wishlist.");
                    return;
                }

                // PRODUCT ADDED
                if (result.is_wishlisted === true) {

                    button.classList.add("wishlisted");
                    heartIcon.classList.remove("fa-heart-o");
                    heartIcon.classList.add("fa-heart");

                    window.location.href = "/sglasses/wishlist.php";
                    return;

                }

                // PRODUCT REMOVED
                else {

                    button.classList.remove("wishlisted");
                    heartIcon.classList.remove("fa-heart");
                    heartIcon.classList.add("fa-heart-o");

                    alert("Product removed from Wishlist.");

                }

            } catch (error) {

                console.error("Wishlist Error:", error);
                alert("Something went wrong. Please try again.");

            } finally {

                button.disabled = false;

            }

        });

    });

});
