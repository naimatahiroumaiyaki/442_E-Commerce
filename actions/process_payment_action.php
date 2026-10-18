
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Payment must belong to a logged-in customer.
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to complete your order.';
    redirect('../views/login.php');
}

// Only accept a valid Paystack reference.
$reference = trim($_GET['ref'] ?? '');

if (
    $_SERVER['REQUEST_METHOD'] !== 'GET' ||
    $reference === '' ||
    strlen($reference) > 100 ||
    !preg_match('/^[a-zA-Z0-9._=-]+$/', $reference)
) {
    $_SESSION['error'] = 'Invalid payment reference.';
    redirect('../views/payment_failed.php');
}

$customer_id = (int) $_SESSION['customer_id'];
$customer_email = $_SESSION['customer_email'] ?? '';
$ip = get_ip();

// Configure your secret key in a server-side configuration file.
require_once __DIR__ . '/../core/paystack_config.php';

if (!defined('PAYSTACK_SECRET_KEY') ||
    PAYSTACK_SECRET_KEY === '' ||
    strpos(PAYSTACK_SECRET_KEY, 'sk_test_') !== 0 &&
    strpos(PAYSTACK_SECRET_KEY, 'sk_live_') !== 0) {
    error_log('Paystack secret key is missing or invalid.');
    $_SESSION['error'] = 'Payment verification is not configured.';
    redirect('../views/payment_failed.php');
}

// Verify the transaction directly with Paystack.
$url = 'https://api.paystack.co/transaction/verify/'
     . rawurlencode($reference);

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Accept: application/json'
    ],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

curl_close($ch);

if ($response === false || $curlError !== '' || $httpCode !== 200) {
    error_log('Paystack verification request failed: ' . $curlError);
    $_SESSION['error'] = 'We could not verify your payment. Please contact support before retrying.';
    redirect('../views/payment_failed.php');
}

$data = json_decode($response, true);

if (
    !is_array($data) ||
    empty($data['status']) ||
    ($data['data']['status'] ?? '') !== 'success' ||
    ($data['data']['currency'] ?? '') !== 'GHS' ||
    strtolower($data['data']['customer']['email'] ?? '') !==
        strtolower($customer_email)
) {
    $_SESSION['error'] = 'Payment could not be verified.';
    redirect('../views/payment_failed.php');
}

// Paystack amounts are in pesewas. Compare against the current cart total.
$controller = new CartController();
$cartTotal = (float) $controller->getCartTotal($ip, $customer_id);
$expectedPesewas = (int) round($cartTotal * 100);
$paidPesewas = (int) ($data['data']['amount'] ?? 0);

if (
    $expectedPesewas <= 0 ||
    $paidPesewas !== $expectedPesewas
) {
    $_SESSION['error'] = 'The payment amount does not match your order.';
    redirect('../views/payment_failed.php');
}

// Record the order only after successful verification.
$order_id = $controller->processPayment(
    $customer_id,
    $ip,
    $reference,
    $cartTotal
);

if (!$order_id) {
    $_SESSION['error'] = 'Payment was received, but the order could not be recorded. Contact support and provide your payment reference: ' . $reference;
    redirect('../views/payment_failed.php');
}

// Save the order ID for the success page.
$_SESSION['last_order_id'] = (int) $order_id;

redirect('../views/payment_success.php?order_id=' . (int) $order_id);
