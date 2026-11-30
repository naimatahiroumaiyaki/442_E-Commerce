
<?php

require_once __DIR__ . '/../classes/ReviewClass.php';

class ReviewController
{
    private $review;

    public function __construct()
    {
        $this->review = new ReviewClass();
    }

    // Check whether a customer has purchased a product
    public function hasPurchasedProduct($customer_id, $product_id)
    {
        return $this->review->hasPurchasedProduct(
            $customer_id,
            $product_id
        );
    }

    // Get a customer's existing review
    public function getReviewByCustomer($customer_id, $product_id)
    {
        return $this->review->getReviewByCustomer(
            $customer_id,
            $product_id
        );
    }

    // Submit a new review
    public function addReview($customer_id, $product_id, $rating, $review_text)
    {
        return $this->review->addReview(
            $customer_id,
            $product_id,
            $rating,
            $review_text
        );
    }

    // Edit an existing review
    public function updateReview($customer_id, $product_id, $rating, $review_text)
    {
        return $this->review->updateReview(
            $customer_id,
            $product_id,
            $rating,
            $review_text
        );
    }

    // Get all reviews for a product
    public function getReviewsByProduct($product_id)
    {
        return $this->review->getReviewsByProduct($product_id);
    }

    // Get the average rating and total reviews
    public function getProductRatingSummary($product_id)
    {
        return $this->review->getProductRatingSummary($product_id);
    }
}

?>
