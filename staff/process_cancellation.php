<?php

session_start();


/* =========================================================
   STAFF LOGIN CHECK
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   ONLY NORMAL STAFF
========================================================= */

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'staff'
) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require "../php/db.php";


/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}


/* =========================================================
   REQUEST METHOD
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cancellations.php");
    exit();
}


/* =========================================================
   CSRF VALIDATION
========================================================= */

$postedToken = $_POST['csrf_token'] ?? '';

if (
    $postedToken === '' ||
    !hash_equals($_SESSION['staff_csrf'], $postedToken)
) {
    $_SESSION['cancellation_message']      = "Invalid request. Please try again.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}


/* =========================================================
   GET DATA
========================================================= */

$cancellationId = (int) ($_POST['cancellation_id'] ?? 0);
$action         = $_POST['action'] ?? '';


/* =========================================================
   VALIDATE
========================================================= */

if ($cancellationId <= 0) {
    $_SESSION['cancellation_message']      = "Invalid cancellation request.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}

if (!in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['cancellation_message']      = "Invalid cancellation action.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}


/* =========================================================
   GET CANCELLATION
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "
    SELECT
        id,
        order_id,
        status,
        refund_amount,
        refund_status
    FROM order_cancellations
    WHERE id = ?
    LIMIT 1
    "
);

if (!$stmt) {
    $_SESSION['cancellation_message']      = "Database error.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $cancellationId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$cancellation = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   CHECK REQUEST
========================================================= */

if (!$cancellation) {
    $_SESSION['cancellation_message']      = "Cancellation request was not found.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}


/* =========================================================
   ONLY PENDING REQUESTS
========================================================= */

if ($cancellation['status'] !== 'Pending') {
    $_SESSION['cancellation_message']      = "This cancellation request has already been processed.";
    $_SESSION['cancellation_message_type'] = "error";
    header("Location: cancellations.php");
    exit();
}


$orderId      = (int) $cancellation['order_id'];
$refundAmount = (float) $cancellation['refund_amount'];


/* =========================================================
   APPROVE
========================================================= */

if ($action === 'approve') {

    mysqli_begin_transaction($conn);

    try {

        /* -----------------------------------------------
           LOCK ORDER ROW (prevents race)
        ------------------------------------------------ */

        $lockStmt = mysqli_prepare(
            $conn,
            "SELECT id, stock_deducted, status
             FROM orders
             WHERE id = ?
             FOR UPDATE"
        );

        if (!$lockStmt) {
            throw new Exception("Unable to lock order.");
        }

        mysqli_stmt_bind_param($lockStmt, "i", $orderId);
        mysqli_stmt_execute($lockStmt);

        $lockRes  = mysqli_stmt_get_result($lockStmt);
        $orderRow = mysqli_fetch_assoc($lockRes);

        mysqli_stmt_close($lockStmt);

        if (!$orderRow) {
            throw new Exception("Order not found.");
        }

        if ($orderRow['status'] === 'Cancelled') {
            throw new Exception("Order is already cancelled.");
        }

        if ($orderRow['status'] === 'Delivered') {
            throw new Exception("Delivered orders cannot be cancelled.");
        }


        /* -----------------------------------------------
           RESTORE STOCK IF PREVIOUSLY DEDUCTED
        ------------------------------------------------ */

        if ((int)$orderRow['stock_deducted'] === 1) {

            $itemsStmt = mysqli_prepare(
                $conn,
                "SELECT product_id, quantity
                 FROM order_items
                 WHERE order_id = ?"
            );

            if (!$itemsStmt) {
                throw new Exception("Unable to load order items.");
            }

            mysqli_stmt_bind_param($itemsStmt, "i", $orderId);
            mysqli_stmt_execute($itemsStmt);

            $itemsRes = mysqli_stmt_get_result($itemsStmt);

            $items = [];

            while ($row = mysqli_fetch_assoc($itemsRes)) {
                $items[] = $row;
            }

            mysqli_stmt_close($itemsStmt);

            foreach ($items as $item) {

                $productId = (int)$item['product_id'];
                $qty       = (int)$item['quantity'];

                if ($productId <= 0 || $qty <= 0) {
                    continue;
                }

                $restoreStmt = mysqli_prepare(
                    $conn,
                    "UPDATE products
                     SET stock = stock + ?
                     WHERE id = ?"
                );

                if (!$restoreStmt) {
                    throw new Exception("Unable to restore stock.");
                }

                mysqli_stmt_bind_param(
                    $restoreStmt,
                    "ii",
                    $qty,
                    $productId
                );

                if (!mysqli_stmt_execute($restoreStmt)) {
                    mysqli_stmt_close($restoreStmt);
                    throw new Exception("Stock could not be restored.");
                }

                mysqli_stmt_close($restoreStmt);
            }

            /* Reset stock_deducted flag */
            $resetStmt = mysqli_prepare(
                $conn,
                "UPDATE orders SET stock_deducted = 0 WHERE id = ?"
            );

            if ($resetStmt) {
                mysqli_stmt_bind_param($resetStmt, "i", $orderId);
                mysqli_stmt_execute($resetStmt);
                mysqli_stmt_close($resetStmt);
            }
        }


        /* -----------------------------------------------
           UPDATE CANCELLATION RECORD
        ------------------------------------------------ */

        $refundStatus =
            $refundAmount > 0
                ? 'Pending'
                : 'Not Required';

        $cancelStmt = mysqli_prepare(
            $conn,
            "
            UPDATE order_cancellations
            SET
                status        = 'Approved',
                refund_status = ?,
                refunded_at   = NULL
            WHERE id = ?
            AND status = 'Pending'
            "
        );

        if (!$cancelStmt) {
            throw new Exception("Unable to update cancellation.");
        }

        mysqli_stmt_bind_param(
            $cancelStmt,
            "si",
            $refundStatus,
            $cancellationId
        );

        if (!mysqli_stmt_execute($cancelStmt)) {
            mysqli_stmt_close($cancelStmt);
            throw new Exception("Could not update cancellation request.");
        }

        mysqli_stmt_close($cancelStmt);


        /* -----------------------------------------------
           UPDATE ORDER (status + tracking_status)
        ------------------------------------------------ */

        $orderStmt = mysqli_prepare(
            $conn,
            "
            UPDATE orders
            SET
                status          = 'Cancelled',
                tracking_status = 'Cancelled'
            WHERE id = ?
            AND status NOT IN ('Delivered', 'Cancelled')
            "
        );

        if (!$orderStmt) {
            throw new Exception("Unable to update order.");
        }

        mysqli_stmt_bind_param($orderStmt, "i", $orderId);

        if (!mysqli_stmt_execute($orderStmt)) {
            mysqli_stmt_close($orderStmt);
            throw new Exception("Could not update order status.");
        }

        mysqli_stmt_close($orderStmt);


        /* -----------------------------------------------
           COMMIT
        ------------------------------------------------ */

        mysqli_commit($conn);

        $_SESSION['cancellation_message']      = "Cancellation approved. Order marked as Cancelled and stock restored.";
        $_SESSION['cancellation_message_type'] = "success";

    } catch (Exception $e) {

        mysqli_rollback($conn);

        $_SESSION['cancellation_message']      = "Failed to approve cancellation: " . $e->getMessage();
        $_SESSION['cancellation_message_type'] = "error";
    }

    header("Location: cancellations.php");
    exit();
}


/* =========================================================
   REJECT
========================================================= */

if ($action === 'reject') {

    $stmt = mysqli_prepare(
        $conn,
        "
        UPDATE order_cancellations
        SET status = 'Rejected'
        WHERE id = ?
        AND status = 'Pending'
        "
    );

    if (!$stmt) {
        $_SESSION['cancellation_message']      = "Database error.";
        $_SESSION['cancellation_message_type'] = "error";
        header("Location: cancellations.php");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "i", $cancellationId);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['cancellation_message']      = "Cancellation request rejected successfully.";
        $_SESSION['cancellation_message_type'] = "success";
    } else {
        $_SESSION['cancellation_message']      = "Failed to reject cancellation request.";
        $_SESSION['cancellation_message_type'] = "error";
    }

    mysqli_stmt_close($stmt);

    header("Location: cancellations.php");
    exit();
}