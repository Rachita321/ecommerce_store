<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================
   GET CANCELLATION REQUEST ID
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
   GET CANCELLATION + ORDER
========================================= */

$stmt = mysqli_prepare(
    $conn,

    "SELECT
        oc.id,
        oc.order_id,
        oc.status,
        oc.refund_amount,
        oc.refund_status,

        o.order_number,
        o.payment_method,
        o.payment_status,
        o.status AS order_status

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
   CHECK CANCELLATION STATUS
========================================= */

if (
    $request['status'] !== 'Approved'
) {

    header(
        "Location: cancellation_requests.php?error=update_failed"
    );

    exit();

}


/* =========================================
   CHECK REFUND STATUS
========================================= */

if (
    $request['refund_status'] !== 'Pending'
) {

    header(
        "Location: cancellation_requests.php?error=already_processed"
    );

    exit();

}


/* =========================================
   CHECK REFUND AMOUNT
========================================= */

$refundAmount = (float) $request['refund_amount'];


if ($refundAmount <= 0) {

    header(
        "Location: cancellation_requests.php?error=refund_failed"
    );

    exit();

}


/* =========================================
   CHECK PAYMENT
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


/*
 * Refund is only possible for
 * online payments that were paid.
 */

if (
    $paymentMethod === 'cod'
    ||
    $paymentStatus !== 'paid'
) {

    header(
        "Location: cancellation_requests.php?error=refund_failed"
    );

    exit();

}


/* =========================================
   START TRANSACTION
========================================= */

mysqli_begin_transaction($conn);


try {


    /* =====================================
       UPDATE REFUND STATUS
    ====================================== */

    $refundUpdate = mysqli_prepare(
        $conn,

        "UPDATE order_cancellations

         SET
            refund_status = 'Processing'

         WHERE id = ?

         AND status = 'Approved'

         AND refund_status = 'Pending'"
    );


    mysqli_stmt_bind_param(
        $refundUpdate,
        'i',
        $id
    );


    if (
        !mysqli_stmt_execute(
            $refundUpdate
        )
    ) {

        throw new Exception(
            "Refund update failed."
        );

    }


    /* =====================================
       MAKE SURE UPDATE HAPPENED
    ====================================== */

    if (
        mysqli_stmt_affected_rows(
            $refundUpdate
        ) !== 1
    ) {

        throw new Exception(
            "Refund has already been processed."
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
        "Location: cancellation_requests.php?success=refund_processing"
    );

    exit();


} catch (Exception $e) {


    /* =====================================
       ROLLBACK
    ====================================== */

    mysqli_rollback($conn);


    header(
        "Location: cancellation_requests.php?error=refund_failed"
    );

    exit();

}

?>