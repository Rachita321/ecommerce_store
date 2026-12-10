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

    if (
        isset($_SESSION['staff_role']) &&
        $_SESSION['staff_role'] === 'delivery_partner'
    ) {
        header("Location: delivery/dashboard.php");
        exit();
    }

    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require "../php/db.php";


/* =========================================================
   STAFF INFORMATION
========================================================= */

$staff_name = $_SESSION['staff_name'] ?? 'Staff';


/* =========================================================
   CSRF TOKEN
========================================================= */

if (!isset($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['staff_csrf'];


/* =========================================================
   MESSAGES
========================================================= */

$message = "";
$error = "";


/* =========================================================
   POST ACTIONS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        empty($posted_token) ||
        !hash_equals($csrf_token, $posted_token)
    ) {

        $error = "Invalid request. Please try again.";

    } else {

        $action = $_POST['action'] ?? '';

        /* =================================================
           MARK AS READ
        ================================================= */

        if ($action === 'mark_read') {

            $message_id = filter_input(
                INPUT_POST,
                'message_id',
                FILTER_VALIDATE_INT
            );

            if (!$message_id) {

                $error = "Invalid message.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE messages
                     SET status = 'Read'
                     WHERE id = ?
                     LIMIT 1"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "i",
                        $message_id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Message marked as read.";
                    } else {
                        $error = "Unable to update message.";
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $error = "Unable to process request.";
                }
            }
        }


        /* =================================================
           DELETE MESSAGE
        ================================================= */

        elseif ($action === 'delete_message') {

            $message_id = filter_input(
                INPUT_POST,
                'message_id',
                FILTER_VALIDATE_INT
            );

            if (!$message_id) {

                $error = "Invalid message.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM messages
                     WHERE id = ?
                     LIMIT 1"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "i",
                        $message_id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Message deleted successfully.";
                    } else {
                        $error = "Unable to delete message.";
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $error = "Unable to process request.";
                }
            }
        }


        /* =================================================
           REPLY TO MESSAGE
        ================================================= */

        elseif ($action === 'reply_message') {

            $message_id = filter_input(
                INPUT_POST,
                'message_id',
                FILTER_VALIDATE_INT
            );

            $reply = trim($_POST['reply'] ?? '');

            if (!$message_id) {

                $error = "Invalid message.";

            } elseif ($reply === '') {

                $error = "Please enter a reply.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE messages
                     SET
                         reply = ?,
                         status = 'Replied',
                         replied_at = NOW()
                     WHERE id = ?
                     LIMIT 1"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "si",
                        $reply,
                        $message_id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Reply saved successfully.";
                    } else {
                        $error = "Unable to save reply.";
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $error = "Unable to process reply.";
                }
            }
        }
    }
}


/* =========================================================
   SEARCH + FILTER
========================================================= */

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');


$allowed_filters = [
    'Unread',
    'Read',
    'Replied'
];


/* =========================================================
   MESSAGE QUERY
========================================================= */

$sql = "
    SELECT
        id,
        user_id,
        name,
        email,
        phone,
        subject,
        message,
        status,
        reply,
        replied_at,
        created_at
    FROM messages
    WHERE 1
";

$params = [];
$types = "";


/* =========================================================
   SEARCH
========================================================= */

if ($search !== '') {

    $sql .= "
        AND (
            name LIKE ?
            OR email LIKE ?
            OR subject LIKE ?
            OR message LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "ssss";
}


/* =========================================================
   STATUS FILTER
========================================================= */

if (
    $status_filter !== '' &&
    in_array(
        $status_filter,
        $allowed_filters,
        true
    )
) {

    $sql .= " AND status = ? ";

    $params[] = $status_filter;

    $types .= "s";
}


$sql .= "
    ORDER BY created_at DESC
";


/* =========================================================
   PREPARE QUERY
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    $sql
);

$messages_result = false;

if ($stmt) {

    if (!empty($params)) {

        mysqli_stmt_bind_param(
            $stmt,
            $types,
            ...$params
        );
    }

    mysqli_stmt_execute($stmt);

    $messages_result =
        mysqli_stmt_get_result($stmt);
}


/* =========================================================
   MESSAGE COUNTS
========================================================= */

$count_query = mysqli_query(
    $conn,
    "SELECT

        COUNT(*) AS total_messages,

        SUM(status = 'Unread')
        AS unread_messages,

        SUM(status = 'Read')
        AS read_messages,

        SUM(status = 'Replied')
        AS replied_messages

     FROM messages"
);


$counts = $count_query
    ? mysqli_fetch_assoc($count_query)
    : [];


$total_messages =
    (int)($counts['total_messages'] ?? 0);

$unread_messages =
    (int)($counts['unread_messages'] ?? 0);

$read_messages =
    (int)($counts['read_messages'] ?? 0);

$replied_messages =
    (int)($counts['replied_messages'] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Messages | GlowCare Staff</title>


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- Staff CSS -->

    <link
        rel="stylesheet"
        href="css/staff.css"
    >

</head>


<body>


<!-- =====================================================
     HEADER
===================================================== -->

<header class="topbar">

    <div class="brand">

        <i class="bi bi-leaf-fill"></i>

        <span>GlowCare</span>

        <span class="staff-label">
            Staff Portal
        </span>

    </div>


    <div class="user-area">

        <div class="user-icon">

            <i class="bi bi-person"></i>

        </div>


        <div class="user-info">

            <span>
                Welcome back
            </span>

            <strong>
                <?= htmlspecialchars($staff_name); ?>
            </strong>

        </div>


        <a
            href="logout.php"
            class="logout"
        >

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>

    </div>

</header>


<!-- =====================================================
     NAVIGATION
===================================================== -->

<nav class="navbar">

    <a
        href="dashboard.php"
        class="nav-link"
    >
        <i class="bi bi-speedometer2"></i>
        Dashboard
    </a>


    <a
        href="orders.php"
        class="nav-link"
    >
        <i class="bi bi-box"></i>
        Orders
    </a>


    <a
        href="stock.php"
        class="nav-link"
    >
        <i class="bi bi-boxes"></i>
        Stock
    </a>


    <a
        href="cancellations.php"
        class="nav-link"
    >
        <i class="bi bi-x-circle"></i>
        Cancellations
    </a>


    <a
        href="messages.php"
        class="nav-link active"
    >
        <i class="bi bi-chat-dots"></i>
        Messages
    </a>

</nav>


<!-- =====================================================
     MAIN
===================================================== -->

<main class="container">


    <div class="page-label">
        CUSTOMER SUPPORT
    </div>


    <h1>
        Messages
    </h1>


    <p class="subtitle">
        View customer messages, manage support requests
        and respond to customers.
    </p>


    <!-- =================================================
         ALERTS
    ================================================= -->

    <?php if ($message !== ""): ?>

        <div class="message success">

            <i class="bi bi-check-circle-fill"></i>

            <?= htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="message error">

            <i class="bi bi-exclamation-circle-fill"></i>

            <?= htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         SUMMARY CARDS
    ================================================= -->

    <div class="summary">


        <a
            href="messages.php"
            class="summary-card"
        >

            <div class="summary-icon">

                <i class="bi bi-chat-left-text"></i>

            </div>

            <div>

                <span class="summary-number">
                    <?= $total_messages; ?>
                </span>

                <span class="summary-label">
                    Total Messages
                </span>

            </div>

        </a>


        <a
            href="messages.php?status=Unread"
            class="summary-card"
        >

            <div class="summary-icon">

                <i class="bi bi-envelope"></i>

            </div>

            <div>

                <span class="summary-number">
                    <?= $unread_messages; ?>
                </span>

                <span class="summary-label">
                    Unread
                </span>

            </div>

        </a>


        <a
            href="messages.php?status=Read"
            class="summary-card"
        >

            <div class="summary-icon">

                <i class="bi bi-envelope-open"></i>

            </div>

            <div>

                <span class="summary-number">
                    <?= $read_messages; ?>
                </span>

                <span class="summary-label">
                    Read
                </span>

            </div>

        </a>


        <a
            href="messages.php?status=Replied"
            class="summary-card"
        >

            <div class="summary-icon">

                <i class="bi bi-reply-fill"></i>

            </div>

            <div>

                <span class="summary-number">
                    <?= $replied_messages; ?>
                </span>

                <span class="summary-label">
                    Replied
                </span>

            </div>

        </a>

    </div>


    <!-- =================================================
         FILTER
    ================================================= -->

    <div class="filter-box">

        <form
            method="GET"
            class="filter-form"
        >

            <div class="form-group">

                <label for="search">
                    Search Messages
                </label>

                <div class="search-input">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Search by customer, email, subject or message..."
                        value="<?= htmlspecialchars($search); ?>"
                    >

                </div>

            </div>


            <div class="form-group">

                <label for="status">
                    Message Status
                </label>

                <select
                    name="status"
                    id="status"
                >

                    <option value="">
                        All Messages
                    </option>

                    <?php foreach ($allowed_filters as $filter): ?>

                        <option
                            value="<?= htmlspecialchars($filter); ?>"
                            <?= $status_filter === $filter
                                ? 'selected'
                                : ''; ?>
                        >

                            <?= htmlspecialchars($filter); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <button
                type="submit"
                class="filter-btn"
            >

                <i class="bi bi-funnel"></i>

                Filter

            </button>


            <?php if (
                $search !== '' ||
                $status_filter !== ''
            ): ?>

                <a
                    href="messages.php"
                    class="clear-btn"
                >

                    <i class="bi bi-x-lg"></i>

                    Clear

                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- =================================================
         MESSAGE TABLE
    ================================================= -->

    <section class="table-section">


        <div class="table-header">

            <div>

                <h2>

                    <i class="bi bi-chat-left-text"></i>

                    Customer Messages

                </h2>

                <p>
                    Manage customer support messages and replies.
                </p>

            </div>


            <div class="result-count">

                <?php

                if ($messages_result) {

                    echo mysqli_num_rows(
                        $messages_result
                    );

                } else {

                    echo 0;

                }

                ?>

                results

            </div>

        </div>


        <div class="table-scroll">


            <?php if (
                $messages_result &&
                mysqli_num_rows($messages_result) > 0
            ): ?>

                <table>

                    <thead>

                        <tr>

                            <th>Customer</th>

                            <th>Subject</th>

                            <th>Message</th>

                            <th>Status</th>

                            <th>Date</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while (
                        $msg =
                        mysqli_fetch_assoc($messages_result)
                    ): ?>


                        <?php

                        $status_class = 'status-placed';

                        if ($msg['status'] === 'Unread') {

                            $status_class =
                                'status-processing';

                        } elseif ($msg['status'] === 'Read') {

                            $status_class =
                                'status-shipped';

                        } elseif ($msg['status'] === 'Replied') {

                            $status_class =
                                'status-delivered';

                        }

                        ?>


                        <tr
                            class="<?= $msg['status'] === 'Unread'
                                ? 'unread-row'
                                : ''; ?>"
                        >


                            <!-- CUSTOMER -->

                            <td>

                                <div class="customer-name">

                                    <?= htmlspecialchars(
                                        $msg['name']
                                    ); ?>

                                </div>

                                <div class="customer-phone">

                                    <i class="bi bi-envelope"></i>

                                    <?= htmlspecialchars(
                                        $msg['email']
                                    ); ?>

                                </div>

                                <?php if (
                                    !empty($msg['phone'])
                                ): ?>

                                    <div class="customer-phone">

                                        <i class="bi bi-telephone"></i>

                                        <?= htmlspecialchars(
                                            $msg['phone']
                                        ); ?>

                                    </div>

                                <?php endif; ?>

                            </td>


                            <!-- SUBJECT -->

                            <td>

                                <strong>

                                    <?= htmlspecialchars(
                                        $msg['subject']
                                    ); ?>

                                </strong>

                            </td>


                            <!-- MESSAGE -->

                            <td>

                                <div class="message-preview">

                                    <?= htmlspecialchars(
                                        mb_strimwidth(
                                            $msg['message'],
                                            0,
                                            100,
                                            '...'
                                        )
                                    ); ?>

                                </div>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span
                                    class="status <?= $status_class; ?>"
                                >

                                    <i class="bi bi-circle-fill"></i>

                                    <?= htmlspecialchars(
                                        $msg['status']
                                    ); ?>

                                </span>

                            </td>


                            <!-- DATE -->

                            <td>

                                <div class="order-date">

                                    <?= date(
                                        'M d, Y',
                                        strtotime(
                                            $msg['created_at']
                                        )
                                    ); ?>

                                    <small>

                                        <?= date(
                                            'h:i A',
                                            strtotime(
                                                $msg['created_at']
                                            )
                                        ); ?>

                                    </small>

                                </div>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="message-actions">


                                    <!-- VIEW -->

                                    <a
                                        href="message_view.php?id=<?= (int)$msg['id']; ?>"
                                        class="action-btn view-btn"
                                        title="View message"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </a>


                                    <!-- MARK READ -->

                                    <?php if (
                                        $msg['status'] === 'Unread'
                                    ): ?>

                                        <form
                                            method="POST"
                                            class="inline-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $csrf_token
                                                ); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="mark_read"
                                            >

                                            <input
                                                type="hidden"
                                                name="message_id"
                                                value="<?= (int)$msg['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="action-btn read-btn"
                                                title="Mark as read"
                                            >

                                                <i class="bi bi-envelope-open"></i>

                                            </button>

                                        </form>

                                    <?php endif; ?>


                                    <!-- DELETE -->

                                    <form
                                        method="POST"
                                        class="inline-form"
                                        onsubmit="return confirm('Are you sure you want to delete this message?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $csrf_token
                                            ); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_message"
                                        >

                                        <input
                                            type="hidden"
                                            name="message_id"
                                            value="<?= (int)$msg['id']; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="action-btn delete-btn"
                                            title="Delete message"
                                        >

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>


                                </div>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <div class="empty">

                    <i class="bi bi-chat-square-text"></i>

                    <strong>
                        No messages found
                    </strong>

                    <p>
                        There are no customer messages matching your search or filter.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </section>


</main>


</body>

</html>