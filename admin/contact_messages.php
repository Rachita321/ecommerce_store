<?php
/* =========================================================
   SESSION & AUTH
========================================================= */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

require "../php/db.php";

$page = "messages";
$pageTitle = "Contact Messages";

/* =========================================================
   ACTIONS (Mark Read & Delete)
========================================================= */
if (isset($_GET['read'])) {
    $id = filter_input(INPUT_GET, 'read', FILTER_VALIDATE_INT);
    if ($id) {
        mysqli_query($conn, "UPDATE contact_messages SET is_read = 1 WHERE id = $id");
    }
    header("Location: contact_messages.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    if ($id) {
        mysqli_query($conn, "DELETE FROM contact_messages WHERE id = $id");
    }
    header("Location: contact_messages.php");
    exit();
}

/* =========================================================
   SEARCH & FETCH
========================================================= */
$search = trim($_GET['search'] ?? '');
$sql = "SELECT * FROM contact_messages";
if ($search !== '') {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $sql .= " WHERE (full_name LIKE '%$search_safe%' OR email LIKE '%$search_safe%' OR subject LIKE '%$search_safe%')";
}
$sql .= " ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);

/* =========================================================
   STATS
========================================================= */
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM contact_messages"))['total'];
$unread = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM contact_messages WHERE is_read = 0"))['total'];
$today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) total FROM contact_messages WHERE DATE(created_at) = CURDATE()"))['total'];

/* =========================================================
   LOAD HEADER
========================================================= */
include "includes/header.php";
?>

<!-- Load your actual CSS files -->
<link rel="stylesheet" href="css/admin.css">
<link rel="stylesheet" href="css/admin-sidebar.css">
<link rel="stylesheet" href="css/admin-topbar.css">

<style>
    /* FORCE MAIN CONTENT TO PUSH RIGHT */
    .main {
        margin-left: 260px;
        width: calc(100% - 260px);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        background: #f4f7f5;
    }

    .content {
        padding: 30px;
        flex: 1;
    }

    /* PAGE HEADER */
    .page-header { margin-bottom: 25px; }
    .page-header h1 { color: #1b5e20; font-size: 28px; display: flex; align-items: center; gap: 10px; margin: 0; font-weight: 700; }
    .page-header p { color: #78909c; font-size: 14px; margin-top: 5px; }

    /* STATS CARDS */
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 25px; }
    .stat-card { background: #fff; border: 1px solid #e1e8e2; border-radius: 12px; padding: 20px; box-shadow: 0 3px 12px rgba(0,0,0,0.02); }
    .stat-card h3 { color: #78909c; font-size: 14px; font-weight: 500; margin: 0 0 8px 0; }
    .stat-card h2 { color: #2e7d32; font-size: 28px; font-weight: 700; margin: 0; }

    /* TOOLBAR */
    .toolbar { display: flex; gap: 10px; margin-bottom: 25px; background: #fff; padding: 15px; border-radius: 12px; border: 1px solid #e1e8e2; flex-wrap: wrap; }
    .search-input { position: relative; flex: 1; min-width: 250px; }
    .search-input i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #90a4ae; }
    .search-input input { width: 100%; padding: 12px 15px 12px 42px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 14px; outline: none; }
    .search-input input:focus { border-color: #2e7d32; }
    
    .btn { padding: 0 20px; border-radius: 8px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; border: none; height: 44px; font-size: 14px; }
    .btn-green { background: #2e7d32; color: #fff; }
    .btn-green:hover { background: #1b5e20; }
    .btn-clear { background: #ffebee; color: #c62828; }
    .btn-blue { background: #1976d2; color: #fff; }
    .btn-blue:hover { background: #1565c0; }

    /* =======================================================
       MESSAGE CARDS DESIGN
       ======================================================= */
    .messages-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .message-card {
        background: #ffffff;
        border: 1px solid #e1e8e2;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        transition: all 0.3s ease;
    }

    .message-card.unread {
        border-left: 5px solid #2e7d32;
        background: #fbfdfb;
    }

    .message-card:hover {
        box-shadow: 0 8px 25px rgba(20, 83, 45, 0.08);
        transform: translateY(-2px);
    }

    .message-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 1px solid #f0f4f1;
        padding-bottom: 15px;
        margin-bottom: 15px;
    }

    .sender-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .sender-icon {
        width: 48px;
        height: 48px;
        background: #e8f5e9;
        color: #2e7d32;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    .sender-info h3 {
        margin: 0 0 4px;
        font-size: 18px;
        font-weight: 600;
        color: #1b5e20;
    }

    .sender-info span {
        font-size: 14px;
        color: #78909c;
    }

    .unread-badge {
        background: #e8f5e9;
        color: #2e7d32;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 20px;
        text-transform: uppercase;
    }

    .read-badge {
        background: #f5f5f5;
        color: #78909c;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 20px;
        text-transform: uppercase;
    }

    .message-content h4 {
        font-size: 17px;
        font-weight: 600;
        color: #37474f;
        margin: 0 0 10px 0;
    }

    .message-content p {
        font-size: 15px;
        color: #546e7a;
        line-height: 1.6;
        margin: 0;
    }

    .message-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #f0f4f1;
        flex-wrap: wrap;
        gap: 15px;
    }

    .message-contact {
        display: flex;
        gap: 20px;
        font-size: 13px;
        color: #90a4ae;
    }

    .message-actions {
        display: flex;
        gap: 10px;
    }

    .message-actions a {
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
    }

    .read-btn { background: #e8f5e9; color: #2e7d32; }
    .read-btn:hover { background: #2e7d32; color: #fff; }
    
    .reply-btn { background: #e3f2fd; color: #1976d2; }
    .reply-btn:hover { background: #1976d2; color: #fff; }
    
    .delete-btn { background: #ffebee; color: #d32f2f; }
    .delete-btn:hover { background: #d32f2f; color: #fff; }

    .empty-messages {
        text-align: center;
        padding: 80px 20px;
        background: #fff;
        border-radius: 16px;
        border: 2px dashed #dce5df;
    }

    .empty-messages i {
        font-size: 50px;
        color: #b9cbbd;
        margin-bottom: 20px;
    }

    .empty-messages h2 {
        font-size: 24px;
        color: #1b5e20;
        margin-bottom: 10px;
    }
    
    @media (max-width: 900px) {
        .main { margin-left: 0; width: 100%; }
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
        .message-footer { flex-direction: column; align-items: flex-start; }
    }
</style>

<!-- YOUR REAL SIDEBAR -->
<?php include "includes/sidebar.php"; ?>

<!-- MAIN WRAPPER -->
<div class="main">

    <!-- YOUR REAL TOPBAR -->
    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="page-header">
            <h1><i class="bi bi-envelope-paper-fill"></i> Contact Messages</h1>
            <p>Manage your customer support messages. (<?= $total; ?> total)</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><h3>Total Messages</h3><h2><?= $total; ?></h2></div>
            <div class="stat-card"><h3>Unread</h3><h2><?= $unread; ?></h2></div>
            <div class="stat-card"><h3>Today</h3><h2><?= $today; ?></h2></div>
            <div class="stat-card"><h3>Replied</h3><h2>0</h2></div>
        </div>

        <form method="GET" class="toolbar">
            <div class="search-input">
                <i class="bi bi-search"></i>
                <input type="text" name="search" placeholder="Search name, email or subject..." value="<?= htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-green"><i class="bi bi-search"></i> Search</button>
            <a href="contact_messages.php" class="btn btn-blue"><i class="bi bi-arrow-clockwise"></i> Refresh</a>
            <?php if ($search !== ''): ?>
                <a href="contact_messages.php" class="btn btn-clear"><i class="bi bi-x-circle"></i> Clear</a>
            <?php endif; ?>
        </form>

        <!-- MESSAGES CARDS LIST -->
        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="messages-container">
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="message-card <?= $row['is_read'] == 0 ? 'unread' : ''; ?>">
                        
                        <div class="message-card-header">
                            <div class="sender-info">
                                <div class="sender-icon">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <div>
                                    <h3><?= htmlspecialchars($row['full_name']); ?></h3>
                                    <span><?= htmlspecialchars($row['email']); ?></span>
                                </div>
                            </div>

                            <?php if ($row['is_read'] == 0): ?>
                                <span class="unread-badge">New</span>
                            <?php else: ?>
                                <span class="read-badge">Read</span>
                            <?php endif; ?>
                        </div>

                        <div class="message-content">
                            <h4><?= htmlspecialchars($row['subject']); ?></h4>
                            <p><?= nl2br(htmlspecialchars($row['message'])); ?></p>
                        </div>

                        <div class="message-footer">
                            <div class="message-contact">
                                <?php if (!empty($row['phone'])): ?>
                                    <span><i class="bi bi-telephone"></i> <?= htmlspecialchars($row['phone']); ?></span>
                                <?php endif; ?>
                                <span><i class="bi bi-clock"></i> <?= date('M d, Y h:i A', strtotime($row['created_at'])); ?></span>
                            </div>

                            <div class="message-actions">
                                <?php if ($row['is_read'] == 0): ?>
                                    <a href="contact_messages.php?read=<?= $row['id']; ?>" class="read-btn">
                                        <i class="bi bi-check2"></i> Mark Read
                                    </a>
                                <?php endif; ?>
                                
                                <a href="mailto:<?= htmlspecialchars($row['email']); ?>" class="reply-btn">
                                    <i class="bi bi-reply"></i> Reply
                                </a>
                                
                                <a href="contact_messages.php?delete=<?= $row['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this message?');">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        </div>

                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-messages">
                <i class="bi bi-envelope-open"></i>
                <h2>No Messages</h2>
                <p>Customer messages will appear here when someone contacts GlowCare.</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include "includes/footer.php"; ?>