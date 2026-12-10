<?php

session_start();

/* =========================================================
   ADMIN AUTHENTICATION
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

include "../php/db.php";


/* =========================================================
   GET MESSAGE ID
========================================================= */

$message_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($message_id <= 0) {
    header("Location: contact_messages.php");
    exit();
}


/* =========================================================
   GET MESSAGE
========================================================= */

$sql = "
    SELECT
        id,
        full_name,
        email,
        phone,
        subject,
        message,
        created_at
    FROM contact_messages
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param($stmt, "i", $message_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$message_data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);


/* =========================================================
   MESSAGE NOT FOUND
========================================================= */

if (!$message_data) {
    header("Location: contact_messages.php");
    exit();
}


/* =========================================================
   SAFE DATA
========================================================= */

$full_name = htmlspecialchars($message_data['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($message_data['email'] ?? '', ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($message_data['phone'] ?? '', ENT_QUOTES, 'UTF-8');
$subject = htmlspecialchars($message_data['subject'] ?? '', ENT_QUOTES, 'UTF-8');

// nl2br converts new lines to <br>, htmlspecialchars prevents XSS
$message = nl2br(htmlspecialchars($message_data['message'] ?? '', ENT_QUOTES, 'UTF-8'));

// For the reply link (URL encoded to prevent breaking the link)
$reply_subject = rawurlencode("Re: " . ($message_data['subject'] ?? ''));


/* =========================================================
   DATE
========================================================= */

$date = !empty($message_data['created_at']) 
    ? date("d M Y, h:i A", strtotime($message_data['created_at'])) 
    : "-";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Message | GlowCare Admin</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Your existing Admin CSS -->
    <link rel="stylesheet" href="css/admin.css">
    
    <!-- Embedded CSS to fix layout and style the message -->
    <style>
        /* =========================================================
           STANDALONE ADMIN LAYOUT (Overrides broken includes)
        ========================================================= */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f4f8f5; color: #37474f; }
        
        .admin-wrapper { display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 260px; background: #1b5e20; color: #fff; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 20px; font-size: 22px; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand span { display: block; font-size: 11px; opacity: 0.7; margin-top: 5px; letter-spacing: 1px; }
        .sidebar-menu { padding: 20px 0; flex: 1; }
        .sidebar-menu h3 { font-size: 11px; text-transform: uppercase; color: #81c784; padding: 0 20px; margin: 15px 0 10px; letter-spacing: 1px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #c8e6c9; text-decoration: none; font-size: 14px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); color: #fff; border-left: 4px solid #81c784; }

        /* Main Content */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        
        /* Topbar */
        .topbar { background: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e1e8e2; }
        .admin-profile { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .admin-profile i { font-size: 24px; color: #2e7d32; }

        /* Page Content */
        .content { padding: 30px; flex: 1; overflow-y: auto; }
        
        /* =========================================================
           VIEW MESSAGE SPECIFIC STYLES
        ========================================================= */
        .page-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; }
        .page-header h1 { color: #1b5e20; font-size: 28px; display: flex; align-items: center; gap: 10px; }
        .page-header p { color: #78909c; font-size: 14px; margin-top: 5px; }

        .back-btn { background: #fff; border: 1px solid #cfd8dc; color: #37474f; padding: 10px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s; }
        .back-btn:hover { border-color: #2e7d32; color: #2e7d32; }

        .message-view-card { background: #fff; border-radius: 14px; border: 1px solid #e1e8e2; box-shadow: 0 4px 15px rgba(0,0,0,0.03); overflow: hidden; }

        /* Card Header */
        .message-card-header { display: flex; justify-content: space-between; align-items: center; padding: 25px 30px; background: #f8fbf8; border-bottom: 1px solid #e1e8e2; flex-wrap: wrap; gap: 15px; }
        .customer-title { display: flex; align-items: center; gap: 15px; }
        .customer-icon { width: 50px; height: 50px; background: #e8f5e9; color: #2e7d32; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .customer-title h2 { color: #1b5e20; font-size: 22px; margin-bottom: 4px; }
        .customer-title span { color: #78909c; font-size: 13px; }
        .message-date { color: #78909c; font-size: 14px; display: flex; align-items: center; gap: 6px; }

        /* Customer Info Grid */
        .customer-information { display: flex; padding: 25px 30px; gap: 40px; border-bottom: 1px solid #edf1ee; flex-wrap: wrap; }
        .information-item { display: flex; align-items: flex-start; gap: 12px; }
        .information-icon { font-size: 18px; color: #2e7d32; margin-top: 2px; }
        .information-item span { display: block; font-size: 12px; color: #90a4ae; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
        .information-item a, .information-item strong { color: #37474f; font-size: 15px; font-weight: 600; text-decoration: none; }
        .information-item a:hover { color: #2e7d32; }

        /* Message Body */
        .subject-section, .message-section { padding: 25px 30px; border-bottom: 1px solid #edf1ee; }
        .section-label { display: block; font-size: 12px; font-weight: 700; color: #90a4ae; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; }
        .subject-section h3 { color: #1b5e20; font-size: 18px; }
        .full-message { background: #fafbfa; padding: 20px; border-radius: 10px; border: 1px solid #edf1ee; color: #37474f; font-size: 15px; line-height: 1.7; }

        /* Actions */
        .message-actions { padding: 25px 30px; display: flex; justify-content: flex-end; gap: 15px; background: #fafbfa; flex-wrap: wrap; }
        .action-btn { padding: 12px 20px; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s; border: none; cursor: pointer; }
        .back-action { background: #fff; border: 1px solid #cfd8dc; color: #546e7a; }
        .back-action:hover { background: #f5f8f5; }
        .reply-action { background: #2e7d32; color: #fff; }
        .reply-action:hover { background: #1b5e20; }

        /* Mobile */
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: flex-start; gap: 15px; }
            .customer-information { gap: 20px; flex-direction: column; }
        }
    </style>
</head>
<body>

<div class="admin-wrapper">

    <!-- FIXED SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            GlowCare <span>ADMIN PANEL</span>
        </div>
        <div class="sidebar-menu">
            <h3>Main Menu</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="products.php"><i class="bi bi-box-seam"></i> Products</a>
            
            <h3>Sales & Customers</h3>
            <a href="orders.php"><i class="bi bi-cart"></i> Orders</a>
            <a href="customers.php"><i class="bi bi-people"></i> Customers</a>
            
            <h3>Communication</h3>
            <a href="contact_messages.php" class="active"><i class="bi bi-envelope"></i> Messages</a>
            
            <h3>Settings</h3>
            <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </aside>

    <!-- FIXED MAIN CONTENT -->
    <main class="main-content">
        
        <div class="topbar">
            <div class="admin-profile">
                <i class="bi bi-person-circle"></i> 
                Welcome Back, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>
            </div>
        </div>

        <div class="content">

            <!-- PAGE HEADER -->
            <div class="page-header">
                <div>
                    <h1><i class="bi bi-envelope-paper-fill"></i> View Message</h1>
                    <p>View the complete message received from the customer.</p>
                </div>
                <a href="contact_messages.php" class="back-btn">
                    <i class="bi bi-arrow-left"></i> Back to Messages
                </a>
            </div>

            <!-- MESSAGE CARD -->
            <div class="message-view-card">

                <!-- MESSAGE HEADER -->
                <div class="message-card-header">
                    <div class="customer-title">
                        <div class="customer-icon">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div>
                            <h2><?= $full_name; ?></h2>
                            <span>Customer Message #<?= (int)$message_data['id']; ?></span>
                        </div>
                    </div>
                    <div class="message-date">
                        <i class="bi bi-calendar3"></i> <?= $date; ?>
                    </div>
                </div>

                <!-- CUSTOMER INFORMATION -->
                <div class="customer-information">
                    <div class="information-item">
                        <div class="information-icon"><i class="bi bi-envelope-fill"></i></div>
                        <div>
                            <span>Email</span>
                            <a href="mailto:<?= $email; ?>"><?= $email; ?></a>
                        </div>
                    </div>

                    <div class="information-item">
                        <div class="information-icon"><i class="bi bi-telephone-fill"></i></div>
                        <div>
                            <span>Phone</span>
                            <?php if (!empty($phone)): ?>
                                <a href="tel:<?= $phone; ?>"><?= $phone; ?></a>
                            <?php else: ?>
                                <strong>Not provided</strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- SUBJECT -->
                <div class="subject-section">
                    <span class="section-label"><i class="bi bi-chat-square-text-fill"></i> Subject</span>
                    <h3><?= $subject; ?></h3>
                </div>

                <!-- FULL MESSAGE -->
                <div class="message-section">
                    <span class="section-label"><i class="bi bi-chat-left-text-fill"></i> Customer Message</span>
                    <div class="full-message">
                        <?= $message; ?>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="message-actions">
                    <a href="contact_messages.php" class="action-btn back-action">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                    <a href="mailto:<?= $email; ?>?subject=<?= $reply_subject; ?>" class="action-btn reply-action">
                        <i class="bi bi-reply-fill"></i> Reply to Customer
                    </a>
                </div>

            </div>
        </div>
    </main>
</div>

</body>
</html>