
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to view your order.';
    redirect('../views/login.php');
}

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

$order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$order_id || $order_id <= 0) {
    $_SESSION['error'] = 'Invalid order number.';
    redirect('../index.php');
}

// Only allow the customer who placed the order to view it.
if (
    !isset($_SESSION['last_order_id']) ||
    (int) $_SESSION['last_order_id'] !== $order_id
) {
    $_SESSION['error'] = 'You cannot access this invoice.';
    redirect('../index.php');
}

$controller = new CartController();
$orderItems = $controller->getOrderById($order_id);

if (empty($orderItems) ||
    (int) $orderItems[0]['customer_id'] !== (int) $_SESSION['customer_id'] ||
    $orderItems[0]['order_status'] !== 'paid') {
    $_SESSION['error'] = 'The order could not be found.';
    redirect('../index.php');
}

$firstItem = $orderItems[0];
$invoiceTotal = 0;

foreach ($orderItems as $item) {
    $invoiceTotal +=
        (int) $item['qty'] * (float) $item['product_price'];
}

include __DIR__ . '/layout/header.php';
?>

<style>
    .invoice-page {
        max-width: 950px;
        margin: 40px auto;
        padding: 25px;
    }

    .invoice-box {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 30px;
    }

    .invoice-success {
        color: #15803d;
        margin-bottom: 20px;
    }

    .invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
    }

    .invoice-table th,
    .invoice-table td {
        padding: 13px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }

    .invoice-table th {
        background: #f7f3ee;
    }

    .invoice-total {
        text-align: right;
        margin-top: 25px;
        color: #96754d;
    }

    .invoice-button {
        display: inline-block;
        padding: 12px 18px;
        margin-top: 20px;
        background: #96754d;
        color: white;
        text-decoration: none;
        border-radius: 4px;
    }
</style>

<main class="invoice-page">
    <div class="invoice-box">
        <h1 class="invoice-success">Payment Successful</h1>
        <p>Thank you for your purchase. Your order has been recorded.</p>

        <p>
            <strong>Order Number:</strong>
            <?= (int) $firstItem['order_id'] ?>
        </p>

        <p>
            <strong>Invoice Number:</strong>
            <?= htmlspecialchars((string) $firstItem['invoice_no']) ?>
        </p>

        <p>
            <strong>Order Date:</strong>
            <?= htmlspecialchars($firstItem['order_date']) ?>
        </p>

        <p>
            <strong>Status:</strong>
            <?= htmlspecialchars($firstItem['order_status']) ?>
        </p>

        <div style="overflow-x:auto;">
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <?php
                        $unitPrice = (float) $item['product_price'];
                        $quantity = (int) $item['qty'];
                        $subtotal = $unitPrice * $quantity;
                        ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars(
                                    $item['product_title'] ?? 'Product unavailable'
                                ) ?>
                            </td>
                            <td>GHS <?= number_format($unitPrice, 2) ?></td>
                            <td><?= $quantity ?></td>
                            <td>GHS <?= number_format($subtotal, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="invoice-total">
            Invoice Total: GHS <?= number_format($invoiceTotal, 2) ?>
        </h2>

        <a class="invoice-button"
           href="<?= htmlspecialchars($base_url) ?>/index.php">
            Continue Shopping
        </a>
    </div>
</main>

<?php include __DIR__ . '/layout/footer.php'; ?>
