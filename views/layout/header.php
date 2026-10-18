<?php
require_once __DIR__ . "/../../core/core.php";
require_once __DIR__ . "/../../controllers/CartController.php";

$base_url = "/~naima.maiyaki/ECommerce_Labs/shoppn";

$ip = get_ip();
$cartController = new CartController();

// Identify the current customer, if logged in
$customer_id = is_logged_in()
    ? (int) $_SESSION['customer_id']
    : null;

// Get the correct cart for  customer
$cartCount = $cartController->getCartCount($ip, $customer_id);
$cartTotal = $cartController->getCartTotal($ip, $customer_id);
?>

<style>
    .main-header {
        background: white;
        border-bottom: 1px solid #e5e7eb;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .main-nav {
        max-width: 1200px;
        margin: 0 auto;
        padding: 16px 25px;
        display: flex;
        align-items: center;
        gap: 25px;
        flex-wrap: wrap;
    }

    .nav-logo {
        margin-right: auto;
        font-size: 22px;
        font-weight: 700;
        color: #111827;
        text-decoration: none;
    }

    .nav-logo span {
        color: #b17224;
    }

    .main-nav a {
        color: #374151;
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        transition: 0.2s;
    }

    .main-nav a:hover {
        color: #b96e22;
    }

    .welcome-user {
        color: #6b7280;
        font-size: 15px;
    }

    .logout-link {
        color: #dc2626 !important;
    }

    .logout-link:hover {
        color: #b91c1c !important;
    }

    .admin-link {
        color: #cb8125 !important;
    }

    .cart-summary {
        width: 100%;
        padding: 12px 25px;
        background: #f8f5f0;
        border-top: 1px solid #eee5da;
        text-align: center;
        color: #241b16;
        font-size: 14px;
    }

    .cart-summary a {
        color: #96754d;
        font-weight: 700;
        text-decoration: none;
        margin-left: 8px;
    }

    .cart-summary a:hover {
        text-decoration: underline;
    }

    .cart-message {
        max-width: 1200px;
        margin: 15px auto;
        padding: 12px 18px;
        border-radius: 5px;
    }

    .cart-success {
        background: #d4edda;
        color: #155724;
    }

    .cart-error {
        background: #f8d7da;
        color: #721c24;
    }

    @media (max-width: 700px) {
        .main-nav {
            gap: 15px;
        }

        .nav-logo {
            width: 100%;
            margin-right: 0;
        }
    }


</style>

<header class="main-header">

    <nav class="main-nav">

        <a href="<?= htmlspecialchars($base_url) ?>/index.php"
           class="nav-logo">
            Ecom <span>LAB</span>
        </a>

        <a href="<?= htmlspecialchars($base_url) ?>/index.php">
            Home
        </a>

        <?php if (!is_logged_in()): ?>

            <a href="<?= htmlspecialchars($base_url) ?>/views/register.php">
                Register
            </a>

            <a href="<?= htmlspecialchars($base_url) ?>/views/login.php">
                Login
            </a>

        <?php else: ?>

            <span class="welcome-user">
                Hi,
                <?= htmlspecialchars($_SESSION['customer_name'] ?? 'Customer') ?>
            </span>

            <a href="<?= htmlspecialchars($base_url) ?>/views/account/my_account.php">
                My Account
            </a>

            <?php if (is_admin()): ?>

                <a class="admin-link"
                   href="<?= htmlspecialchars($base_url) ?>/views/admin/brand.php">
                    Add Brand
                </a>

                <a class="admin-link"
                   href="<?= htmlspecialchars($base_url) ?>/views/admin/category.php">
                    Add Category
                </a>

                <a class="admin-link"
                   href="<?= htmlspecialchars($base_url) ?>/views/admin/product.php">
                    Add Product
                </a>

                <a class="admin-link"
                   href="<?= htmlspecialchars($base_url) ?>/views/admin/product_list.php">
                    Product List
                </a>

            <?php endif; ?>

            <a class="logout-link"
               href="<?= htmlspecialchars($base_url) ?>/logout.php">
                Logout
            </a>

        <?php endif; ?>

    </nav>


    <div class="cart-summary">
        Shopping Cart —
        Total Items: <?= (int) $cartCount ?>
        |
        Total Price: GHS <?= number_format((float) $cartTotal, 2) ?>
        <?php
        $current_page = basename($_SERVER['SCRIPT_NAME']);
        ?>

        <?php if ($current_page !== 'cart.php'): ?>
            <a href="<?= htmlspecialchars($base_url) ?>/views/cart.php">
                Go to Cart
            </a>
        <?php endif; ?>
    </div>


</header>

<?php if (isset($_SESSION['success'])): ?>

    <div class="cart-message cart-success">
        <?= htmlspecialchars($_SESSION['success']) ?>
    </div>

    <?php unset($_SESSION['success']); ?>

<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>

    <div class="cart-message cart-error">
        <?= htmlspecialchars($_SESSION['error']) ?>
    </div>

    <?php unset($_SESSION['error']); ?>

<?php endif; ?>