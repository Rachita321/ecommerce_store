<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require 'php/db.php';


/* =========================================
   CUSTOMER ID
========================================= */

$userId = (int) $_SESSION['user_id'];


/* =========================================
   ORDER ID
========================================= */

$orderId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);


if (!$orderId) {

    header('Location: my_orders.php');

    exit();

}


/* =========================================
   GET ORDER
========================================= */

$stmt = mysqli_prepare(
    $conn,

    "SELECT
        id,
        order_number,
        user_id,
        fullname,
        total,
        payment_method,
        payment_status,
        status,
        tracking_status

     FROM orders

     WHERE id = ?
     AND user_id = ?

     LIMIT 1"
);


mysqli_stmt_bind_param(
    $stmt,
    'ii',
    $orderId,
    $userId
);


mysqli_stmt_execute($stmt);


$result =
    mysqli_stmt_get_result($stmt);


$order =
    mysqli_fetch_assoc($result);


if (!$order) {

    header('Location: my_orders.php');

    exit();

}


/* =========================================
   CANCELLATION RULE
========================================= */

$trackingStatus = trim(
    (string) (
        $order['tracking_status']
        ?? ''
    )
);


/*
 * CUSTOMER CAN CANCEL ONLY
 * WHEN TRACKING STATUS IS
 * EXACTLY "Order Placed".
 */

if ($trackingStatus !== 'Order Placed') {

    header(
        'Location: my_orders.php?error=cancel_not_allowed'
    );

    exit();

}


/* =========================================
   CHECK EXISTING REQUEST
========================================= */

$check = mysqli_prepare(
    $conn,

    "SELECT id, status

     FROM order_cancellations

     WHERE order_id = ?

     LIMIT 1"
);


mysqli_stmt_bind_param(
    $check,
    'i',
    $orderId
);


mysqli_stmt_execute($check);


$existing =
    mysqli_fetch_assoc(
        mysqli_stmt_get_result($check)
    );


if ($existing) {

    if ($existing['status'] === 'Pending') {

        header(
            'Location: my_orders.php?error=already_requested'
        );

        exit();

    }


    if ($existing['status'] === 'Approved') {

        header(
            'Location: my_orders.php?error=already_cancelled'
        );

        exit();

    }

}


/* =========================================
   FORM SUBMISSION
========================================= */

$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $reason = trim(
        $_POST['reason'] ?? ''
    );


    if ($reason === '') {

        $error =
            'Please select a cancellation reason.';

    }


    /*
     * SECURITY CHECK AGAIN
     *
     * Check the order status again
     * before creating the request.
     */

    if ($error === '') {


        $verify = mysqli_prepare(
            $conn,

            "SELECT tracking_status

             FROM orders

             WHERE id = ?
             AND user_id = ?

             LIMIT 1"
        );


        mysqli_stmt_bind_param(
            $verify,
            'ii',
            $orderId,
            $userId
        );


        mysqli_stmt_execute($verify);


        $verifyResult =
            mysqli_stmt_get_result($verify);


        $verifyOrder =
            mysqli_fetch_assoc(
                $verifyResult
            );


        if (
            !$verifyOrder ||
            trim(
                (string) $verifyOrder['tracking_status']
            ) !== 'Order Placed'
        ) {

            $error =
                'This order can no longer be cancelled.';

        }

    }


    /* =====================================
       SAVE CANCELLATION REQUEST
    ====================================== */

    if ($error === '') {


        $insert = mysqli_prepare(
            $conn,

            "INSERT INTO order_cancellations
            (
                order_id,
                reason,
                status,
                requested_at
            )

            VALUES
            (
                ?,
                ?,
                'Pending',
                NOW()
            )"
        );


        mysqli_stmt_bind_param(
            $insert,
            'is',
            $orderId,
            $reason
        );


        if (mysqli_stmt_execute($insert)) {


            header(
                'Location: my_orders.php?success=cancellation_requested'
            );

            exit();


        } else {

            $error =
                'Unable to submit cancellation request.';

        }

    }

}


/* =========================================
   ESCAPE FUNCTION
========================================= */

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!doctype html>

<html lang="en">

<head>

<meta charset="utf-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<title>
Cancel Order | GlowCare
</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<link
    rel="stylesheet"
    href="css/navbar.css"
>


<link
    rel="stylesheet"
    href="css/footer.css"
>

<link rel="stylesheet" href="css/cancel_order.css">


<style>

body {

    background: #f6fbf6;
    font-family: Arial, sans-serif;

}


.cancel-container {

    max-width: 700px;

    margin: 60px auto;

    padding: 20px;

}


.cancel-card {

    background: #ffffff;

    border-radius: 18px;

    padding: 35px;

    box-shadow:
        0 10px 30px rgba(0,0,0,0.08);

}


.cancel-card h1 {

    color: #2e7d32;

    margin-bottom: 10px;

}


.order-info {

    background: #f1f8f1;

    padding: 20px;

    border-radius: 12px;

    margin: 25px 0;

}


.order-info p {

    margin: 8px 0;

}


label {

    font-weight: 600;

    display: block;

    margin-bottom: 8px;

}


select,
textarea {

    width: 100%;

    padding: 12px;

    border: 1px solid #d5d5d5;

    border-radius: 10px;

    margin-bottom: 20px;

}


textarea {

    min-height: 100px;

    resize: vertical;

}


.cancel-submit {

    width: 100%;

    padding: 13px;

    border: none;

    border-radius: 10px;

    background: #d32f2f;

    color: white;

    font-weight: 600;

    cursor: pointer;

}


.cancel-submit:hover {

    background: #b71c1c;

}


.back-link {

    display: inline-block;

    margin-top: 15px;

    color: #2e7d32;

    text-decoration: none;

    font-weight: 600;

}


.error-message {

    background: #ffebee;

    color: #c62828;

    padding: 12px 15px;

    border-radius: 10px;

    margin-bottom: 20px;

}

</style>

</head>


<body>


<?php include 'includes/header.php'; ?>


<main class="cancel-container">


<div class="cancel-card">


<h1>
❌ Cancel Order
</h1>


<p>
Please tell us why you would like to cancel this order.
</p>


<?php if ($error !== ''): ?>

<div class="error-message">

<?= e($error) ?>

</div>

<?php endif; ?>


<div class="order-info">


<p>

<strong>
Order Number:
</strong>

<?= e($order['order_number']) ?>

</p>


<p>

<strong>
Total:
</strong>

Rs <?= number_format(
    (float) $order['total'],
    2
) ?>

</p>


<p>

<strong>
Payment Method:
</strong>

<?= e(
    $order['payment_method']
    ?: 'Not available'
) ?>

</p>


<p>

<strong>
Payment Status:
</strong>

<?= e(
    $order['payment_status']
    ?: 'Not available'
) ?>

</p>


<p>

<strong>
Current Status:
</strong>

<?= e($trackingStatus) ?>

</p>


</div>


<form
    method="POST"
    action=""
>


<label for="reason">

Cancellation Reason

</label>


<select name="reason" id="reason" required>


<option value="">
Select a reason
</option>


<option value="Changed my mind">
Changed my mind
</option>


<option value="Ordered by mistake">
Ordered by mistake
</option>


<option value="Found a better product">
Found a better product
</option>


<option value="Delivery takes too long">
Delivery takes too long
</option>


<option value="Wrong product ordered">
Wrong product ordered
</option>


<option value="Other">
Other
</option>


</select>


<label for="reason">
    Cancellation Reason
</label>

<textarea
    name="reason"
    id="reason"
    required
    placeholder="Example: I ordered this product by mistake..."
></textarea>

<button
    type="submit"
    class="cancel-submit"
>

Submit Cancellation Request

</button>


</form>


<a
    href="my_orders.php"
    class="back-link"
>

← Back to My Orders

</a>


</div>


</main>


<?php include 'includes/footer.php'; ?>


</body>

</html>