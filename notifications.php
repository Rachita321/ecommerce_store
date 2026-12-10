<?php

session_start();

/* =========================================================
   USER AUTHENTICATION
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require 'php/db.php';

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   MARK ALL CUSTOMER NOTIFICATIONS AS READ
========================================================= */

if (
    isset($_GET['mark_all']) &&
    $_GET['mark_all'] === '1'
) {

    $stmt = mysqli_prepare(
        $conn,
        "
        UPDATE notifications
        SET is_read = 1
        WHERE recipient_type = 'customer'
        AND recipient_id = ?
        "
    );

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $user_id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: notifications.php");
    exit();
}


/* =========================================================
   DELETE ALL READ CUSTOMER NOTIFICATIONS
========================================================= */

if (
    isset($_GET['delete_read']) &&
    $_GET['delete_read'] === '1'
) {

    $stmt = mysqli_prepare(
        $conn,
        "
        DELETE FROM notifications
        WHERE recipient_type = 'customer'
        AND recipient_id = ?
        AND is_read = 1
        "
    );

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $user_id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: notifications.php");
    exit();
}


/* =========================================================
   GET CUSTOMER NOTIFICATIONS
========================================================= */

$notifications = [];

$stmt = mysqli_prepare(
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
    WHERE recipient_type = 'customer'
    AND recipient_id = ?
    ORDER BY created_at DESC, id DESC
    "
);

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {
            $notifications[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
}


/* =========================================================
   UNREAD COUNT
========================================================= */

$unread_count = 0;

$stmt = mysqli_prepare(
    $conn,
    "
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE recipient_type = 'customer'
    AND recipient_id = ?
    AND is_read = 0
    "
);

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        $data = mysqli_fetch_assoc($result);

        $unread_count = (int) ($data['total'] ?? 0);
    }

    mysqli_stmt_close($stmt);
}


/* =========================================================
   HELPER: ESCAPE OUTPUT
========================================================= */

function notificationEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   HELPER: NOTIFICATION ICON
========================================================= */

function notificationIcon(string $title): string
{
    $title = strtolower($title);

    if (
        str_contains($title, 'deliver') ||
        str_contains($title, 'shipped') ||
        str_contains($title, 'order')
    ) {
        return 'bi-box-seam-fill';
    }

    if (
        str_contains($title, 'cancel')
    ) {
        return 'bi-x-circle-fill';
    }

    if (
        str_contains($title, 'review') ||
        str_contains($title, 'rating')
    ) {
        return 'bi-star-fill';
    }

    if (
        str_contains($title, 'offer') ||
        str_contains($title, 'discount') ||
        str_contains($title, 'promotion')
    ) {
        return 'bi-tag-fill';
    }

    if (
        str_contains($title, 'stock')
    ) {
        return 'bi-bag-check-fill';
    }

    if (
        str_contains($title, 'account') ||
        str_contains($title, 'profile')
    ) {
        return 'bi-person-fill';
    }

    return 'bi-bell-fill';
}


/* =========================================================
   HELPER: TIME FORMAT
========================================================= */

function notificationTime(string $date): string
{
    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return '';
    }

    $difference = time() - $timestamp;

    /*
       Protect against future timestamps.
    */

    if ($difference < 0) {
        return 'Just now';
    }

    if ($difference < 60) {
        return 'Just now';
    }

    if ($difference < 3600) {

        $minutes = floor($difference / 60);

        return $minutes .
            ' minute' .
            ($minutes == 1 ? '' : 's') .
            ' ago';
    }

    if ($difference < 86400) {

        $hours = floor($difference / 3600);

        return $hours .
            ' hour' .
            ($hours == 1 ? '' : 's') .
            ' ago';
    }

    if ($difference < 604800) {

        $days = floor($difference / 86400);

        return $days .
            ' day' .
            ($days == 1 ? '' : 's') .
            ' ago';
    }

    return date(
        'M j, Y \a\t g:i A',
        $timestamp
    );
}


/* =========================================================
   CHECK WHETHER READ NOTIFICATIONS EXIST
========================================================= */

$has_read = false;

foreach ($notifications as $notification) {

    if (
        (int) $notification['is_read'] === 1
    ) {
        $has_read = true;
        break;
    }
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

    <title>Notifications | GlowCare</title>


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =====================================================
         GLOWCARE NAVBAR
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >


    <!-- =====================================================
         GENERAL STYLE
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <!-- =====================================================
         NOTIFICATIONS STYLE
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/notifications.css?v=2"
    >


    <!-- =====================================================
         FOOTER
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/footer.css"
    >

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<?php include 'includes/header.php'; ?>



<!-- =========================================================
     NOTIFICATIONS PAGE
========================================================= -->

<main class="notifications-page">


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <section class="notifications-header">


        <div class="notifications-heading">

            <span class="notifications-kicker">

                <i class="bi bi-bell-fill"></i>

                STAY UPDATED

            </span>


            <h1>
                Notifications
            </h1>


            <p>
                Stay updated with your orders, offers and
                important GlowCare updates.
            </p>

        </div>



        <!-- =================================================
             ACTION BUTTONS
        ================================================== -->

        <div class="notification-actions">


            <?php if ($unread_count > 0): ?>

                <a
                    href="notifications.php?mark_all=1"
                    class="mark-read-btn"
                >

                    <i class="bi bi-check2-all"></i>

                    Mark All as Read

                </a>

            <?php endif; ?>



            <?php if ($has_read): ?>

                <a
                    href="notifications.php?delete_read=1"
                    class="delete-read-btn"
                    onclick="return confirm('Delete all read notifications?');"
                >

                    <i class="bi bi-trash3"></i>

                    Clear Read

                </a>

            <?php endif; ?>


        </div>


    </section>



    <!-- =====================================================
         NOTIFICATION COUNT
    ====================================================== -->

    <div class="notification-count">

        <i class="bi bi-envelope-fill"></i>


        <?php if ($unread_count > 0): ?>

            <strong>
                <?= $unread_count; ?>
            </strong>

            unread notification<?= $unread_count == 1 ? '' : 's'; ?>


        <?php else: ?>

            You're all caught up


        <?php endif; ?>


    </div>



    <!-- =====================================================
         NOTIFICATION LIST
    ====================================================== -->

    <section class="notification-list">


        <?php if (!empty($notifications)): ?>


            <?php foreach ($notifications as $notification): ?>


                <?php

                $isUnread =
                    ((int) $notification['is_read'] === 0);

                $notification_id =
                    (int) $notification['id'];

                $order_id =
                    (int) ($notification['order_id'] ?? 0);

                $notification_link =
                    trim($notification['link'] ?? '');

                ?>


                <!-- =========================================
                     NOTIFICATION CARD
                ========================================== -->

                <article
                    class="notification-card <?= $isUnread ? 'unread' : 'read'; ?>"
                >


                    <!-- =====================================
                         ICON
                    ====================================== -->

                    <div class="notification-icon">

                        <i
                            class="bi <?= notificationIcon(
                                $notification['title']
                            ); ?>"
                        ></i>

                    </div>



                    <!-- =====================================
                         CONTENT
                    ====================================== -->

                    <div class="notification-content">


                        <div class="notification-top-row">


                            <h2>

                                <?= notificationEscape(
                                    $notification['title']
                                ); ?>

                            </h2>


                            <?php if ($isUnread): ?>

                                <span
                                    class="unread-dot"
                                    title="Unread"
                                ></span>

                            <?php endif; ?>


                        </div>



                        <p class="notification-message">

                            <?= nl2br(
                                notificationEscape(
                                    $notification['message']
                                )
                            ); ?>

                        </p>



                        <!-- =================================
                             TIME
                        ================================== -->

                        <?php if (!empty($notification['created_at'])): ?>

                            <div class="notification-time">

                                <i class="bi bi-clock"></i>

                                <?= notificationTime(
                                    $notification['created_at']
                                ); ?>

                            </div>

                        <?php endif; ?>



                        <!-- =================================
                             VIEW BUTTON
                        ================================== -->

                        <?php if ($order_id > 0): ?>


                            <a
                                href="notification_read.php?id=<?= $notification_id; ?>"
                                class="notification-view-btn"
                            >

                                <i class="bi bi-box-seam"></i>

                                View Order

                                <i class="bi bi-arrow-right"></i>

                            </a>


                        <?php elseif ($notification_link !== ''): ?>


                            <a
                                href="notification_read.php?id=<?= $notification_id; ?>"
                                class="notification-view-btn"
                            >

                                <i class="bi bi-arrow-right"></i>

                                View Details

                            </a>


                        <?php endif; ?>



                        <!-- =================================
                             READ LABEL
                        ================================== -->

                        <?php if (!$isUnread): ?>

                            <div class="read-label">

                                <i class="bi bi-check2-circle"></i>

                                Read

                            </div>

                        <?php endif; ?>


                    </div>


                </article>


            <?php endforeach; ?>


        <?php else: ?>


            <!-- =============================================
                 EMPTY STATE
            ============================================== -->

            <div class="empty-notifications">


                <div class="empty-icon">

                    <i class="bi bi-bell-slash"></i>

                </div>


                <h2>
                    No Notifications Yet
                </h2>


                <p>
                    You're all caught up. New order updates,
                    offers and important GlowCare messages
                    will appear here.
                </p>


                <a
                    href="products.php"
                    class="browse-products-btn"
                >

                    <i class="bi bi-bag"></i>

                    Browse Products

                    <i class="bi bi-arrow-right"></i>

                </a>


            </div>


        <?php endif; ?>


    </section>


</main>



<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>