
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/login.php');
}

// Get form data
$email = trim(strip_tags($_POST['email'] ?? ''));
$pass = $_POST['pass'] ?? '';

// Validate fields
if ($email === '' || $pass === '') {
    $_SESSION['error'] = 'Email and password are required.';
    redirect('../views/login.php');
}

// Authenticate customer
$controller = new CustomerController();
$result = $controller->login($email, $pass);

if (isset($result['customer_id'])) {

    // Save customer details in the session
    session_regenerate_id(true);

    $_SESSION['customer_id'] = (int) $result['customer_id'];
    $_SESSION['customer_name'] = $result['customer_name'];
    $_SESSION['customer_email'] = $result['customer_email'];
    $_SESSION['user_role'] = $result['user_role'];

    // Merge the guest cart into this customer's cart
    $cartController = new CartController();

    if (!$cartController->mergeGuestCart(
        (int) $_SESSION['customer_id'],
        get_ip()
    )) {
        error_log('Guest cart merge failed after customer login.');
    }

    redirect('../index.php');
}

// Login failed
$_SESSION['error'] = $result['error'] ?? 'Invalid email or password.';
redirect('../views/login.php');
?>