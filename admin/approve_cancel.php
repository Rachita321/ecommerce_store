<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================
   GET REQUEST ID
========================================= */

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id) {

    header(
        "Location: cancellation_requests.php?error=invalid_id"
    );

    exit();

}


/* =========================================
   GET CANCELLATION REQUEST + ORDER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        oc.id,
        oc.order_id,
        oc.status,

        o.tracking_status,
        o.payment_method,
        o.payment_status,
        o.total

     FROM order_cancellations oc

     INNER JOIN orders o
        ON oc.order_id = o.id

     WHERE oc.id = ?

     LIMIT 1"
);


mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id
);


mysqli_stmt_execute($stmt);


$result = mysqli_stmt_get_result($stmt);


$request = mysqli_fetch_assoc($result);


/* =========================================
   REQUEST NOT FOUND
========================================= */

if (!$request) {

    header(
        "Location: cancellation_requests.php?error=not_found"
    );

    exit();

}


/* =========================================
   CHECK ALREADY PROCESSED
========================================= */

if (
    $request['status'] !== 'Pending'
) {

    header(
        "Location: cancellation_requests.php?error=already_processed"
    );

    exit();

}


/* =========================================
   SAFETY CHECK
   ONLY ORDER PLACED CAN BE CANCELLED
========================================= */

if (
    trim(
        (string) $request['tracking_status']
    ) !== 'Order Placed'
) {

    header(
        "Location: cancellation_requests.php?error=update_failed"
    );

    exit();

}


/* =========================================
   DETERMINE REFUND
========================================= */

$paymentMethod = strtolower(
    trim(
        (string) $request['payment_method']
    )
);


$paymentStatus = strtolower(
    trim(
        (string) $request['payment_status']
    )
);


$orderTotal = (float) $request['total'];


/*
 * Default values.
 */

$refundAmount = 0.00;

$refundStatus = 'Not Required';


/*
 * Online + Paid
 *
 * Since this is a demo payment system,
 * we simulate the refund instead of
 * actually transferring money.
 */

if (
    $paymentMethod !== 'cod'
    &&
    $paymentStatus === 'paid'
) {

    $refundAmount = $orderTotal;

    $refundStatus = 'Pending';

}


/* =========================================
   START TRANSACTION
========================================= */

mysqli_begin_transaction($conn);


try {


    /* =====================================
       UPDATE CANCELLATION
    ====================================== */

    $cancelUpdate = mysqli_prepare(
        $conn,
        "UPDATE order_cancellations

         SET
            status = 'Approved',
            refund_amount = ?,
            refund_status = ?,
            refunded_at = NULL

         WHERE id = ?

         AND status = 'Pending'"
    );


    mysqli_stmt_bind_param(
        $cancelUpdate,
        'dsi',
        $refundAmount,
        $refundStatus,
        $id
    );


    if (
        !mysqli_stmt_execute(
            $cancelUpdate
        )
    ) {

        throw new Exception(
            "Cancellation update failed."
        );

    }


    /*
     * Make sure exactly one cancellation
     * request was updated.
     */

    if (
        mysqli_stmt_affected_rows(
            $cancelUpdate
        ) !== 1
    ) {

        throw new Exception(
            "Cancellation request was already processed."
        );

    }


    /* =====================================
       UPDATE ORDER
    ====================================== */

    $orderUpdate = mysqli_prepare(
        $conn,
        "UPDATE orders

         SET
            status = 'Cancelled',
            tracking_status = 'Cancelled'

         WHERE id = ?"
    );


    mysqli_stmt_bind_param(
        $orderUpdate,
        'i',
        $request['order_id']
    );


    if (
        !mysqli_stmt_execute(
            $orderUpdate
        )
    ) {

        throw new Exception(
            "Order update failed."
        );

    }


    /* =====================================
       COMMIT
    ====================================== */

    mysqli_commit($conn);


    /* =====================================
       REDIRECT
    ====================================== */

    header(
        "Location: cancellation_requests.php?success=approved"
    );

    exit();


} catch (Exception $e) {


    /* =====================================
       ROLLBACK
    ====================================== */

    mysqli_rollback($conn);


    header(
        "Location: cancellation_requests.php?error=update_failed"
    );

    exit();

}

?>