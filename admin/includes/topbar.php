<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conn)) {
    require_once "../php/db.php";
}

$admin_id = (int) ($_SESSION['admin_id'] ?? 0);


/* =========================================================
   ADMIN NOTIFICATIONS
========================================================= */

$notification_count = 0;

$count_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM notifications
     WHERE recipient_type = 'admin'
       AND is_read = 0"
);

if ($count_stmt) {

    mysqli_stmt_execute($count_stmt);

    $count_res = mysqli_stmt_get_result($count_stmt);
    $count_row = $count_res ? mysqli_fetch_assoc($count_res) : null;

    $notification_count = (int) ($count_row['total'] ?? 0);

    mysqli_stmt_close($count_stmt);
}

$admin_name = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

$page_title = htmlspecialchars(
    $pageTitle ?? 'Dashboard',
    ENT_QUOTES,
    'UTF-8'
);

$admin_initial = strtoupper(
    mb_substr(
        $_SESSION['admin_name'] ?? 'A',
        0,
        1
    )
);

?>


<header class="admin-topbar">


    <!-- =====================================================
         LEFT — MENU TOGGLE + TITLE
    ====================================================== -->

    <div class="admin-topbar-left">

        <button
            type="button"
            class="admin-menu-toggle"
            id="adminMenuToggle"
            aria-label="Toggle sidebar"
        >
            <i class="bi bi-list"></i>
        </button>


        <div class="admin-topbar-title">

            <h1><?= $page_title ?></h1>

            <span>Manage your GlowCare Store</span>

        </div>

    </div>


    <!-- =====================================================
         RIGHT — USER + NOTIFICATIONS
    ====================================================== -->

    <div class="admin-topbar-right">


        <!-- =========================================
             USER DROPDOWN
        ========================================== -->

        <div class="admin-user-menu">

            <button
                type="button"
                class="admin-user-btn"
                id="adminUserBtn"
                aria-label="Account menu"
                aria-expanded="false"
            >

                <div class="admin-user-avatar">
                    <?= htmlspecialchars($admin_initial); ?>
                </div>

                <div class="admin-user-info">

                    <small>Welcome Back 👋</small>

                    <strong><?= $admin_name ?></strong>

                </div>

                <i class="bi bi-chevron-down admin-user-chevron"></i>

            </button>


            <div class="admin-user-dropdown" id="adminUserDropdown">

                <a href="profile.php">
                    <i class="bi bi-person-circle"></i>
                    My Profile
                </a>

                <a href="settings.php">
                    <i class="bi bi-gear"></i>
                    Settings
                </a>

                <a href="notifications.php">
                    <i class="bi bi-bell"></i>
                    Notifications
                </a>

                <div class="admin-user-dropdown-divider"></div>

                <a
                    href="Adminlogout.php"
                    class="admin-user-dropdown-logout"
                >
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>

            </div>

        </div>


    </div>


</header>


<script>

document.addEventListener("DOMContentLoaded", function () {

    /* =====================================================
       USER DROPDOWN
    ====================================================== */

    const userBtn =
        document.getElementById("adminUserBtn");

    const userDropdown =
        document.getElementById("adminUserDropdown");

    const sidebarToggle =
        document.getElementById("adminMenuToggle");

    const sidebar =
        document.getElementById("adminSidebar");

    const sidebarOverlay =
        document.getElementById("sidebarOverlay");


    if (userBtn && userDropdown) {

        userBtn.addEventListener("click", function (e) {

            e.stopPropagation();

            userDropdown.classList.toggle("show");

            userBtn.setAttribute(
                "aria-expanded",
                userDropdown.classList.contains("show")
                    ? "true"
                    : "false"
            );

        });


        document.addEventListener("click", function () {

            userDropdown.classList.remove("show");

            userBtn.setAttribute("aria-expanded", "false");

        });


        userDropdown.addEventListener("click", function (e) {

            e.stopPropagation();

        });

    }


    /* =====================================================
       SIDEBAR TOGGLE (mobile)
    ====================================================== */

    if (sidebarToggle && sidebar) {

        sidebarToggle.addEventListener("click", function () {

            sidebar.classList.toggle("show");

            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle("show");
            }

        });

    }


    if (sidebarOverlay) {

        sidebarOverlay.addEventListener("click", function () {

            sidebar.classList.remove("show");
            sidebarOverlay.classList.remove("show");

        });

    }

});

</script>