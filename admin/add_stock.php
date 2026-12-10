<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

require_once "../php/db.php";

$page = "inventory";
$pageTitle = "Add Stock";

$message = "";


/* =========================================
   CHECK DATABASE CONNECTION
========================================= */

if (!isset($conn) || !$conn) {
    die("Database connection failed.");
}


/* =========================================
   CHECK PRODUCT ID
========================================= */

$product_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$product_id || $product_id <= 0) {
    header("Location: inventory.php?error=invalid_product");
    exit();
}


/* =========================================
   GET PRODUCT
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM products
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $product_id
);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load product.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {

    mysqli_stmt_close($stmt);

    header("Location: inventory.php?error=product_not_found");
    exit();
}

$product = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   ADD STOCK
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $quantity = filter_input(
        INPUT_POST,
        'quantity',
        FILTER_VALIDATE_INT
    );

    $note = trim($_POST["note"] ?? "");


    /* =====================================
       VALIDATE QUANTITY
    ===================================== */

    if ($quantity === false || $quantity === null || $quantity <= 0) {

        $message = "
            <div class='alert error'>
                Quantity must be greater than 0.
            </div>
        ";

    }


    /* =====================================
       VALIDATE NOTE
    ===================================== */

    elseif ($note === "") {

        $message = "
            <div class='alert error'>
                Please enter a reason or note.
            </div>
        ";

    }


    /* =====================================
       LIMIT NOTE LENGTH
    ===================================== */

    elseif (strlen($note) > 500) {

        $message = "
            <div class='alert error'>
                Note must not exceed 500 characters.
            </div>
        ";

    }


    /* =====================================
       UPDATE STOCK
    ===================================== */

    else {

        mysqli_begin_transaction($conn);

        try {

            /* ---------------------------------
               UPDATE PRODUCT STOCK
            --------------------------------- */

            $update = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET stock = stock + ?
                 WHERE id = ?"
            );

            if (!$update) {
                throw new Exception(
                    "Unable to prepare stock update."
                );
            }

            mysqli_stmt_bind_param(
                $update,
                "ii",
                $quantity,
                $product_id
            );

            if (!mysqli_stmt_execute($update)) {

                throw new Exception(
                    "Unable to update product stock."
                );
            }

            mysqli_stmt_close($update);


            /* ---------------------------------
               SAVE INVENTORY HISTORY
            --------------------------------- */

            $history = mysqli_prepare(
                $conn,
                "INSERT INTO inventory_history
                (
                    product_id,
                    quantity,
                    type,
                    note
                )
                VALUES
                (
                    ?,
                    ?,
                    'Stock In',
                    ?
                )"
            );

            if (!$history) {

                throw new Exception(
                    "Unable to prepare inventory history."
                );
            }

            mysqli_stmt_bind_param(
                $history,
                "iis",
                $product_id,
                $quantity,
                $note
            );

            if (!mysqli_stmt_execute($history)) {

                throw new Exception(
                    "Unable to save inventory history."
                );
            }

            mysqli_stmt_close($history);


            /* ---------------------------------
               COMMIT TRANSACTION
            --------------------------------- */

            if (!mysqli_commit($conn)) {

                throw new Exception(
                    "Unable to complete stock update."
                );
            }


            /* ---------------------------------
               SUCCESS
            --------------------------------- */

            header(
                "Location: inventory.php?success=stock_added"
            );

            exit();


        } catch (Exception $e) {

            /* ---------------------------------
               ROLLBACK
            --------------------------------- */

            mysqli_rollback($conn);

            error_log(
                "Add Stock Error: " . $e->getMessage()
            );

            $message = "
                <div class='alert error'>
                    Stock could not be updated.
                    Please try again.
                </div>
            ";
        }
    }
}


/* =========================================
   ADMIN HEADER
========================================= */

include "includes/header.php";
?>

<link
    rel="stylesheet"
    href="css/inventory.css"
>

<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>


    <div class="content">

        <div class="stock-card">


            <!-- =====================================
                 HEADER
            ====================================== -->

            <div class="stock-header">

                <div>

                    <h1>Add Stock</h1>

                    <p>
                        Add new stock to the selected product.
                    </p>

                </div>

            </div>


            <!-- =====================================
                 MESSAGE
            ====================================== -->

            <?= $message ?>


            <div class="stock-layout">


                <!-- =====================================
                     PRODUCT INFORMATION
                ====================================== -->

                <div class="product-info">


                    <!-- PRODUCT IMAGE -->

                    <div class="product-image">

                        <?php

                        $imagePath =
                            "../images/" .
                            ($product['image'] ?? "");

                        $defaultImage =
                            "../images/no-image.png";

                        ?>

                        <?php if (
                            !empty($product['image']) &&
                            file_exists($imagePath)
                        ): ?>

                            <img
                                src="<?= htmlspecialchars($imagePath) ?>"
                                alt="<?= htmlspecialchars($product['name']) ?>"
                            >

                        <?php else: ?>

                            <img
                                src="<?= htmlspecialchars($defaultImage) ?>"
                                alt="No Product Image"
                            >

                        <?php endif; ?>

                    </div>


                    <!-- PRODUCT DETAILS -->

                    <div class="product-details">

                        <h2>
                            <?= htmlspecialchars(
                                $product['name']
                            ) ?>
                        </h2>


                        <?php if (
                            isset($product['sku']) &&
                            $product['sku'] !== ''
                        ): ?>

                            <p>

                                <strong>SKU:</strong>

                                <?= htmlspecialchars(
                                    $product['sku']
                                ) ?>

                            </p>

                        <?php endif; ?>


                        <p>

                            <strong>
                                Current Stock:
                            </strong>

                            <span class="stock-value">

                                <?= (int)$product['stock'] ?>

                            </span>

                        </p>


                        <?php if (
                            isset($product['low_stock'])
                        ): ?>

                            <p>

                                <strong>
                                    Low Stock Level:
                                </strong>

                                <?= (int)$product['low_stock'] ?>

                            </p>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- =====================================
                     STOCK FORM
                ====================================== -->

                <div class="stock-form">


                    <form
                        method="POST"
                        action=""
                    >


                        <!-- QUANTITY -->

                        <div class="form-group">

                            <label for="quantity">
                                Quantity to Add
                            </label>

                            <input
                                type="number"
                                id="quantity"
                                name="quantity"
                                min="1"
                                max="100000"
                                placeholder="Enter quantity"
                                value="<?= isset($_POST['quantity'])
                                    ? htmlspecialchars($_POST['quantity'])
                                    : '' ?>"
                                required
                            >

                        </div>


                        <!-- NOTE -->

                        <div class="form-group">

                            <label for="note">
                                Reason / Note
                            </label>

                            <textarea
                                id="note"
                                name="note"
                                rows="5"
                                maxlength="500"
                                placeholder="Supplier purchase, stock correction, returned items..."
                                required
                            ><?= isset($_POST['note'])
                                ? htmlspecialchars($_POST['note'])
                                : '' ?></textarea>

                        </div>


                        <!-- BUTTONS -->

                        <div class="form-buttons">


                            <button
                                type="submit"
                                class="save-btn"
                            >

                                <i class="bi bi-plus-circle"></i>

                                Add Stock

                            </button>


                            <a
                                href="inventory.php"
                                class="cancel-btn"
                            >

                                Cancel

                            </a>


                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>