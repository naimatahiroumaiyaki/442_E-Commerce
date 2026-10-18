
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in before making payment.';
    redirect('../views/login.php');
}

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';
$customer_id = (int) $_SESSION['customer_id'];
$email = $_SESSION['customer_email'] ?? '';
$ip = get_ip();

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'A valid email address is required.';
    redirect($base_url . '/views/account/my_account.php');
}

$controller = new CartController();
$items = $controller->getCartItems($ip, $customer_id);
$total = (float) $controller->getCartTotal($ip, $customer_id);
$amountPesewas = (int) round($total * 100);

if (empty($items) || $amountPesewas <= 0) {
    $_SESSION['error'] = 'Your cart is empty.';
    redirect($base_url . '/views/cart.php');
}

$csrfToken = bin2hex(random_bytes(32));
$_SESSION['payment_csrf_token'] = $csrfToken;

include __DIR__ . '/layout/header.php';
?>

<main style="max-width:1000px;margin:40px auto;padding:20px;">
    <h1>Payment</h1>
    <h2>Order Summary</h2>

    <?php foreach ($items as $item): ?>
        <p>
            <?= htmlspecialchars($item['product_title']) ?>
            × <?= (int) $item['qty'] ?>
            — GHS
            <?= number_format(
                (int) $item['qty'] * (float) $item['product_price'],
                2
            ) ?>
        </p>
    <?php endforeach; ?>

    <h2>Total: GHS <?= number_format($total, 2) ?></h2>

    <button type="button" id="payButton"
            style="padding:12px 24px;background:#96754d;color:white;
                   border:0;border-radius:5px;cursor:pointer;">
        Pay with Paystack
    </button>

    <p><a href="<?= htmlspecialchars($base_url) ?>/views/checkout.php">
        Back to Checkout
    </a></p>
</main>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function payWithPaystack() {
    const handler = PaystackPop.setup({
        key: 'pk_test_126360f90d67b1d3516f653afa56408f204c18bb',
        email: <?= json_encode($email) ?>,
        amount: <?= $amountPesewas ?>,
        currency: 'GHS',

        metadata: {
            csrf_token: <?= json_encode($csrfToken) ?>
        },

        callback: function(response) {
            window.location.href =
                <?= json_encode($base_url . '/actions/process_payment_action.php?ref=') ?>
                + encodeURIComponent(response.reference);
        },

        onClose: function() {
            alert('Payment was cancelled.');
        }
    });

    handler.openIframe();
}

document.getElementById('payButton')
    .addEventListener('click', payWithPaystack);
</script>

<?php include __DIR__ . '/layout/footer.php'; ?>
