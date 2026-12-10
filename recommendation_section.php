<?php

require_once __DIR__ . '/php/recommendations.php';

/*
=========================================================
PRICE CALCULATION
=========================================================
*/
function calculateRecommendationFinalPrice($price, $discount)
{
    $price = max(0, (float)$price);
    $discount = max(0, min(100, (float)$discount));

    if ($discount > 0) {
        return max(
            0,
            $price - ($price * $discount / 100)
        );
    }

    return $price;
}

?>

<?php if (!empty($recommendedProducts)): ?>

<section class="recommendations">

    <div class="recommendations-container">

        <div class="section-header">

            <span class="recommendation-label">
                ✨ PERSONALIZED FOR YOU
            </span>

            <h2>
                <?php
                echo htmlspecialchars(
                    $recommendationTitle
                );
                ?>
            </h2>

            <p class="section-subtitle">
                <?php
                echo htmlspecialchars(
                    $recommendationSubtitle
                );
                ?>
            </p>

        </div>


        <div class="product-container">

            <?php foreach ($recommendedProducts as $row): ?>

                <?php

                /*
                =========================================================
                WISHLIST
                =========================================================
                */

                $liked = false;

                if (isset($_SESSION['user_id'])) {

                    $user =
                        (int)$_SESSION['user_id'];

                    $productId =
                        (int)$row['id'];

                    $check = mysqli_query(
                        $conn,
                        "
                        SELECT id
                        FROM buy_later
                        WHERE user_id = $user
                        AND product_id = $productId
                        LIMIT 1
                        "
                    );

                    if ($check) {

                        $liked =
                            mysqli_num_rows($check) > 0;

                    }
                }


                /*
                =========================================================
                PRODUCT PRICE + DISCOUNT
                =========================================================
                */

                $originalPrice = isset($row['price'])
                    ? (float)$row['price']
                    : 0;

                $discount = isset($row['discount'])
                    ? (float)$row['discount']
                    : 0;

                $finalPrice =
                    calculateRecommendationFinalPrice(
                        $originalPrice,
                        $discount
                    );

                ?>

                <div class="product-card">


                    <!-- =========================
                         WISHLIST
                    ========================== -->

                    <a
                        href="javascript:void(0);"
                        class="wishlist <?= $liked ? 'liked' : ''; ?>"
                        data-product-id="<?= (int)$row['id']; ?>"
                        title="<?= $liked ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>"
                        aria-label="<?= $liked ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>"
                        onclick="toggleBuyLater(event, this)"
                    >

                        <i
                            class="bi <?= $liked ? 'bi-heart-fill' : 'bi-heart'; ?>"
                            style="color: #e53935 !important;"
                        ></i>

                    </a>


                    <!-- =========================
                         PRODUCT IMAGE
                    ========================== -->

                    <div class="product-image-box">

                        <img
                            src="images/<?= htmlspecialchars($row['image']); ?>"
                            alt="<?= htmlspecialchars($row['name']); ?>"
                            class="product-image"
                        >

                    </div>


                    <!-- =========================
                         PRODUCT INFORMATION
                    ========================== -->

                    <div class="product-info">

                        <span class="recommendation-category">

                            <?php
                            echo htmlspecialchars(
                                $row['category'] ?? ''
                            );
                            ?>

                        </span>


                        <h3>

                            <?php
                            echo htmlspecialchars(
                                $row['name']
                            );
                            ?>

                        </h3>


                        <!-- =========================
                             PRICE
                        ========================== -->

                        <div class="recommendation-price-box">

                            <?php if ($discount > 0): ?>

                                <!-- DISCOUNTED PRICE -->

                                <span class="price discounted-price">
                                    NPR <?= number_format($finalPrice, 2); ?>
                                </span>


                                <!-- ORIGINAL PRICE -->

                                <span class="old-price">
                                    NPR <?= number_format($originalPrice, 2); ?>
                                </span>


                                <!-- DISCOUNT BADGE -->

                                <span class="discount-badge">

                                    <?= rtrim(
                                        rtrim(
                                            number_format($discount, 2),
                                            '0'
                                        ),
                                        '.'
                                    ); ?>% OFF

                                </span>

                            <?php else: ?>

                                <!-- NORMAL PRICE -->

                                <span class="price">
                                    NPR <?= number_format($originalPrice, 2); ?>
                                </span>

                            <?php endif; ?>

                        </div>


                        <!-- =========================
                             VIEW PRODUCT
                        ========================== -->

                        <a
                            href="product_details.php?id=<?= (int)$row['id']; ?>"
                            class="view-btn"
                        >
                            View Product
                        </a>

                    </div>


                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>