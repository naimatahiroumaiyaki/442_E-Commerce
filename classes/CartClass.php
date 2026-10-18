
<?php

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    // Get cart items belonging to the current visitor or customer
    public function getCartItems($ip, $customer_id = null)
    {
        if ($customer_id !== null) {
            $sql = "SELECT cart.*, products.product_title,
                           products.product_price, products.product_image
                    FROM cart
                    JOIN products ON cart.p_id = products.product_id
                    WHERE cart.c_id = ?";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $customer_id);
        } else {
            $sql = "SELECT cart.*, products.product_title,
                           products.product_price, products.product_image
                    FROM cart
                    JOIN products ON cart.p_id = products.product_id
                    WHERE cart.ip_add = ?
                    AND (cart.c_id IS NULL OR cart.c_id = 0)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $ip);
        }

        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $items;
    }

    // Check whether a product already exists in this cart
    public function isInCart($product_id, $ip, $customer_id = null)
    {
        if ($customer_id !== null) {
            $sql = "SELECT 1 FROM cart WHERE p_id = ? AND c_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $product_id, $customer_id);
        } else {
            $sql = "SELECT 1 FROM cart
                    WHERE p_id = ? AND ip_add = ?
                    AND (c_id IS NULL OR c_id = 0)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("is", $product_id, $ip);
        }

        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    // Add a product, increasing its quantity if it already exists
    public function addToCart($product_id, $qty, $ip, $customer_id = null)
    {
        if ($product_id <= 0 || $qty < 1 || $qty > 20) {
            return false;
        }

        $this->conn->begin_transaction();

        try {
            if ($customer_id !== null) {
                $sql = "SELECT qty FROM cart
                        WHERE p_id = ? AND c_id = ? FOR UPDATE";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("ii", $product_id, $customer_id);
            } else {
                $sql = "SELECT qty FROM cart
                        WHERE p_id = ? AND ip_add = ?
                        AND (c_id IS NULL OR c_id = 0)
                        FOR UPDATE";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("is", $product_id, $ip);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();

            if ($row) {
                $new_qty = (int) $row['qty'] + $qty;

                if ($new_qty > 20) {
                    $this->conn->rollback();
                    return false;
                }

                if ($customer_id !== null) {
                    $sql = "UPDATE cart SET qty = ?
                            WHERE p_id = ? AND c_id = ?";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bind_param("iii", $new_qty, $product_id, $customer_id);
                } else {
                    $sql = "UPDATE cart SET qty = ?
                            WHERE p_id = ? AND ip_add = ?
                            AND (c_id IS NULL OR c_id = 0)";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bind_param("iis", $new_qty, $product_id, $ip);
                }

                $stmt->execute();
                $stmt->close();
            } else {
                if ($customer_id !== null) {
                    $sql = "INSERT INTO cart (p_id, ip_add, c_id, qty)
                            VALUES (?, ?, ?, ?)";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bind_param("isii", $product_id, $ip, $customer_id, $qty);
                } else {
                    $sql = "INSERT INTO cart (p_id, ip_add, c_id, qty)
                            VALUES (?, ?, NULL, ?)";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bind_param("isi", $product_id, $ip, $qty);
                }

                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();
            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log("Add to cart failed: " . $e->getMessage());
            return false;
        }
    }

    // Update quantity
    public function updateQty($product_id, $new_qty, $ip, $customer_id = null)
    {
        if ($product_id <= 0 || $new_qty < 1 || $new_qty > 20) {
            return false;
        }

        if ($customer_id !== null) {
            $sql = "UPDATE cart SET qty = ? WHERE p_id = ? AND c_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iii", $new_qty, $product_id, $customer_id);
        } else {
            $sql = "UPDATE cart SET qty = ?
                    WHERE p_id = ? AND ip_add = ?
                    AND (c_id IS NULL OR c_id = 0)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iis", $new_qty, $product_id, $ip);
        }

        $success = $stmt->execute() && $stmt->affected_rows >= 0;
        $stmt->close();

        return $success;
    }

    // Remove a product from the current cart
    public function removeFromCart($product_id, $ip, $customer_id = null)
    {
        if ($customer_id !== null) {
            $sql = "DELETE FROM cart WHERE p_id = ? AND c_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $product_id, $customer_id);
        } else {
            $sql = "DELETE FROM cart
                    WHERE p_id = ? AND ip_add = ?
                    AND (c_id IS NULL OR c_id = 0)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("is", $product_id, $ip);
        }

        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    // Count product rows in the current cart
    public function getCartCount($ip, $customer_id = null)
    {
        if ($customer_id !== null) {
            $sql = "SELECT COUNT(*) AS total FROM cart WHERE c_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $customer_id);
        } else {
            $sql = "SELECT COUNT(*) AS total FROM cart
                    WHERE ip_add = ?
                    AND (c_id IS NULL OR c_id = 0)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $ip);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) $row['total'];
    }

    // Calculate the total price
    public function getCartTotal($ip, $customer_id = null)
    {
        $items = $this->getCartItems($ip, $customer_id);
        $total = 0;

        foreach ($items as $item) {
            $total += (int) $item['qty'] * (float) $item['product_price'];
        }

        return $total;
    }

    // Attach a guest's existing cart to the customer after login
    public function mergeGuestCart($customer_id, $ip)
    {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT p_id, qty FROM cart
                 WHERE ip_add = ?
                 AND (c_id IS NULL OR c_id = 0)
                 FOR UPDATE"
            );
            $stmt->bind_param("s", $ip);
            $stmt->execute();
            $guestItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            foreach ($guestItems as $item) {
                $product_id = (int) $item['p_id'];
                $qty = (int) $item['qty'];

                $stmt = $this->conn->prepare(
                    "SELECT qty FROM cart
                     WHERE p_id = ? AND c_id = ? FOR UPDATE"
                );
                $stmt->bind_param("ii", $product_id, $customer_id);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($existing) {
                    $combined = min(20, (int) $existing['qty'] + $qty);

                    $stmt = $this->conn->prepare(
                        "UPDATE cart SET qty = ?
                         WHERE p_id = ? AND c_id = ?"
                    );
                    $stmt->bind_param("iii", $combined, $product_id, $customer_id);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $this->conn->prepare(
                        "DELETE FROM cart
                         WHERE p_id = ? AND ip_add = ?
                         AND (c_id IS NULL OR c_id = 0)"
                    );
                    $stmt->bind_param("is", $product_id, $ip);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $stmt = $this->conn->prepare(
                        "UPDATE cart SET c_id = ?
                         WHERE p_id = ? AND ip_add = ?
                         AND (c_id IS NULL OR c_id = 0)"
                    );
                    $stmt->bind_param("iis", $customer_id, $product_id, $ip);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $this->conn->commit();
            return true;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log("Guest cart merge failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Record an order after the payment has been verified by Paystack.
     * $amount is in Ghana cedis (GHS), not pesewas.
     */
    public function processPayment($customer_id, $ip, $reference, $amount)
    {
        if ((int) $customer_id <= 0 || (float) $amount <= 0) {
            return false;
        }

        $this->conn->begin_transaction();

        try {
            // Lock this customer's cart rows during order creation.
            $stmt = $this->conn->prepare(
                "SELECT c.p_id, c.qty, p.product_price
                 FROM cart c
                 JOIN products p ON c.p_id = p.product_id
                 WHERE c.c_id = ?
                 FOR UPDATE"
            );
            $stmt->bind_param("i", $customer_id);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            if (empty($items)) {
                throw new Exception("The customer's cart is empty.");
            }

            // Calculate the amount from the current database prices.
            $cartTotal = 0;

            foreach ($items as $item) {
                $cartTotal +=
                    (int) $item['qty'] * (float) $item['product_price'];
            }

            // Compare amounts in pesewas to avoid floating-point issues.
            if ((int) round($cartTotal * 100) !==
                (int) round((float) $amount * 100)) {
                throw new Exception("The payment amount does not match the cart total.");
            }

            // Generate an invoice number.
            $invoice_no = random_int(100000, 999999);
            $order_date = date('Y-m-d');
            $order_status = 'paid';

            $stmt = $this->conn->prepare(
                "INSERT INTO orders
                    (customer_id, invoice_no, order_date, order_status)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "iiss",
                $customer_id,
                $invoice_no,
                $order_date,
                $order_status
            );
            $stmt->execute();

            $order_id = (int) $this->conn->insert_id;
            $stmt->close();

            // Copy the purchased products into orderdetails.
            $stmt = $this->conn->prepare(
                "INSERT INTO orderdetails (order_id, product_id, qty)
                 VALUES (?, ?, ?)"
            );

            foreach ($items as $item) {
                $product_id = (int) $item['p_id'];
                $qty = (int) $item['qty'];

                $stmt->bind_param(
                    "iii",
                    $order_id,
                    $product_id,
                    $qty
                );
                $stmt->execute();
            }

            $stmt->close();

            // Remove only this customer's cart items.
            $stmt = $this->conn->prepare(
                "DELETE FROM cart WHERE c_id = ?"
            );
            $stmt->bind_param("i", $customer_id);
            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

            return $order_id;

        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log("Order creation failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve an order, its customer, and its purchased products.
     */
    public function getOrderById($order_id)
    {
        $sql = "SELECT
                    o.order_id,
                    o.customer_id,
                    o.invoice_no,
                    o.order_date,
                    o.order_status,
                    od.product_id,
                    od.qty,
                    p.product_title,
                    p.product_price,
                    p.product_image
                FROM orders o
                LEFT JOIN orderdetails od
                    ON o.order_id = od.order_id
                LEFT JOIN products p
                    ON od.product_id = p.product_id
                WHERE o.order_id = ?
                ORDER BY od.product_id";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $result;
    }

}
