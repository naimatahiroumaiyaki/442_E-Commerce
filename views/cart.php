<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

$ip = get_ip();
$customer_id = is_logged_in()
    ? (int) $_SESSION['customer_id']
    : null;

$cartController = new CartController();

$cartItems = $cartController->getCartItems($ip, $customer_id);
$cartTotal = $cartController->getCartTotal($ip, $customer_id);

include __DIR__ . '/layout/header.php';
?>

<style>
    .cart-page {
        max-width: 1150px;
        margin: 50px auto;
        padding: 20px;
    }

    .cart-page h1 {
        color: #241b16;
        margin-bottom: 30px;
    }

    .cart-table-wrapper {
        overflow-x: auto;
    }

    .cart-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .cart-table th,
    .cart-table td {
        padding: 18px 15px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }

    .cart-table th {
        background: #f7f3ee;
        color: #241b16;
    }

    .cart-product {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .cart-product img {
        width: 85px;
        height: 95px;
        object-fit: contain;
        background: #e7d4bc;
        border-radius: 6px;
        padding: 5px;
    }

    .cart-product-name {
        font-weight: 600;
        color: #241b16;
    }

    .cart-quantity {
        width: 75px;
        padding: 9px;
        border: 1px solid #aa8a68;
        border-radius: 4px;
    }

    .cart-button {
        display: inline-block;
        padding: 10px 15px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
        margin: 3px;
    }

    .update-button {
        background: #f4b694;
        color: white;
    }

    .remove-button {
        background: #dc2626;
        color: white;
    }

    .continue-button {
        background: #c3a279;
        color: #241b16;
    }

    .checkout-button {
        background: #b68a54;
        color: white;
    }

    .cart-summary {
        margin-top: 30px;
        text-align: right;
        padding: 25px;
        background: #f7f3ee;
        border-radius: 8px;
    }

    .cart-summary h2 {
        color: #96754d;
        margin-bottom: 20px;
    }

    .empty-cart {
        padding: 50px 20px;
        text-align: center;
        background: #f7f3ee;
        border-radius: 8px;
    }

    .empty-cart p {
        color: #666;
        margin-bottom: 20px;
    }

    @media (max-width: 700px) {
        .cart-page {
            padding: 12px;
        }

        .cart-table th,
        .cart-table td {
            padding: 10px;
        }

        .cart-product img {
            width: 60px;
            height: 70px;
        }
    }
</style>

<main class="cart-page">

    <h1>Shopping Cart</h1>

    <?php if (empty($cartItems)): ?>

        <div class="empty-cart">
            <h2>Your cart is empty</h2>

            <p>
                You haven't added any perfumes to your shopping cart yet.
            </p>

            <a
                class="cart-button checkout-button"
                href="<?= htmlspecialchars($base_url) ?>/index.php"
            >
                Browse Perfumes
            </a>
        </div>

    <?php else: ?>

        <div class="cart-table-wrapper">

            <table class="cart-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cartItems as $item): ?>

                        <?php
                        $productName = $item['product_title'];
                        $unitPrice = (float) $item['product_price'];
                        $quantity = (int) $item['qty'];
                        $subtotal = $unitPrice * $quantity;

                        $imageName = basename(
                            $item['product_image'] ?? ''
                        );

                        $imagePath = __DIR__
                            . '/../images/products/'
                            . $imageName;

                        $imageUrl = $base_url
                            . '/images/products/'
                            . rawurlencode($imageName);
                        ?>

                        <tr>

                            <td>
                                <div class="cart-product">

                                    <?php if (
                                        $imageName !== ''
                                        && is_file($imagePath)
                                    ): ?>

                                        <img
                                            src="<?= htmlspecialchars($imageUrl) ?>"
                                            alt="<?= htmlspecialchars($productName) ?>"
                                        >

                                    <?php endif; ?>

                                    <span class="cart-product-name">
                                        <?= htmlspecialchars($productName) ?>
                                    </span>

                                </div>
                            </td>

                            <td>
                                GHS <?= number_format($unitPrice, 2) ?>
                            </td>


                            <td>
                                <form
                                    method="POST"
                                    action="<?= htmlspecialchars($base_url) ?>/actions/update_qty_action.php"
                                    style="display: flex; align-items: center; gap: 8px;"
                                >
                                    <input
                                        type="number"
                                        class="cart-quantity"
                                        name="qty[]"
                                        value="<?= (int) $quantity ?>"
                                        min="1"
                                        max="20"
                                        required
                                    >

                                    <input
                                        type="hidden"
                                        name="update[]"
                                        value="<?= (int) $item['p_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="cart-button update-button"
                                    >
                                        Update
                                    </button>
                                </form>
                            </td>


                            <td>
                                GHS <?= number_format($subtotal, 2) ?>
                            </td>

                            <td>
                                <form
                                    method="POST"
                                    action="<?= htmlspecialchars($base_url) ?>/actions/remove_from_cart_action.php"
                                >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= (int) $item['p_id'] ?>"
                                    >

                                    <button
                                        class="cart-button remove-button"
                                        type="submit"
                                        onclick="return confirm('Remove this perfume from your cart?');"
                                    >
                                        Remove
                                    </button>

                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="cart-summary">

            <h2>
                Total:
                GHS <?= number_format((float) $cartTotal, 2) ?>
            </h2>

            <a
                class="cart-button continue-button"
                href="<?= htmlspecialchars($base_url) ?>/index.php"
            >
                Continue Shopping
            </a>

            <a
                class="cart-button checkout-button"
                href="<?= htmlspecialchars($base_url) ?>/views/checkout.php"
            >
                Checkout
            </a>

        </div>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>