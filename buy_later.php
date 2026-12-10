<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require_once "php/db.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET WISHLIST PRODUCTS
========================================================= */

$sql = "
    SELECT
        p.id,
        p.name,
        p.price,
        p.discount,
        p.image,
        p.stock,
        p.status,
        c.name AS category_name

    FROM buy_later b

    INNER JOIN products p
        ON b.product_id = p.id

    LEFT JOIN categories c
        ON p.category_id = c.id

    WHERE b.user_id = ?

    ORDER BY b.created_at DESC
";

$query = null;
$query_error = '';

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {

    mysqli_stmt_bind_param($stmt, "i", $user_id);

    mysqli_stmt_execute($stmt);

    $query = mysqli_stmt_get_result($stmt);

    if (!$query) {
        $query_error = mysqli_stmt_error($stmt);
    }

} else {
    $query_error = mysqli_error($conn);
}


/* =========================================================
   HELPER
   CALCULATE DISCOUNTED PRICE
========================================================= */

function calculateWishlistPrice($price, $discount)
{
    $price = max(0, (float) $price);
    $discount = max(0, min(100, (float) $discount));

    if ($discount > 0) {
        return max(
            0,
            $price - ($price * $discount / 100)
        );
    }

    return $price;
}


/* =========================================================
   PAGE DATA
========================================================= */

$saved_count = 0;

if ($query) {
    $saved_count = mysqli_num_rows($query);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Wishlist | GlowCare</title>


    <!-- =====================================================
         GOOGLE FONTS
    ====================================================== -->

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =====================================================
         FONT AWESOME
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >


    <!-- =====================================================
         GLOWCARE CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >

    <link
        rel="stylesheet"
        href="css/buy_later.css"
    >

    <link
        rel="stylesheet"
        href="css/footer.css"
    >

</head>


<body>


<!-- =========================================================
     SHARED GLOWCARE HEADER
========================================================= -->

<?php include "includes/header.php"; ?>


<!-- =========================================================
     WISHLIST PAGE
========================================================= -->

<main class="buy-later-page">


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <section class="buy-later-header">

        <div class="buy-later-heading">

            <span class="buy-later-subtitle">
                YOUR SAVED COLLECTION
            </span>

            <h1>
                My Wishlist
            </h1>

            <p>
                Keep your favorite skincare and beauty products
                here until you're ready to make them yours.
            </p>

        </div>

    </section>


    <!-- =====================================================
         DATABASE ERROR
    ====================================================== -->

    <?php if ($query_error !== ''): ?>

        <div class="buy-later-container">

            <div class="buy-later-error">

                <i class="bi bi-exclamation-triangle-fill"></i>

                <div>

                    <strong>
                        Database Error
                    </strong>

                    <p>
                        <?= htmlspecialchars($query_error); ?>
                    </p>

                </div>

            </div>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         PRODUCTS
    ====================================================== -->

    <section class="buy-later-container">


        <?php if ($query && $saved_count > 0): ?>


            <!-- =================================================
                 SAVED PRODUCTS HEADER
            ================================================== -->

            <div class="buy-later-info">

                <div class="saved-title">

                    <span class="saved-icon">

                        <i class="bi bi-heart-fill"></i>

                    </span>

                    <div>

                        <h2>
                            My Wishlist
                        </h2>

                        <p>
                            Products you've saved for later
                        </p>

                    </div>

                </div>


                <div class="saved-count">

                    <?= $saved_count; ?>

                    <?= $saved_count === 1
                        ? 'Product'
                        : 'Products'; ?>

                </div>

            </div>


            <!-- =================================================
                 PRODUCT GRID
            ================================================== -->

            <div class="buy-later-grid">


                <?php while ($row = mysqli_fetch_assoc($query)): ?>


                    <?php

                    /* =========================================
                       PRODUCT INFORMATION
                    ========================================== */

                    $product_id = (int) ($row['id'] ?? 0);

                    $product_name = trim(
                        $row['name'] ?? ''
                    );

                    $original_price = (float) (
                        $row['price'] ?? 0
                    );

                    $discount = (float) (
                        $row['discount'] ?? 0
                    );

                    $discount = max(
                        0,
                        min(100, $discount)
                    );

                    $final_price = calculateWishlistPrice(
                        $original_price,
                        $discount
                    );

                    $product_image = !empty($row['image'])
                        ? trim($row['image'])
                        : 'default-product.jpg';

                    $category_name = trim(
                        $row['category_name'] ?? ''
                    );

                    $stock = (int) (
                        $row['stock'] ?? 0
                    );

                    $status = trim(
                        $row['status'] ?? ''
                    );


                    /* =========================================
                       IMAGE PATH
                    ========================================== */

                    $image_path = 'images/' . $product_image;


                    /* =========================================
                       STOCK STATUS
                    ========================================== */

                    if (
                        strtolower($status) !== 'active' ||
                        $stock <= 0
                    ) {

                        $stock_label = 'Out of Stock';
                        $stock_class = 'out-of-stock';

                    } else {

                        $stock_label = 'In Stock';
                        $stock_class = 'in-stock';

                    }

                    ?>


                    <!-- =========================================
                         PRODUCT CARD
                    ========================================== -->

                    <article class="buy-later-card">


                        <!-- =====================================
                             PRODUCT IMAGE
                        ====================================== -->

                        <div class="buy-later-image">

                            <img
                                src="<?= htmlspecialchars($image_path); ?>"
                                alt="<?= htmlspecialchars($product_name); ?>"
                                loading="lazy"
                                onerror="this.onerror=null; this.src='images/default-product.jpg';"
                            >


                            <!-- =================================
                                 REMOVE FROM WISHLIST (heart)
                            ================================== -->

                            <a
                                href="remove_later.php?id=<?= $product_id; ?>"
                                class="remove-later-btn"
                                title="Remove from Wishlist"
                                aria-label="Remove <?= htmlspecialchars($product_name); ?> from Wishlist"
                                onclick="return confirm('Remove this product from your Wishlist?');"
                            >

                                <i class="bi bi-heart-fill"></i>

                            </a>

                        </div>


                        <!-- =====================================
                             PRODUCT CONTENT
                        ====================================== -->

                        <div class="buy-later-content">


                            <!-- CATEGORY -->

                            <?php if ($category_name !== ''): ?>

                                <span class="buy-later-category">

                                    <?= htmlspecialchars(
                                        $category_name
                                    ); ?>

                                </span>

                            <?php endif; ?>


                            <!-- PRODUCT NAME -->

                            <h3>

                                <?= htmlspecialchars(
                                    $product_name
                                ); ?>

                            </h3>


                            <!-- =================================
                                 PRICE
                            ================================== -->

                            <div class="buy-later-price-box">

                                <?php if ($discount > 0): ?>

                                    <span class="buy-later-price discounted-price">

                                        NPR
                                        <?= number_format(
                                            $final_price,
                                            2
                                        ); ?>

                                    </span>


                                    <span class="buy-later-old-price">

                                        NPR
                                        <?= number_format(
                                            $original_price,
                                            2
                                        ); ?>

                                    </span>


                                    <span class="buy-later-discount">

                                        <?= rtrim(
                                            rtrim(
                                                number_format(
                                                    $discount,
                                                    2
                                                ),
                                                '0'
                                            ),
                                            '.'
                                        ); ?>% OFF

                                    </span>

                                <?php else: ?>

                                    <span class="buy-later-price">

                                        NPR
                                        <?= number_format(
                                            $original_price,
                                            2
                                        ); ?>

                                    </span>

                                <?php endif; ?>

                            </div>


                            <!-- =================================
                                 STOCK
                            ================================== -->

                            <span class="buy-later-stock <?= $stock_class; ?>">

                                <i class="bi bi-circle-fill"></i>

                                <?= htmlspecialchars($stock_label); ?>

                            </span>


                        </div>


                        <!-- =====================================
                             ACTIONS
                        ====================================== -->

                        <div class="buy-later-actions">


                            <!-- VIEW PRODUCT -->

                            <a
                                href="product_details.php?id=<?= $product_id; ?>"
                                class="buy-later-view-btn"
                            >

                                <i class="bi bi-eye"></i>

                                View Product

                            </a>


                            <!-- REMOVE -->

                            <a
                                href="remove_later.php?id=<?= $product_id; ?>"
                                class="buy-later-remove-btn"
                                onclick="return confirm('Remove this product from your Wishlist?');"
                            >

                                <i class="bi bi-trash3"></i>

                                Remove

                            </a>


                        </div>


                    </article>


                <?php endwhile; ?>


            </div>


        <?php else: ?>


            <!-- =================================================
                 EMPTY WISHLIST
            ================================================== -->

            <div class="empty-buy-later">


                <div class="empty-heart">

                    <i class="bi bi-heart"></i>

                </div>


                <h2>
                    Your Wishlist is Empty
                </h2>


                <p>

                    You haven't saved any products yet.

                    Explore our collection and save products
                    you're interested in for later.

                </p>


                <a
                    href="products.php"
                    class="browse-products-btn"
                >

                    <i class="bi bi-bag"></i>

                    Browse Products

                </a>


            </div>


        <?php endif; ?>


    </section>


</main>


<!-- =========================================================
     FOOTER
========================================================= -->

<?php include "includes/footer.php"; ?>


<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>