<?php

/*
|--------------------------------------------------------------------------
| GlowCare Recommendation System v2
|--------------------------------------------------------------------------
| Personalized product recommendations based on:
|
| 1. Customer purchase quantity
| 2. Purchase frequency
| 3. Recently purchased categories
| 4. Featured products
| 5. Save-for-later products
| 6. Product availability
|
| Already purchased products are excluded.
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';


// =========================================================
// DEFAULT VALUES
// =========================================================

$recommendedProducts = [];

$hasPurchaseHistory = false;

$recommendationTitle = "Recommended for You";

$recommendationSubtitle =
    "Products you may love based on your shopping history.";


// =========================================================
// CHECK LOGIN
// =========================================================

if (isset($_SESSION['user_id'])) {

    $userId = (int) $_SESSION['user_id'];


    // =====================================================
    // CHECK WHETHER CUSTOMER HAS PURCHASE HISTORY
    // =====================================================

    $historySql = "
        SELECT COUNT(*) AS total_orders
        FROM orders
        WHERE user_id = ?
    ";

    $historyStmt = mysqli_prepare(
        $conn,
        $historySql
    );


    if ($historyStmt) {

        mysqli_stmt_bind_param(
            $historyStmt,
            "i",
            $userId
        );

        mysqli_stmt_execute(
            $historyStmt
        );

        $historyResult =
            mysqli_stmt_get_result(
                $historyStmt
            );

        $historyRow =
            mysqli_fetch_assoc(
                $historyResult
            );


        $hasPurchaseHistory =
            ((int)$historyRow['total_orders'] > 0);


        mysqli_stmt_close(
            $historyStmt
        );
    }


    // =====================================================
    // PERSONALIZED RECOMMENDATIONS
    // =====================================================

    if ($hasPurchaseHistory) {

        $recommendationTitle =
            "Recommended for You ✨";

        $recommendationSubtitle =
            "Personalized picks based on your previous purchases.";


        /*
         * --------------------------------------------------
         * SCORING SYSTEM
         * --------------------------------------------------
         *
         * Purchase quantity:
         *      quantity × 5
         *
         * Purchase frequency:
         *      number of orders × 3
         *
         * Featured:
         *      +2
         *
         * Saved for later:
         *      +3
         *
         * Recently purchased category:
         *      +2
         *
         * This creates a simple recommendation score.
         */

        $recommendationSql = "

            SELECT

                p.id,
                p.sku,
                p.name,
                p.category,
                p.price,
                p.image,
                p.description,
                p.stock,
                p.featured,

                (
                    /* Purchase quantity score */
                    (category_data.purchase_quantity * 5)

                    +

                    /* Purchase frequency score */
                    (category_data.purchase_frequency * 3)

                    +

                    /* Featured product score */
                    CASE
                        WHEN p.featured = 'Yes'
                        THEN 2
                        ELSE 0
                    END

                    +

                    /* Save-for-later score */
                    CASE
                        WHEN bl.id IS NOT NULL
                        THEN 3
                        ELSE 0
                    END

                    +

                    /* Recent purchase score */
                    CASE
                        WHEN category_data.last_purchase
                             >= DATE_SUB(
                                 NOW(),
                                 INTERVAL 90 DAY
                             )
                        THEN 2
                        ELSE 0
                    END

                ) AS recommendation_score


            FROM products p


            /* --------------------------------------------
               CUSTOMER PURCHASE CATEGORY DATA
            -------------------------------------------- */

            INNER JOIN (

                SELECT

                    purchased_product.category,

                    SUM(oi.quantity)
                        AS purchase_quantity,

                    COUNT(DISTINCT o.id)
                        AS purchase_frequency,

                    MAX(o.order_date)
                        AS last_purchase


                FROM orders o


                INNER JOIN order_items oi
                    ON o.id = oi.order_id


                INNER JOIN products purchased_product
                    ON purchased_product.id = oi.product_id


                WHERE o.user_id = ?


                GROUP BY
                    purchased_product.category

            ) AS category_data

                ON category_data.category = p.category


            /* --------------------------------------------
               SAVE FOR LATER
            -------------------------------------------- */

            LEFT JOIN buy_later bl

                ON bl.product_id = p.id

                AND bl.user_id = ?


            /* --------------------------------------------
               ONLY AVAILABLE PRODUCTS
            -------------------------------------------- */

            WHERE

                p.status = 'Active'

                AND p.stock > 0


                /* ----------------------------------------
                   DO NOT RECOMMEND PRODUCTS ALREADY BOUGHT
                ---------------------------------------- */

                AND NOT EXISTS (

                    SELECT 1

                    FROM orders previous_order

                    INNER JOIN order_items previous_item
                        ON previous_item.order_id =
                           previous_order.id

                    WHERE

                        previous_order.user_id = ?

                        AND previous_item.product_id = p.id

                )


            /* --------------------------------------------
               BEST RECOMMENDATIONS FIRST
            -------------------------------------------- */

            ORDER BY

                recommendation_score DESC,

                p.featured DESC,

                p.created_at DESC


            LIMIT 4
        ";


        $recommendationStmt =
            mysqli_prepare(
                $conn,
                $recommendationSql
            );


        if ($recommendationStmt) {

            /*
             * Three user_id parameters:
             *
             * 1. Purchase category query
             * 2. buy_later
             * 3. Already purchased check
             */

            mysqli_stmt_bind_param(
                $recommendationStmt,
                "iii",
                $userId,
                $userId,
                $userId
            );


            mysqli_stmt_execute(
                $recommendationStmt
            );


            $recommendationResult =
                mysqli_stmt_get_result(
                    $recommendationStmt
                );


            while (
                $row =
                mysqli_fetch_assoc(
                    $recommendationResult
                )
            ) {

                $recommendedProducts[] =
                    $row;

            }


            mysqli_stmt_close(
                $recommendationStmt
            );
        }
    }
}


// =========================================================
// FALLBACK
// =========================================================
//
// If:
// - User is not logged in
// - User has no orders
// - No related products are available
//
// Show featured/available products.
//

if (empty($recommendedProducts)) {

    $recommendationTitle =
        "Popular Picks ✨";


    $recommendationSubtitle =
        "Discover some of GlowCare's available products.";


    $fallbackSql = "

        SELECT

            id,
            sku,
            name,
            category,
            price,
            image,
            description,
            stock,
            featured


        FROM products


        WHERE

            status = 'Active'

            AND stock > 0


        ORDER BY

            featured DESC,

            created_at DESC


        LIMIT 4
    ";


    $fallbackResult =
        mysqli_query(
            $conn,
            $fallbackSql
        );


    if ($fallbackResult) {

        while (
            $row =
            mysqli_fetch_assoc(
                $fallbackResult
            )
        ) {

            $recommendedProducts[] =
                $row;

        }
    }
}

?>