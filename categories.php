<?php

session_start();

include "php/db.php";

/* =========================================================
   GET ACTIVE CATEGORIES
========================================================= */

$categories_sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.image,
        COUNT(p.id) AS product_count

    FROM categories AS c

    LEFT JOIN products AS p
        ON p.category_id = c.id
        AND p.status = 'Active'

    WHERE c.status = 'Active'

    GROUP BY
        c.id,
        c.name,
        c.description,
        c.image

    ORDER BY c.name ASC
";

$categories = mysqli_query($conn, $categories_sql);


/* =========================================================
   CATEGORY COUNT
========================================================= */

$category_count = 0;

if ($categories) {
    $category_count = mysqli_num_rows($categories);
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

    <title>Categories | GlowCare</title>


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
         GLOWCARE NAVBAR
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >


    <!-- =====================================================
         CATEGORIES PAGE CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/categories_page.css?v=4"
    >


    <!-- =====================================================
         FOOTER
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/footer.css"
    >

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<?php include "includes/header.php"; ?>



<!-- =========================================================
     CATEGORIES PAGE
========================================================= -->

<main class="categories-page">


    <!-- =====================================================
         SIMPLE PAGE HEADER
    ====================================================== -->

    <section class="categories-hero">

        <div class="categories-hero-content">

            <span class="categories-eyebrow">
                GLOWCARE
            </span>


            <h1>
                Categories
            </h1>


            <p>
                Explore our skincare and beauty collections.
            </p>


            <?php if ($category_count > 0) { ?>

                <div class="categories-total">

                    <i class="bi bi-grid-3x3-gap-fill"></i>

                    <span>

                        <?= $category_count; ?>

                        <?= $category_count === 1
                            ? 'Category'
                            : 'Categories'; ?>

                    </span>

                </div>

            <?php } ?>

        </div>

    </section>



    <!-- =====================================================
         CATEGORY SECTION
    ====================================================== -->

    <section class="category-section">


        <div class="category-section-header">

            <div>

                <span class="section-label">
                    SHOP BY CATEGORY
                </span>


                <h2>
                    Find Your Beauty Essentials
                </h2>

            </div>


            <a
                href="products.php"
                class="all-products-link"
            >

                View All Products

                <i class="bi bi-arrow-right"></i>

            </a>

        </div>



        <!-- =================================================
             CATEGORY GRID
        ================================================== -->

        <div class="shop-category-grid">


            <?php if ($categories && $category_count > 0) { ?>


                <?php while ($category = mysqli_fetch_assoc($categories)) { ?>


                    <?php

                    /* =========================================
                       CATEGORY DATA
                    ========================================== */

                    $category_id = (int) ($category['id'] ?? 0);

                    $category_name = trim(
                        $category['name'] ?? ''
                    );

                    $category_description = trim(
                        $category['description'] ?? ''
                    );

                    $product_count = (int) (
                        $category['product_count'] ?? 0
                    );


                    /* =========================================
                       CATEGORY IMAGE
                    ========================================== */

                    $image = "images/no-image.png";

                    if (!empty($category['image'])) {

                        $category_image_path =
                            "uploads/categories/" .
                            $category['image'];

                        if (file_exists($category_image_path)) {

                            $image = $category_image_path;

                        }

                    }


                    /* =========================================
                       FALLBACK DESCRIPTION
                    ========================================== */

                    if ($category_description === '') {

                        $category_description =
                            "Explore our collection of " .
                            strtolower($category_name) .
                            " products.";

                    }

                    ?>


                    <!-- =========================================
                         CATEGORY CARD
                    ========================================== -->

                    <a
                        href="products.php?category=<?= $category_id; ?>"
                        class="shop-category-card"
                        aria-label="View <?= htmlspecialchars($category_name); ?> products"
                    >


                        <!-- =====================================
                             IMAGE
                        ====================================== -->

                        <div class="shop-category-image">


                            <img
                                src="<?= htmlspecialchars($image); ?>"
                                alt="<?= htmlspecialchars($category_name); ?>"
                                loading="lazy"
                            >


                            <!-- PRODUCT COUNT -->

                            <span class="category-product-count">

                                <?= $product_count; ?>

                                <?= $product_count === 1
                                    ? 'Product'
                                    : 'Products'; ?>

                            </span>


                        </div>



                        <!-- =====================================
                             CARD CONTENT
                        ====================================== -->

                        <div class="shop-category-content">


                            <span class="category-number">

                                <?= str_pad(
                                    $category_id,
                                    2,
                                    '0',
                                    STR_PAD_LEFT
                                ); ?>

                            </span>


                            <h2>

                                <?= htmlspecialchars(
                                    $category_name
                                ); ?>

                            </h2>


                            <p class="category-desc">

                                <?= htmlspecialchars(
                                    $category_description
                                ); ?>

                            </p>


                            <!-- =================================
                                 SHOP BUTTON
                            ================================== -->

                            <span class="shop-view-btn">

                                <span>
                                    Shop Now
                                </span>

                                <span class="shop-arrow">
                                    <i class="bi bi-arrow-right"></i>
                                </span>

                            </span>


                        </div>


                    </a>


                <?php } ?>


            <?php } else { ?>


                <!-- =============================================
                     EMPTY STATE
                ============================================== -->

                <div class="categories-empty">


                    <div class="categories-empty-icon">

                        <i class="bi bi-grid-3x3-gap"></i>

                    </div>


                    <h2>
                        No Categories Available
                    </h2>


                    <p>
                        There are currently no active product
                        categories available.
                    </p>


                    <a
                        href="products.php"
                        class="empty-products-btn"
                    >

                        Browse Products

                        <i class="bi bi-arrow-right"></i>

                    </a>


                </div>


            <?php } ?>


        </div>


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