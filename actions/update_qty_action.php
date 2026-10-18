
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';
$cart_url = $base_url . '/views/cart.php';

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($cart_url);
}

// Validate submitted arrays
if (
    !isset($_POST['qty'], $_POST['update']) ||
    !is_array($_POST['qty']) ||
    !is_array($_POST['update'])
) {
    $_SESSION['error'] = 'Invalid cart update request.';
    redirect($cart_url);
}

$quantities = $_POST['qty'];
$product_ids = $_POST['update'];

if (
    count($quantities) === 0 ||
    count($quantities) !== count($product_ids)
) {
    $_SESSION['error'] = 'The submitted cart information is incomplete.';
    redirect($cart_url);
}

// Validate all submitted products and quantities first
$updates = [];

foreach ($product_ids as $index => $product_id) {
    if (
        !is_scalar($product_id) ||
        filter_var($product_id, FILTER_VALIDATE_INT) === false ||
        (int) $product_id <= 0 ||
        !array_key_exists($index, $quantities) ||
        !is_scalar($quantities[$index]) ||
        filter_var($quantities[$index], FILTER_VALIDATE_INT) === false ||
        (int) $quantities[$index] < 1 ||
        (int) $quantities[$index] > 20
    ) {
        $_SESSION['error'] =
            'Each product must have a quantity between 1 and 20.';
        redirect($cart_url);
    }

    $updates[] = [
        'product_id' => (int) $product_id,
        'quantity' => (int) $quantities[$index]
    ];
}

// Identify the current visitor
$ip = get_ip();
$customer_id = is_logged_in()
    ? (int) $_SESSION['customer_id']
    : null;

$controller = new CartController();

// Confirm every product belongs to this visitor's cart
foreach ($updates as $update) {
    if (
        !$controller->isInCart(
            $update['product_id'],
            $ip,
            $customer_id
        )
    ) {
        $_SESSION['error'] =
            'One of the selected products is not in your cart.';
        redirect($cart_url);
    }
}

// Apply quantity updates
foreach ($updates as $update) {
    if (
        !$controller->updateQty(
            $update['product_id'],
            $update['quantity'],
            $ip,
            $customer_id
        )
    ) {
        $_SESSION['error'] =
            'Unable to update one or more quantities.';
        redirect($cart_url);
    }
}

$_SESSION['success'] = 'Cart quantities updated successfully.';
redirect($cart_url);
