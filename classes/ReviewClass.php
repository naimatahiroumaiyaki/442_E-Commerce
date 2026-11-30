
<?php

require_once __DIR__ . '/../core/db_class.php';

class ReviewClass extends Database
{
    // Check whether a customer has purchased a product
    public function hasPurchasedProduct($customer_id, $product_id)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM orders o
                JOIN orderdetails od
                    ON o.order_id = od.order_id
                WHERE o.customer_id = ?
                AND od.product_id = ?
                AND o.order_status = 'paid'";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $customer_id, $product_id);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $result['total'] > 0;
    }

    // Get a customer's existing review for a product
    public function getReviewByCustomer($customer_id, $product_id)
    {
        $sql = "SELECT *
                FROM product_reviews
                WHERE customer_id = ?
                AND product_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $customer_id, $product_id);
        $stmt->execute();

        $review = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $review;
    }

    // Add a new review
    public function addReview($customer_id, $product_id, $rating, $review_text)
    {
        $sql = "INSERT INTO product_reviews
                (customer_id, product_id, rating, review_text)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            "iiis",
            $customer_id,
            $product_id,
            $rating,
            $review_text
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    // Update an existing review
    public function updateReview($customer_id, $product_id, $rating, $review_text)
    {
        $sql = "UPDATE product_reviews
                SET rating = ?, review_text = ?
                WHERE customer_id = ?
                AND product_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            "isii",
            $rating,
            $review_text,
            $customer_id,
            $product_id
        );

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    // Get all reviews for a product
    public function getReviewsByProduct($product_id)
    {
        $sql = "SELECT pr.*, c.customer_name
                FROM product_reviews pr
                JOIN customer c
                    ON pr.customer_id = c.customer_id
                WHERE pr.product_id = ?
                ORDER BY pr.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $reviews;
    }

    // Get average rating and total number of reviews
    public function getProductRatingSummary($product_id)
    {
        $sql = "SELECT
                    AVG(rating) AS average_rating,
                    COUNT(*) AS total_reviews
                FROM product_reviews
                WHERE product_id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        $summary = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $summary;
    }
}

?>
