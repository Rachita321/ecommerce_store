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
   LOGIN CHECK
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   DATABASE CHECK
========================================================= */

if (!isset($conn) || !$conn) {
    header("Location: ../cart.php?error=database");
    exit();
}


/* =========================================================
   GET REQUEST DATA
========================================================= */

$cart_id = isset($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : false;

$action = isset($_GET['action'])
    ? strtolower(trim((string) $_GET['action']))
    : '';


/* =========================================================
   VALIDATE REQUEST
========================================================= */

if (
    $cart_id === false ||
    $cart_id <= 0 ||
    !in_array($action, ['plus', 'minus'], true)
) {
    header("Location: ../cart.php");
    exit();
}

$cart_id = (int) $cart_id;


/* =========================================================
   GET CART ITEM + PRODUCT + VARIANT
========================================================= */

$sql = "
    SELECT
        c.id AS cart_id,
        c.product_id,
        c.variant_id,
        c.quantity,

        p.name AS product_name,
        p.stock AS product_stock,
        p.low_stock AS product_low_stock,
        p.status AS product_status,

        pv.id AS actual_variant_id,
        pv.product_id AS variant_product_id,
        pv.stock AS variant_stock,
        pv.low_stock AS variant_low_stock,
        pv.status AS variant_status

    FROM cart c

    INNER JOIN products p
        ON p.id = c.product_id

    LEFT JOIN product_variants pv
        ON pv.id = c.variant_id
        AND pv.product_id = c.product_id

    WHERE c.id = ?
      AND c.user_id = ?

    LIMIT 1
";


$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    header("Location: ../cart.php?error=database");
    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $cart_id,
    $user_id
);


if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    header("Location: ../cart.php?error=database");
    exit();
}


$result = mysqli_stmt_get_result($stmt);

$item = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   CART ITEM NOT FOUND
========================================================= */

if (!$item) {
    header("Location: ../cart.php?error=item_not_found");
    exit();
}


/* =========================================================
   BASIC DATA
========================================================= */

$product_id = (int) ($item['product_id'] ?? 0);

$variant_id = !empty($item['variant_id'])
    ? (int) $item['variant_id']
    : 0;

$current_quantity = (int) ($item['quantity'] ?? 1);


/* =========================================================
   PRODUCT STATUS
========================================================= */

$product_status = strtolower(
    trim((string) ($item['product_status'] ?? ''))
);

if ($product_status !== 'active') {
    header(
        "Location: ../cart.php?error=product_unavailable"
    );
    exit();
}


/* =========================================================
   DETERMINE STOCK
========================================================= */

if ($variant_id > 0) {

    /* =====================================================
       VARIANT ITEM
    ===================================================== */

    $actual_variant_id = (int) (
        $item['actual_variant_id'] ?? 0
    );

    $variant_product_id = (int) (
        $item['variant_product_id'] ?? 0
    );

    /* -----------------------------------------------------
       MAKE SURE VARIANT BELONGS TO PRODUCT
    ----------------------------------------------------- */

    if (
        $actual_variant_id <= 0 ||
        $actual_variant_id !== $variant_id ||
        $variant_product_id !== $product_id
    ) {
        header(
            "Location: ../cart.php?error=variant_unavailable"
        );
        exit();
    }


    /* -----------------------------------------------------
       VARIANT STATUS
    ----------------------------------------------------- */

    $variant_status = strtolower(
        trim((string) ($item['variant_status'] ?? ''))
    );

    if ($variant_status !== 'active') {
        header(
            "Location: ../cart.php?error=variant_unavailable"
        );
        exit();
    }


    /* -----------------------------------------------------
       VARIANT STOCK
    ----------------------------------------------------- */

    $stock = (int) (
        $item['variant_stock'] ?? 0
    );

    $low_stock = (int) (
        $item['variant_low_stock'] ?? 5
    );

} else {

    /* =====================================================
       SIMPLE PRODUCT
    ===================================================== */

    $stock = (int) (
        $item['product_stock'] ?? 0
    );

    $low_stock = (int) (
        $item['product_low_stock'] ?? 5
    );
}


/* =========================================================
   LOW STOCK FALLBACK
========================================================= */

if ($low_stock <= 0) {
    $low_stock = 5;
}


/* =========================================================
   CURRENT QUANTITY SAFETY
========================================================= */

if ($current_quantity < 1) {
    $current_quantity = 1;
}


/* =========================================================
   OUT OF STOCK CHECK
========================================================= */

if ($stock <= 0) {
    header(
        "Location: ../cart.php?error=out_of_stock"
    );
    exit();
}


/* =========================================================
   CALCULATE NEW QUANTITY
========================================================= */

$new_quantity = $current_quantity;


if ($action === 'plus') {

    /* -----------------------------------------------------
       CHECK STOCK LIMIT
    ----------------------------------------------------- */

    if ($current_quantity >= $stock) {
        header(
            "Location: ../cart.php?error=stock_limit"
        );
        exit();
    }

    $new_quantity = $current_quantity + 1;

} elseif ($action === 'minus') {

    /* -----------------------------------------------------
       MINIMUM QUANTITY = 1
    ----------------------------------------------------- */

    if ($current_quantity <= 1) {
        header("Location: ../cart.php");
        exit();
    }

    $new_quantity = $current_quantity - 1;
}


/* =========================================================
   FINAL VALIDATION
========================================================= */

if ($new_quantity < 1) {
    $new_quantity = 1;
}

if ($new_quantity > $stock) {
    header(
        "Location: ../cart.php?error=stock_limit"
    );
    exit();
}


/* =========================================================
   UPDATE CART
========================================================= */

$update_sql = "
    UPDATE cart
    SET quantity = ?
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
";


$update_stmt = mysqli_prepare(
    $conn,
    $update_sql
);


if (!$update_stmt) {
    header(
        "Location: ../cart.php?error=database"
    );
    exit();
}


mysqli_stmt_bind_param(
    $update_stmt,
    "iii",
    $new_quantity,
    $cart_id,
    $user_id
);


if (!mysqli_stmt_execute($update_stmt)) {

    mysqli_stmt_close($update_stmt);

    header(
        "Location: ../cart.php?error=update_failed"
    );

    exit();
}


mysqli_stmt_close($update_stmt);


/* =========================================================
   SUCCESS
========================================================= */

header("Location: ../cart.php");

exit();

?>