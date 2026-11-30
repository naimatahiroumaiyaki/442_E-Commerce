
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/ReviewController.php';

$base_url = '/~naima.maiyaki/ECommerce_Labs/shoppn';

// Validate product ID
if (!isset($_GET['pro_id']) || !is_numeric($_GET['pro_id'])) {
    redirect($base_url . '/index.php');
}

$product_id = (int) $_GET['pro_id'];

$controller = new ProductController();
$product = $controller->getProductById($product_id);

// Initialize review variables
$reviews = [];
$ratingSummary = [
    'average_rating' => 0,
    'total_reviews' => 0
];

$canReview = false;
$existingReview = null;

if (!$product) {
    http_response_code(404);
    $not_found = true;
} else {
    $not_found = false;

    // Initialize Review Controller
    $reviewController = new ReviewController();

    // Get product rating summary
    $ratingSummary = $reviewController->getProductRatingSummary($product_id);

    // Get all customer reviews
    $reviews = $reviewController->getReviewsByProduct($product_id);

    // Check customer purchase and existing review
    if (is_logged_in()) {

        $customer_id = (int) $_SESSION['customer_id'];

        $canReview = $reviewController->hasPurchasedProduct(
            $customer_id,
            $product_id
        );

        if ($canReview) {
            $existingReview = $reviewController->getReviewByCustomer(
                $customer_id,
                $product_id
            );
        }
    }

    // Generate CSRF security token
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Retrieve feedback messages
$successMessage = $_SESSION['success'] ?? '';
$errorMessage = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

include __DIR__ . '/layout/header.php';
?>

<style>
.product-page {
    max-width: 1100px;
    margin: 55px auto;
    padding: 25px;
}

.product-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 55px;
    align-items: center;
}

.product-image {
    background: #eae0d4;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
}

.product-image img {
    width: 100%;
    max-width: 430px;
    height: 450px;
    object-fit: contain;
}

.product-details .brand {
    color: #96754d;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 13px;
}

.product-details h1 {
    font-size: 36px;
    margin: 15px 0;
    color: #241b16;
}

.product-price {
    font-size: 28px;
    color: #96754d;
    font-weight: bold;
    margin: 20px 0;
}

.product-description {
    line-height: 1.8;
    color: #666;
    margin: 20px 0;
}

.product-category {
    color: #777;
    margin-bottom: 20px;
}

.quantity-input {
    width: 75px;
    padding: 12px;
    margin: 15px 10px 20px 0;
    border: 1px solid #f2e2ce;
    border-radius: 4px;
}

.add-cart-button {
    display: inline-block;
    padding: 14px 28px;
    background: #241b16;
    color: white;
    border: none;
    text-decoration: none;
    cursor: pointer;
    transition: 0.3s;
}

.add-cart-button:hover {
    background: #96754d;
}

.back-link {
    display: inline-block;
    margin-top: 30px;
    color: #96754d;
    text-decoration: none;
}

.not-found {
    text-align: center;
    padding: 100px 20px;
}

/* Product Reviews */

.reviews-section {
    margin-top: 70px;
    padding-top: 40px;
    border-top: 1px solid #e5d8ca;
}

.reviews-section h2 {
    color: #241b16;
    font-size: 28px;
    margin-bottom: 20px;
}

.rating-summary {
    margin-bottom: 30px;
    color: #666;
}

.review-stars {
    color: #c08b35;
    font-size: 20px;
    letter-spacing: 3px;
}

.review-card {
    padding: 22px 0;
    border-bottom: 1px solid #eee;
}

.review-card h4 {
    margin: 8px 0;
    color: #241b16;
}

.review-date {
    font-size: 13px;
    color: #888;
}

.review-text {
    color: #666;
    line-height: 1.7;
    margin-top: 10px;
}

.review-form {
    background: #f8f4ef;
    padding: 25px;
    border-radius: 8px;
    margin: 30px 0;
}

.review-form h3 {
    color: #241b16;
}

.review-form label {
    display: block;
    margin: 15px 0 8px;
    color: #241b16;
    font-weight: bold;
}

.review-form select,
.review-form textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-family: inherit;
}

.review-form textarea {
    min-height: 120px;
    resize: vertical;
}

.review-submit {
    margin-top: 18px;
    padding: 13px 25px;
    background: #241b16;
    color: white;
    border: none;
    cursor: pointer;
}

.review-submit:hover {
    background: #96754d;
}

.review-message {
    padding: 12px 15px;
    margin: 20px 0;
    border-radius: 5px;
}

.review-success {
    background: #e8f5e9;
    color: #256029;
}

.review-error {
    background: #fdecea;
    color: #a12622;
}

.review-notice {
    color: #666;
    margin: 20px 0;
}

@media (max-width: 768px) {
    .product-container {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .product-image img {
        height: 320px;
    }

    .product-details h1 {
        font-size: 28px;
    }
}
</style>

<main class="product-page">

<?php if ($not_found): ?>

    <div class="not-found">
        <h2>Perfume Not Found</h2>
        <p>Sorry, this perfume is unavailable or may have been removed.</p>

        <a class="back-link"
           href="<?= htmlspecialchars($base_url) ?>/index.php">
            Return to Home
        </a>
    </div>

<?php else: ?>

    <!-- Product Details -->

    <div class="product-container">

        <div class="product-image">

            <?php
            $image_name = basename($product['product_image'] ?? '');
            $image_path = __DIR__ . '/../images/products/' . $image_name;
            ?>

            <?php if ($image_name !== '' && is_file($image_path)): ?>

                <img
                    src="<?= htmlspecialchars($base_url) ?>/images/products/<?= rawurlencode($image_name) ?>"
                    alt="<?= htmlspecialchars($product['product_title']) ?>"
                >

            <?php else: ?>

                <p>Product image unavailable.</p>

            <?php endif; ?>

        </div>

        <div class="product-details">

            <p class="brand">
                <?= htmlspecialchars($product['brand_name'] ?? 'Perfume') ?>
            </p>

            <h1>
                <?= htmlspecialchars($product['product_title']) ?>
            </h1>

            <p class="product-category">
                Category:
                <?= htmlspecialchars($product['cat_name'] ?? 'Fragrance') ?>
            </p>

            <p class="product-price">
                GHS <?= number_format((float) $product['product_price'], 2) ?>
            </p>

            <div class="product-description">
                <?= nl2br(htmlspecialchars(
                    $product['product_desc'] ?? 'No description available.'
                )) ?>
            </div>

            <!-- Add to Cart -->

            <form method="GET"
                  action="<?= htmlspecialchars($base_url) ?>/index.php">

                <input
                    type="hidden"
                    name="add_cart"
                    value="<?= (int) $product['product_id'] ?>"
                >

                <label for="quantity">Quantity:</label>

                <input
                    class="quantity-input"
                    type="number"
                    id="quantity"
                    name="quantity"
                    value="1"
                    min="1"
                    max="20"
                    required
                >

                <button type="submit" class="add-cart-button">
                    Add to Cart
                </button>

            </form>

            <a class="back-link"
               href="<?= htmlspecialchars($base_url) ?>/index.php">
                &larr; Continue Shopping
            </a>

        </div>

    </div>

    <!-- Product Reviews Section -->

    <section class="reviews-section">

        <h2>Customer Reviews</h2>

        <!-- Success and Error Messages -->

        <?php if ($successMessage): ?>

            <div class="review-message review-success">
                <?= htmlspecialchars($successMessage) ?>
            </div>

        <?php endif; ?>

        <?php if ($errorMessage): ?>

            <div class="review-message review-error">
                <?= htmlspecialchars($errorMessage) ?>
            </div>

        <?php endif; ?>

        <!-- Rating Summary -->

        <div class="rating-summary">

            <?php
            $averageRating = (float) ($ratingSummary['average_rating'] ?? 0);
            $totalReviews = (int) ($ratingSummary['total_reviews'] ?? 0);

            $roundedRating = max(0, min(5, (int) round($averageRating)));
            ?>

            <span class="review-stars">
                <?= str_repeat('★', $roundedRating) ?>
                <?= str_repeat('☆', 5 - $roundedRating) ?>
            </span>

            <strong>
                <?= number_format($averageRating, 1) ?>/5
            </strong>

            <span>
                (<?= $totalReviews ?> reviews)
            </span>

        </div>

        <!-- Review Submission Form -->

        <?php if (is_logged_in() && $canReview): ?>

            <div class="review-form">

                <h3>
                    <?= $existingReview ? 'Edit Your Review' : 'Write a Review' ?>
                </h3>

                <p>
                    Share your experience with this perfume.
                </p>

                <form
                    method="POST"
                    action="<?= htmlspecialchars($base_url) ?>/actions/submit_review_action.php"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= (int) $product_id ?>"
                    >

                    <label for="rating">Your Rating</label>

                    <select name="rating" id="rating" required>

                        <option value="">Select a rating</option>

                        <?php for ($i = 5; $i >= 1; $i--): ?>

                            <option
                                value="<?= $i ?>"
                                <?= (
                                    isset($existingReview['rating']) &&
                                    (int) $existingReview['rating'] === $i
                                ) ? 'selected' : '' ?>
                            >
                                <?= $i ?> Star<?= $i > 1 ? 's' : '' ?>
                            </option>

                        <?php endfor; ?>

                    </select>

                    <label for="review_text">Your Review</label>

                    <textarea
                        name="review_text"
                        id="review_text"
                        placeholder="Tell us what you think about this perfume..."
                        required
                    ><?= htmlspecialchars($existingReview['review_text'] ?? '') ?></textarea>

                    <button type="submit" class="review-submit">

                        <?= $existingReview ? 'Update Review' : 'Submit Review' ?>

                    </button>

                </form>

            </div>

        <?php elseif (!is_logged_in()): ?>

            <p class="review-notice">
                Please
                <a href="<?= htmlspecialchars($base_url) ?>/views/login.php">
                    log in
                </a>
                to write a review.
            </p>

        <?php else: ?>

            <p class="review-notice">
                You can write a review after purchasing this perfume.
            </p>

        <?php endif; ?>

        <!-- Display Customer Reviews -->

        <div class="customer-reviews">

            <?php if (!empty($reviews)): ?>

                <?php foreach ($reviews as $review): ?>

                    <div class="review-card">

                        <h4>
                            <?= htmlspecialchars($review['customer_name']) ?>
                        </h4>

                        <div class="review-stars">
                            <?= str_repeat('★', (int) $review['rating']) ?>
                            <?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                        </div>

                        <p class="review-date">
                            <?= date(
                                'd M Y',
                                strtotime($review['created_at'])
                            ) ?>
                        </p>

                        <p class="review-text">
                            <?= nl2br(htmlspecialchars($review['review_text'])) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>
                    No reviews yet. Be the first to review this perfume!
                </p>

            <?php endif; ?>

        </div>

    </section>

<?php endif; ?>

</main>

<?php include __DIR__ . '/layout/footer.php'; ?>
