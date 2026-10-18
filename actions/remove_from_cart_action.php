
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($base_url . '/views/cart.php');
}

// Validate the product ID.
if (
    !isset($_POST['product_id']) ||
    !is_scalar($_POST['product_id']) ||
    filter_var($_POST['product_id'], FILTER_VALIDATE_INT) === false ||
    (int) $_POST['product_id'] <= 0
) {
    $_SESSION['error'] = 'Invalid product selected.';
    redirect($base_url . '/views/cart.php');
}

$product_id = (int) $_POST['product_id'];
$ip = get_ip();

// Logged-in customer: use customer ID.
// Guest visitor: use IP address and guest-cart conditions.
$customer_id = is_logged_in()
    ? (int) $_SESSION['customer_id']
    : null;

$controller = new CartController();

// Check the correct cart.
if (!$controller->isInCart($product_id, $ip, $customer_id)) {
    $_SESSION['error'] = 'This product is not in your cart.';
    redirect($base_url . '/views/cart.php');
}

// Remove from the correct cart.
if ($controller->removeFromCart($product_id, $ip, $customer_id)) {
    $_SESSION['success'] = 'Product removed from your cart.';
} else {
    $_SESSION['error'] = 'Unable to remove the product. Please try again.';
}

redirect($base_url . '/views/cart.php');
?>
