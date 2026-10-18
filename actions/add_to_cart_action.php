
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

if (!isset($_GET['add_cart']) || !ctype_digit((string) $_GET['add_cart'])) {
    redirect($base_url . '/index.php');
}

$product_id = (int) $_GET['add_cart'];
$qty = isset($_GET['quantity']) && ctype_digit((string) $_GET['quantity'])
    ? (int) $_GET['quantity']
    : 1;

$product_url = $base_url . '/views/single_product.php?pro_id=' . $product_id;

if ($qty < 1 || $qty > 20) {
    $_SESSION['error'] = 'Quantity must be between 1 and 20.';
    redirect($product_url);
}

$ip = get_ip();
$customer_id = is_logged_in() ? (int) $_SESSION['customer_id'] : null;

$controller = new CartController();

if ($controller->addToCart($product_id, $qty, $ip, $customer_id)) {
    $_SESSION['success'] = 'Product added to your cart.';
} else {
    $_SESSION['error'] = 'Unable to add the product. The quantity may exceed 20.';
}

redirect($product_url);
