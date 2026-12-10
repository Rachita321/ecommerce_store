<?php
session_start();

// Connect to the database
require_once "db.php";

if (!isset($conn)) {
    die("Database connection variable \$conn is missing in db.php");
}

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

    // 1. Update the order to Paid
    $stmt = $conn->prepare("
        UPDATE orders
        SET payment_status = 'Paid', status = 'Confirmed'
        WHERE transaction_uuid = ? AND total = ?
        LIMIT 1
    ");
    
    if ($stmt) {
        $stmt->bind_param("ss", $transaction_uuid, $total_amount);
        $stmt->execute();
        $stmt->close();
    }

    // 2. Fetch the Order ID to create the notification
    $order_id = 0;
    $get_order = $conn->prepare("SELECT id FROM orders WHERE transaction_uuid = ? LIMIT 1");
    if ($get_order) {
        $get_order->bind_param("s", $transaction_uuid);
        $get_order->execute();
        $get_order->bind_result($order_id);
        $get_order->fetch();
        $get_order->close();
    }

    // 3. Insert notification for the admin
    if ($order_id > 0) {
        $notif_title = "New eSewa Order";
        $notif_msg = "A new order (#" . $order_id . ") has been placed and paid via eSewa (NPR " . number_format((float)$total_amount, 2) . ").";
        $notif_link = "order_details.php?id=" . $order_id;
        $recipient_type = "admin";
        $is_read = 0;

        $notif_stmt = $conn->prepare("
            INSERT INTO notifications (order_id, title, message, link, recipient_type, is_read, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        if ($notif_stmt) {
            $notif_stmt->bind_param("issssi", $order_id, $notif_title, $notif_msg, $notif_link, $recipient_type, $is_read);
            $notif_stmt->execute();
            $notif_stmt->close();
        }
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
        body { font-family: Poppins, sans-serif; background: #f6fff6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #fff; padding: 50px; border-radius: 20px; box-shadow: 0 15px 40px rgba(0, 0, 0, .1); text-align: center; max-width: 500px; }
        .success { font-size: 80px; color: #2e7d32; }
        h1 { color: #2e7d32; margin-top: 10px; }
        p { font-size: 18px; color: #555; }
        .btn { display: inline-block; margin-top: 25px; padding: 14px 30px; background: #2e7d32; color: #fff; text-decoration: none; border-radius: 8px; }
        .btn:hover { background: #1b5e20; }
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