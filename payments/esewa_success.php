<?php
session_start();

// Because this file is inside the 'php' folder, we include db.php directly
include "db.php";

if (!isset($_GET['data'])) {
    die("Invalid Payment Response.");
}

$data = json_decode(base64_decode($_GET['data']), true);

if (!$data) {
    die("Invalid Payment Data.");
}

$status           = $data['status'] ?? '';
$transaction_uuid = $data['transaction_uuid'] ?? '';
$total_amount     = $data['total_amount'] ?? '0';
$transaction_code = $data['transaction_code'] ?? '';

if ($status == "COMPLETE") {

    // Secure query using prepared statements to prevent SQL injection
    // We match the order by transaction_uuid and total amount
    $stmt = $conn->prepare("
        UPDATE orders
        SET payment_status = 'Paid'
        WHERE transaction_uuid = ? AND total = ?
        LIMIT 1
    ");
    
    if ($stmt) {
        $stmt->bind_param("ss", $transaction_uuid, $total_amount);
        $stmt->execute();
        $stmt->close();
    }

} else {
    header("Location: esewa_failure.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Payment Successful</title>
    <style>
        body {
            font-family: Poppins, sans-serif;
            background: #f6fff6;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .card {
            background: #fff;
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, .1);
            text-align: center;
            max-width: 500px;
        }

        .success {
            font-size: 80px;
            color: #2e7d32;
        }

        h1 {
            color: #2e7d32;
            margin-top: 10px;
        }

        p {
            font-size: 18px;
            color: #555;
        }

        .btn {
            display: inline-block;
            margin-top: 25px;
            padding: 14px 30px;
            background: #2e7d32;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
        }

        .btn:hover {
            background: #1b5e20;
        }
    </style>
</head>

<body>

    <div class="card">
        <div class="success">✔</div>
        <h1>Payment Successful</h1>
        <p>Your payment has been completed successfully.</p>
        <p><strong>Transaction ID:</strong><br>
            <?= htmlspecialchars($transaction_code, ENT_QUOTES) ?></p>
        <a href="../my_orders.php" class="btn">View My Orders</a>
    </div>

</body>

</html>