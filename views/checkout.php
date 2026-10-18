
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Checkout requires a logged-in customer.
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in before proceeding to checkout.';
    redirect('../views/login.php');
}

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

$ip = get_ip();
$customer_id = (int) $_SESSION['customer_id'];
$customer_email = $_SESSION['customer_email'] ?? '';

if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'A valid email address is required for payment.';
    redirect('../views/account/my_account.php');
}

$controller = new CartController();

$cartItems = $controller->getCartItems($ip, $customer_id);
$cartTotal = $controller->getCartTotal($ip, $customer_id);

// Paystack expects the amount in pesewas.
$amountPesewas = (int) round($cartTotal * 100);

include __DIR__ . '/layout/header.php';

?>
<style>
    .checkout-page {
        max-width: 1000px;
        margin: 50px auto;
        padding: 25px;
    }

    .checkout-page h1 {
        color: #241b16;
        margin-bottom: 25px;
    }

    .checkout-box {
        background: #f7f3ee;
        padding: 25px;
        border-radius: 8px;
    }

    .checkout-item {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        padding: 15px 0;
        border-bottom: 1px solid #ddd;
    }

    .checkout-total {
        text-align: right;
        color: #96754d;
        margin: 25px 0;
    }

    .checkout-button {
        display: inline-block;
        padding: 12px 20px;
        background: #96754d;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        margin: 5px;
    }

    .continue-button {
        background: #241b16;
    }

    .empty-cart {
        text-align: center;
        padding: 40px;
        background: #f7f3ee;
        border-radius: 8px;
    }
</style>

<main class="checkout-page">

    <h1>Checkout</h1>

    <?php if (empty($cartItems)): ?>

        <div class="empty-cart">
            <h2>Your cart is empty</h2>

            <p>Add some perfumes before proceeding to checkout.</p>

            <a
                class="checkout-button"
                href="<?= htmlspecialchars($base_url) ?>/index.php"
            >
                Continue Shopping
            </a>
        </div>

    <?php else: ?>

        <div class="checkout-box">

            <h2>Order Summary</h2>

            <?php foreach ($cartItems as $item): ?>

                <?php
                $quantity = (int) $item['qty'];
                $price = (float) $item['product_price'];
                $subtotal = $quantity * $price;
                ?>

                <div class="checkout-item">

                    <span>
                        <?= htmlspecialchars($item['product_title']) ?>
                        &times; <?= $quantity ?>
                    </span>

                    <span>
                        GHS <?= number_format($subtotal, 2) ?>
                    </span>

                </div>

            <?php endforeach; ?>

            <div class="checkout-total">

                <h2>
                    Total: GHS <?= number_format((float) $cartTotal, 2) ?>
                </h2>

            </div>



        <p>Review your products and total before proceeding.</p>


        <a
            href="<?= htmlspecialchars($base_url) ?>/views/payment.php"
            class="checkout-button"
        >
            Proceed to Payment
        </a>


        </div>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>