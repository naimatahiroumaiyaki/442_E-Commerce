
<?php
require_once __DIR__ . '/../core/core.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

$errorMessage = $_SESSION['error']
    ?? 'Your payment could not be completed.';

unset($_SESSION['error']);

include __DIR__ . '/layout/header.php';
?>

<style>
    .payment-result {
        max-width: 750px;
        margin: 60px auto;
        padding: 35px 25px;
        text-align: center;
        background: #f7f3ee;
        border-radius: 8px;
    }

    .payment-result h1 {
        color: #b91c1c;
        margin-bottom: 20px;
    }

    .payment-result p {
        color: #444;
        line-height: 1.6;
    }

    .payment-button {
        display: inline-block;
        padding: 12px 20px;
        margin: 10px 5px;
        background: #96754d;
        color: white;
        text-decoration: none;
        border-radius: 4px;
    }

    .secondary-button {
        background: #241b16;
    }
</style>

<main class="payment-result">
    <h1>Payment Unsuccessful</h1>

    <p><?= htmlspecialchars($errorMessage) ?></p>

    <p>
        Your cart has not been intentionally cleared by this page.
        You can return to checkout to try again.
    </p>

    <a class="payment-button"
       href="<?= htmlspecialchars($base_url) ?>/views/checkout.php">
        Return to Checkout
    </a>

    <a class="payment-button secondary-button"
       href="<?= htmlspecialchars($base_url) ?>/views/cart.php">
        View Cart
    </a>
</main>

<?php include __DIR__ . '/layout/footer.php'; ?>
