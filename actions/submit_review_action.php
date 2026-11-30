
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

// Customer must be logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to submit a review.';
    redirect('../views/login.php');
}

// Validate CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['error'] = 'Invalid request. Please try again.';
    redirect('../views/single_product.php?pro_id=' . (int)($_POST['product_id'] ?? 0));
}

// Get submitted values
$customer_id = (int) $_SESSION['customer_id'];
$product_id = (int) ($_POST['product_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 0);
$review_text = trim($_POST['review_text'] ?? '');

// Validate product ID
if ($product_id <= 0) {
    $_SESSION['error'] = 'Invalid product.';
    redirect('../index.php');
}

// Validate rating and review text
if ($rating < 1 || $rating > 5 || $review_text === '') {
    $_SESSION['error'] = 'Please provide a rating and write your review.';
    redirect('../views/single_product.php?pro_id=' . $product_id);
}

// Connect to review controller
$reviewController = new ReviewController();

// Verify paid purchase
if (!$reviewController->hasPurchasedProduct($customer_id, $product_id)) {
    $_SESSION['error'] = 'You must purchase this product before reviewing it.';
    redirect('../views/single_product.php?pro_id=' . $product_id);
}

// Check whether the customer already has a review
$existingReview = $reviewController->getReviewByCustomer(
    $customer_id,
    $product_id
);

if ($existingReview) {
    $success = $reviewController->updateReview(
        $customer_id,
        $product_id,
        $rating,
        $review_text
    );
} else {
    $success = $reviewController->addReview(
        $customer_id,
        $product_id,
        $rating,
        $review_text
    );
}

// Set feedback message
if ($success) {
    $_SESSION['success'] = $existingReview
        ? 'Your review has been updated successfully.'
        : 'Your review has been submitted successfully.';
} else {
    $_SESSION['error'] = 'Something went wrong. Please try again.';
}

// Return to product page
redirect('../views/single_product.php?pro_id=' . $product_id);

?>
