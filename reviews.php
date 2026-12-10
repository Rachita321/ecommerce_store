<?php

/* =========================================================
   GLOWCARE — PRODUCT REVIEWS PAGE
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   ORDER ID
========================================================= */

$order_id = isset($_GET['order'])
    ? (int) $_GET['order']
    : 0;

if ($order_id <= 0) {
    header('Location: my_orders.php');
    exit();
}


/* =========================================================
   VERIFY ORDER BELONGS TO THIS USER
========================================================= */

$order_stmt = mysqli_prepare(
    $conn,
    "SELECT id, order_number, status
     FROM orders
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

if (!$order_stmt) {
    header('Location: my_orders.php');
    exit();
}

mysqli_stmt_bind_param($order_stmt, 'ii', $order_id, $user_id);
mysqli_stmt_execute($order_stmt);

$order = mysqli_fetch_assoc(
    mysqli_stmt_get_result($order_stmt)
);

mysqli_stmt_close($order_stmt);

if (!$order) {
    header('Location: my_orders.php');
    exit();
}


/* =========================================================
   FETCH ORDER ITEMS
   Only show products the user has NOT already reviewed.
========================================================= */

$items_stmt = mysqli_prepare(
    $conn,
    "SELECT
        oi.product_id,
        p.name       AS product_name,
        p.image      AS product_image,
        oi.variant_id,
        oi.quantity,
        oi.price,

        /* Already reviewed? */
        (
            SELECT COUNT(*)
            FROM reviews r
            WHERE r.user_id = ?
              AND r.product_id = oi.product_id
        ) AS already_reviewed

     FROM order_items oi
     INNER JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC"
);

if (!$items_stmt) {
    header('Location: my_orders.php');
    exit();
}

mysqli_stmt_bind_param(
    $items_stmt,
    'ii',
    $user_id,
    $order_id
);

mysqli_stmt_execute($items_stmt);

$items_result = mysqli_stmt_get_result($items_stmt);

$items = [];

while ($item = $items_result->fetch_assoc()) {
    $items[] = $item;
}

mysqli_stmt_close($items_stmt);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rate Products | GlowCare</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/reviews.css">

</head>

<body>

<?php include 'includes/header.php'; ?>


<main class="container py-5">

    <div class="text-center mb-5">

        <h2 class="fw-bold">
            ⭐ Rate Your Products
        </h2>

        <p class="text-muted">
            Share your experience with products from order
            <strong>#<?= e($order['order_number']); ?></strong>
        </p>

    </div>


    <?php if (empty($items)): ?>

        <div class="alert alert-info text-center py-4">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            <strong>No products found in this order.</strong>
            <div class="mt-3">
                <a href="my_orders.php" class="btn btn-outline-success">
                    <i class="bi bi-arrow-left me-1"></i> Back to My Orders
                </a>
            </div>
        </div>

    <?php else: ?>


        <?php
        /* Count how many items still need a review */
        $pending_count = 0;
        $reviewed_count = 0;

        foreach ($items as $it) {
            if ((int) $it['already_reviewed'] > 0) {
                $reviewed_count++;
            } else {
                $pending_count++;
            }
        }
        ?>


        <?php if ($pending_count === 0): ?>

            <div class="alert alert-success text-center py-4">
                <i class="bi bi-check-circle-fill fs-3 d-block mb-2"></i>
                <strong>You've already reviewed all products in this order. Thank you!</strong>
                <div class="mt-3">
                    <a href="my_orders.php" class="btn btn-success">
                        <i class="bi bi-arrow-left me-1"></i> Back to My Orders
                    </a>
                </div>
            </div>

        <?php else: ?>

            <div class="alert alert-light border mb-4">
                <i class="bi bi-info-circle text-success me-1"></i>
                <strong><?= $pending_count; ?></strong>
                product<?= $pending_count !== 1 ? 's' : ''; ?>
                waiting for your review.
            </div>


            <?php foreach ($items as $item): ?>

                <?php if ((int) $item['already_reviewed'] > 0) continue; ?>

                <?php
                $product_id   = (int) $item['product_id'];
                $product_name = trim((string) ($item['product_name'] ?? 'Product'));
                $image_file   = trim((string) ($item['product_image'] ?? ''));

                $image_path = $image_file !== ''
                    ? 'images/' . basename($image_file)
                    : 'images/default-product.jpg';
                ?>

                <div class="card mb-4 shadow-sm border-0 rounded-4">

                    <div class="card-body p-4">

                        <div class="row align-items-center">

                            <!-- IMAGE -->
                            <div class="col-md-3 text-center mb-3 mb-md-0">

                                <img
                                    src="<?= e($image_path); ?>"
                                    alt="<?= e($product_name); ?>"
                                    class="img-fluid rounded-3"
                                    style="max-height: 150px; object-fit: cover;"
                                    onerror="this.onerror=null;this.src='images/default-product.jpg';"
                                >

                            </div>


                            <!-- FORM -->
                            <div class="col-md-9">

                                <h4 class="mb-3"><?= e($product_name); ?></h4>

                                <form
                                    action="submit_review.php"
                                    method="POST"
                                    class="review-submit-form"
                                >

                                    <?= csrf_field(); ?>

                                    <input type="hidden" name="order_id" value="<?= $order_id; ?>">
                                    <input type="hidden" name="product_id" value="<?= $product_id; ?>">


                                    <!-- RATING -->
                                    <label class="form-label fw-semibold">
                                        Your Rating
                                    </label>

                                    <div class="star-rating mb-3">

                                        <?php for ($i = 5; $i >= 1; $i--): ?>

                                            <input
                                                type="radio"
                                                name="rating"
                                                id="rating-<?= $product_id; ?>-<?= $i; ?>"
                                                value="<?= $i; ?>"
                                                <?= $i === 5 ? 'required' : ''; ?>
                                            >

                                            <label
                                                for="rating-<?= $product_id; ?>-<?= $i; ?>"
                                                title="<?= $i; ?> star<?= $i !== 1 ? 's' : ''; ?>"
                                            >
                                                <i class="bi bi-star-fill"></i>
                                            </label>

                                        <?php endfor; ?>

                                    </div>


                                    <!-- COMMENT -->
                                    <label
                                        for="comment-<?= $product_id; ?>"
                                        class="form-label fw-semibold"
                                    >
                                        Your Review
                                    </label>

                                    <textarea
                                        name="comment"
                                        id="comment-<?= $product_id; ?>"
                                        class="form-control mb-3"
                                        rows="4"
                                        maxlength="1000"
                                        placeholder="Write your experience with this product..."
                                        required
                                    ></textarea>


                                    <!-- SUBMIT -->
                                    <button
                                        type="submit"
                                        class="btn btn-success px-4"
                                    >
                                        <i class="bi bi-send me-1"></i>
                                        Submit Review
                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>


        <?php endif; ?>


        <div class="text-center mt-4">
            <a href="my_orders.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to My Orders
            </a>
        </div>


    <?php endif; ?>

</main>


<?php include 'includes/footer.php'; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<style>
/* Star rating (simple CSS, no JS needed) */
.star-rating {
    display: inline-flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 4px;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 30px;
    color: #d4d4d4;
    cursor: pointer;
    transition: color 0.15s ease;
}

.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #ffb400;
}

.star-rating input:checked + label,
.star-rating input:checked ~ label {
    color: #ffb400;
}
</style>

</body>
</html>