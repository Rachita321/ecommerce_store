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

require_once __DIR__ . "/db.php";


/* =========================================================
   CUSTOMER LOGIN
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    $_SESSION['redirect_after_login'] = "cart.php";

    header("Location: ../login.php?error=login_required");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   DATABASE CONNECTION
========================================================= */

if (!isset($conn) || !$conn) {
    header("Location: ../products.php?error=database");
    exit();
}


/* =========================================================
   GET PRODUCT ID
========================================================= */

/*
   New product_details.php sends:

       product_id

   Older links may send:

       id

   Support both.
*/

$product_id = 0;

if (
    isset($_GET['product_id']) &&
    $_GET['product_id'] !== ''
) {
    $validated_product_id = filter_var(
        $_GET['product_id'],
        FILTER_VALIDATE_INT
    );
} elseif (
    isset($_GET['id']) &&
    $_GET['id'] !== ''
) {
    $validated_product_id = filter_var(
        $_GET['id'],
        FILTER_VALIDATE_INT
    );
} else {
    $validated_product_id = false;
}

if (
    $validated_product_id === false ||
    (int) $validated_product_id <= 0
) {
    header("Location: ../products.php?error=invalid_product");
    exit();
}

$product_id = (int) $validated_product_id;


/* =========================================================
   GET QUANTITY
========================================================= */

$quantity = 1;

if (
    isset($_GET['quantity']) &&
    $_GET['quantity'] !== ''
) {
    $validated_quantity = filter_var(
        $_GET['quantity'],
        FILTER_VALIDATE_INT
    );

    if (
        $validated_quantity !== false &&
        $validated_quantity > 0
    ) {
        $quantity = (int) $validated_quantity;
    }
}

if ($quantity < 1) {
    $quantity = 1;
}


/* =========================================================
   GET VARIANT ID
========================================================= */

$variant_id = null;

if (
    isset($_GET['variant_id']) &&
    $_GET['variant_id'] !== ''
) {
    $validated_variant_id = filter_var(
        $_GET['variant_id'],
        FILTER_VALIDATE_INT
    );

    if (
        $validated_variant_id === false ||
        $validated_variant_id <= 0
    ) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=invalid_variant"
        );
        exit();
    }

    $variant_id = (int) $validated_variant_id;
}


/* =========================================================
   GET PRODUCT
========================================================= */

$product_stmt = mysqli_prepare(
    $conn,
    "
    SELECT
        id,
        name,
        price,
        discount,
        stock,
        low_stock,
        status
    FROM products
    WHERE id = ?
    LIMIT 1
    "
);

if (!$product_stmt) {
    header("Location: ../products.php?error=database");
    exit();
}

mysqli_stmt_bind_param(
    $product_stmt,
    "i",
    $product_id
);

if (!mysqli_stmt_execute($product_stmt)) {
    mysqli_stmt_close($product_stmt);

    header("Location: ../products.php?error=database");
    exit();
}

$product_result = mysqli_stmt_get_result($product_stmt);

$product = mysqli_fetch_assoc($product_result);

mysqli_stmt_close($product_stmt);


/* =========================================================
   PRODUCT NOT FOUND
========================================================= */

if (!$product) {
    header(
        "Location: ../products.php?error=product_not_found"
    );
    exit();
}


/* =========================================================
   CHECK PRODUCT STATUS
========================================================= */

$product_status = strtolower(
    trim((string) ($product['status'] ?? ''))
);

if ($product_status !== 'active') {
    header(
        "Location: ../products.php?error=product_unavailable"
    );
    exit();
}


/* =========================================================
   VARIANT PRODUCT
========================================================= */

if ($variant_id !== null) {

    /* =====================================================
       GET VARIANT
    ===================================================== */

    $variant_stmt = mysqli_prepare(
        $conn,
        "
        SELECT
            id,
            product_id,
            sku,
            size,
            color,
            price,
            discount,
            stock,
            low_stock,
            status
        FROM product_variants
        WHERE id = ?
          AND product_id = ?
        LIMIT 1
        "
    );

    if (!$variant_stmt) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=database"
        );
        exit();
    }

    mysqli_stmt_bind_param(
        $variant_stmt,
        "ii",
        $variant_id,
        $product_id
    );

    if (!mysqli_stmt_execute($variant_stmt)) {
        mysqli_stmt_close($variant_stmt);

        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=database"
        );
        exit();
    }

    $variant_result = mysqli_stmt_get_result(
        $variant_stmt
    );

    $variant = mysqli_fetch_assoc(
        $variant_result
    );

    mysqli_stmt_close($variant_stmt);


    /* =====================================================
       VARIANT NOT FOUND
    ===================================================== */

    if (!$variant) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=variant_not_found"
        );
        exit();
    }


    /* =====================================================
       CHECK VARIANT STATUS
    ===================================================== */

    $variant_status = strtolower(
        trim((string) ($variant['status'] ?? ''))
    );

    if ($variant_status !== 'active') {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=variant_unavailable"
        );
        exit();
    }


    /* =====================================================
       VARIANT STOCK
    ===================================================== */

    $stock = (int) ($variant['stock'] ?? 0);

    if ($stock <= 0) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=out_of_stock"
        );
        exit();
    }


    /* =====================================================
       REQUESTED QUANTITY VS STOCK
    ===================================================== */

    if ($quantity > $stock) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=stock_limit"
        );
        exit();
    }


    /* =====================================================
       CHECK EXISTING VARIANT CART ITEM
    ===================================================== */

    $cart_stmt = mysqli_prepare(
        $conn,
        "
        SELECT
            id,
            quantity
        FROM cart
        WHERE user_id = ?
          AND product_id = ?
          AND variant_id = ?
        LIMIT 1
        "
    );

    if (!$cart_stmt) {
        header(
            "Location: ../cart.php?error=database"
        );
        exit();
    }

    mysqli_stmt_bind_param(
        $cart_stmt,
        "iii",
        $user_id,
        $product_id,
        $variant_id
    );

    if (!mysqli_stmt_execute($cart_stmt)) {
        mysqli_stmt_close($cart_stmt);

        header(
            "Location: ../cart.php?error=database"
        );
        exit();
    }

    $cart_result = mysqli_stmt_get_result(
        $cart_stmt
    );

    $cart_item = mysqli_fetch_assoc(
        $cart_result
    );

    mysqli_stmt_close($cart_stmt);


    /* =====================================================
       EXISTING VARIANT
    ===================================================== */

    if ($cart_item) {

        $cart_id = (int) ($cart_item['id'] ?? 0);

        $current_quantity = max(
            0,
            (int) ($cart_item['quantity'] ?? 0)
        );

        $new_quantity =
            $current_quantity + $quantity;


        /* -------------------------------------------------
           CHECK TOTAL QUANTITY AGAINST STOCK
        ------------------------------------------------- */

        if ($new_quantity > $stock) {
            header(
                "Location: ../cart.php?error=stock_limit"
            );
            exit();
        }


        /* -------------------------------------------------
           UPDATE CART
        ------------------------------------------------- */

        $update_stmt = mysqli_prepare(
            $conn,
            "
            UPDATE cart
            SET quantity = ?
            WHERE id = ?
              AND user_id = ?
              AND product_id = ?
              AND variant_id = ?
            LIMIT 1
            "
        );

        if (!$update_stmt) {
            header(
                "Location: ../cart.php?error=database"
            );
            exit();
        }

        mysqli_stmt_bind_param(
            $update_stmt,
            "iiiii",
            $new_quantity,
            $cart_id,
            $user_id,
            $product_id,
            $variant_id
        );

        if (!mysqli_stmt_execute($update_stmt)) {
            mysqli_stmt_close($update_stmt);

            header(
                "Location: ../cart.php?error=update_failed"
            );
            exit();
        }

        mysqli_stmt_close($update_stmt);


    /* =====================================================
       NEW VARIANT
    ===================================================== */

    } else {

        $insert_stmt = mysqli_prepare(
            $conn,
            "
            INSERT INTO cart
            (
                user_id,
                product_id,
                variant_id,
                quantity
            )
            VALUES (?, ?, ?, ?)
            "
        );

        if (!$insert_stmt) {
            header(
                "Location: ../cart.php?error=database"
            );
            exit();
        }

        mysqli_stmt_bind_param(
            $insert_stmt,
            "iiii",
            $user_id,
            $product_id,
            $variant_id,
            $quantity
        );

        if (!mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);

            header(
                "Location: ../cart.php?error=insert_failed"
            );
            exit();
        }

        mysqli_stmt_close($insert_stmt);
    }


/* =========================================================
   SIMPLE PRODUCT
========================================================= */

} else {

    /* =====================================================
       SIMPLE PRODUCT STOCK
    ===================================================== */

    $stock = (int) ($product['stock'] ?? 0);

    if ($stock <= 0) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=out_of_stock"
        );
        exit();
    }


    /* =====================================================
       REQUESTED QUANTITY VS STOCK
    ===================================================== */

    if ($quantity > $stock) {
        header(
            "Location: ../product_details.php?id="
            . $product_id
            . "&error=stock_limit"
        );
        exit();
    }


    /* =====================================================
       CHECK EXISTING SIMPLE PRODUCT
    ===================================================== */

    $cart_stmt = mysqli_prepare(
        $conn,
        "
        SELECT
            id,
            quantity
        FROM cart
        WHERE user_id = ?
          AND product_id = ?
          AND variant_id IS NULL
        LIMIT 1
        "
    );

    if (!$cart_stmt) {
        header(
            "Location: ../cart.php?error=database"
        );
        exit();
    }

    mysqli_stmt_bind_param(
        $cart_stmt,
        "ii",
        $user_id,
        $product_id
    );

    if (!mysqli_stmt_execute($cart_stmt)) {
        mysqli_stmt_close($cart_stmt);

        header(
            "Location: ../cart.php?error=database"
        );
        exit();
    }

    $cart_result = mysqli_stmt_get_result(
        $cart_stmt
    );

    $cart_item = mysqli_fetch_assoc(
        $cart_result
    );

    mysqli_stmt_close($cart_stmt);


    /* =====================================================
       EXISTING SIMPLE PRODUCT
    ===================================================== */

    if ($cart_item) {

        $cart_id = (int) ($cart_item['id'] ?? 0);

        $current_quantity = max(
            0,
            (int) ($cart_item['quantity'] ?? 0)
        );

        $new_quantity =
            $current_quantity + $quantity;


        /* -------------------------------------------------
           CHECK TOTAL QUANTITY AGAINST STOCK
        ------------------------------------------------- */

        if ($new_quantity > $stock) {
            header(
                "Location: ../cart.php?error=stock_limit"
            );
            exit();
        }


        /* -------------------------------------------------
           UPDATE CART
        ------------------------------------------------- */

        $update_stmt = mysqli_prepare(
            $conn,
            "
            UPDATE cart
            SET quantity = ?
            WHERE id = ?
              AND user_id = ?
              AND product_id = ?
              AND variant_id IS NULL
            LIMIT 1
            "
        );

        if (!$update_stmt) {
            header(
                "Location: ../cart.php?error=database"
            );
            exit();
        }

        mysqli_stmt_bind_param(
            $update_stmt,
            "iiii",
            $new_quantity,
            $cart_id,
            $user_id,
            $product_id
        );

        if (!mysqli_stmt_execute($update_stmt)) {
            mysqli_stmt_close($update_stmt);

            header(
                "Location: ../cart.php?error=update_failed"
            );
            exit();
        }

        mysqli_stmt_close($update_stmt);


    /* =====================================================
       NEW SIMPLE PRODUCT
    ===================================================== */

    } else {

        $insert_stmt = mysqli_prepare(
            $conn,
            "
            INSERT INTO cart
            (
                user_id,
                product_id,
                variant_id,
                quantity
            )
            VALUES (?, ?, NULL, ?)
            "
        );

        if (!$insert_stmt) {
            header(
                "Location: ../cart.php?error=database"
            );
            exit();
        }

        mysqli_stmt_bind_param(
            $insert_stmt,
            "iii",
            $user_id,
            $product_id,
            $quantity
        );

        if (!mysqli_stmt_execute($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);

            header(
                "Location: ../cart.php?error=insert_failed"
            );
            exit();
        }

        mysqli_stmt_close($insert_stmt);
    }
}


/* =========================================================
   SUCCESS
========================================================= */

header("Location: ../cart.php?added=1");
exit();

?>