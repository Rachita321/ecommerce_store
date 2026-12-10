
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$page = "notifications";
$pageTitle = "Notifications";

$admin_id = (int) $_SESSION['admin_id'];


/* =========================================================
   MARK ALL AS READ
========================================================= */

if (
    isset($_GET['mark_all']) &&
    $_GET['mark_all'] === '1'
) {

    mysqli_query(
        $conn,
        "
        UPDATE notifications
        SET is_read = 1
        WHERE recipient_type = 'admin'
        "
    );

    header("Location: notifications.php");
    exit();
}


/* =========================================================
   DELETE ALL READ NOTIFICATIONS
========================================================= */

if (
    isset($_GET['delete_read']) &&
    $_GET['delete_read'] === '1'
) {

    mysqli_query(
        $conn,
        "
        DELETE FROM notifications
        WHERE recipient_type = 'admin'
        AND is_read = 1
        "
    );

    header("Location: notifications.php");
    exit();
}


/* =========================================================
   GET NOTIFICATIONS
========================================================= */

$notifications = [];

$result = mysqli_query(
    $conn,
    "
    SELECT
        id,
        order_id,
        title,
        message,
        link,
        is_read,
        created_at
    FROM notifications
    WHERE recipient_type = 'admin'
    ORDER BY id DESC
    "
);

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {

        $notifications[] = $row;

    }

}


/* =========================================================
   UNREAD COUNT
========================================================= */

$unread_count = 0;

$count_result = mysqli_query(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE recipient_type = 'admin'
    AND is_read = 0
    "
);

if ($count_result) {

    $count_data = mysqli_fetch_assoc($count_result);

    $unread_count =
        (int)($count_data['total'] ?? 0);

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Notifications | GlowCare Admin
</title>


<link
    rel="stylesheet"
    href="css/admin.css"
>

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<style>

/* =====================================================
   PAGE
===================================================== */

.notifications-page {

    padding: 30px;

}


/* =====================================================
   TOP
===================================================== */

.notifications-top {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 15px;

    margin-bottom: 25px;

}


.notifications-title h1 {

    margin: 0;

    color: #1f5c48;

}


.notifications-title p {

    margin: 5px 0 0;

    color: #777;

}


/* =====================================================
   BUTTONS
===================================================== */

.notification-actions {

    display: flex;

    gap: 10px;

    flex-wrap: wrap;

}


.notification-actions a {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 10px 15px;

    border-radius: 8px;

    text-decoration: none;

    font-size: 14px;

    font-weight: 600;

}


.mark-read {

    background: #e8f3ee;

    color: #1f5c48;

}


.delete-read {

    background: #fdecec;

    color: #c62828;

}


.notification-actions a:hover {

    opacity: .85;

}


/* =====================================================
   COUNT
===================================================== */

.notification-count {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    margin-bottom: 20px;

    padding: 8px 14px;

    background: #e8f3ee;

    color: #1f5c48;

    border-radius: 20px;

    font-size: 13px;

    font-weight: 600;

}


/* =====================================================
   NOTIFICATION CARD
===================================================== */

.notification-card {

    background: white;

    border-radius: 14px;

    padding: 20px;

    margin-bottom: 15px;

    border: 1px solid #eeeeee;

    box-shadow: 0 5px 18px rgba(0,0,0,.06);

    display: flex;

    align-items: flex-start;

    gap: 16px;

    transition: .25s;

}


.notification-card:hover {

    transform: translateY(-2px);

    box-shadow: 0 8px 24px rgba(0,0,0,.09);

}


.notification-card.unread {

    background: #f0faf4;

    border-left: 4px solid #1f5c48;

}


/* =====================================================
   ICON
===================================================== */

.notification-icon {

    width: 48px;

    height: 48px;

    min-width: 48px;

    border-radius: 50%;

    background: #e8f3ee;

    color: #1f5c48;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 21px;

}


/* =====================================================
   CONTENT
===================================================== */

.notification-content {

    flex: 1;

}


.notification-content h3 {

    margin: 0 0 7px;

    font-size: 16px;

    color: #1f5c48;

}


.notification-content p {

    margin: 0 0 8px;

    color: #555;

    line-height: 1.5;

}


.notification-time {

    font-size: 12px;

    color: #999;

}


/* =====================================================
   OPEN ORDER
===================================================== */

.open-order {

    display: inline-flex;

    align-items: center;

    gap: 6px;

    margin-top: 12px;

    padding: 8px 12px;

    background: #1f5c48;

    color: white;

    border-radius: 7px;

    text-decoration: none;

    font-size: 12px;

    font-weight: 600;

}


.open-order:hover {

    background: #164735;

    color: white;

}


/* =====================================================
   READ LABEL
===================================================== */

.read-label {

    font-size: 11px;

    color: #888;

    margin-top: 8px;

}


/* =====================================================
   EMPTY
===================================================== */

.empty-notifications {

    background: white;

    border-radius: 15px;

    padding: 70px 20px;

    text-align: center;

    border: 1px solid #eeeeee;

}


.empty-notifications i {

    font-size: 55px;

    color: #b8cfc5;

}


.empty-notifications h3 {

    margin-top: 15px;

    color: #555;

}


.empty-notifications p {

    color: #999;

}


/* =====================================================
   MOBILE
===================================================== */

@media(max-width: 700px) {

    .notifications-page {

        padding: 18px;

    }

    .notifications-top {

        align-items: flex-start;

        flex-direction: column;

    }

    .notification-card {

        padding: 15px;

    }

}

</style>

</head>


<body>


<div class="admin-container">


<?php include "includes/sidebar.php"; ?>


<div class="main">


<?php include "includes/header.php"; ?>


<div class="content">


<div class="notifications-page">


<!-- =================================================
     HEADER
================================================== -->

<div class="notifications-top">


    <div class="notifications-title">

        <h1>

            <i class="bi bi-bell-fill"></i>

            Notifications

        </h1>

        <p>
            Stay updated with new orders and store activity.
        </p>

    </div>


    <div class="notification-actions">


        <?php if ($unread_count > 0): ?>

            <a
                href="notifications.php?mark_all=1"
                class="mark-read"
            >

                <i class="bi bi-check2-all"></i>

                Mark All as Read

            </a>

        <?php endif; ?>


        <a
            href="notifications.php?delete_read=1"
            class="delete-read"
            onclick="return confirm(
                'Delete all read notifications?'
            );"
        >

            <i class="bi bi-trash"></i>

            Delete Read

        </a>


    </div>

</div>


<!-- =================================================
     UNREAD COUNT
================================================== -->

<div class="notification-count">

    <i class="bi bi-envelope-fill"></i>

    <?= $unread_count ?>

    unread notification<?= $unread_count == 1 ? '' : 's' ?>

</div>


<!-- =================================================
     NOTIFICATIONS
================================================== -->

<?php if (!empty($notifications)): ?>


    <?php foreach ($notifications as $notification): ?>


        <div
            class="notification-card
            <?= ((int)$notification['is_read'] === 0)
                ? 'unread'
                : ''
            ?>"
        >


            <!-- ICON -->

            <div class="notification-icon">

                <i class="bi bi-cart-check-fill"></i>

            </div>


            <!-- CONTENT -->

            <div class="notification-content">


                <h3>

                    <?= htmlspecialchars(
                        $notification['title'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h3>


                <p>

                    <?= htmlspecialchars(
                        $notification['message'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>


                <?php if (!empty($notification['created_at'])): ?>

                    <div class="notification-time">

                        <i class="bi bi-clock"></i>

                        <?= htmlspecialchars(
                            $notification['created_at'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                <?php endif; ?>


                <?php if (!empty($notification['order_id'])): ?>

                    <a
                        href="notification_read.php?id=<?= (int)$notification['id'] ?>"
                        class="open-order"
                    >

                        <i class="bi bi-eye"></i>

                        View Order

                    </a>

                <?php endif; ?>


                <?php if ((int)$notification['is_read'] === 1): ?>

                    <div class="read-label">

                        <i class="bi bi-check2"></i>

                        Read

                    </div>

                <?php endif; ?>


            </div>


        </div>


    <?php endforeach; ?>


<?php else: ?>


    <div class="empty-notifications">

        <i class="bi bi-bell-slash"></i>

        <h3>
            No Notifications
        </h3>

        <p>
            New order notifications will appear here.
        </p>

    </div>


<?php endif; ?>


</div>


</div>


</div>


</div>


</body>

</html>
