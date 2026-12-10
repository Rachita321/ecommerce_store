<?php
session_start();

/* =========================================================
   DELIVERY PARTNER AUTHENTICATION
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit();
}

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'delivery_partner'
) {
    header("Location: ../dashboard.php");
    exit();
}

include "../../php/db.php";

$staff_id = (int) $_SESSION['staff_id'];

/* =========================================================
   GET DELIVERY PARTNER INFORMATION
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        name,
        email,
        phone,
        role,
        status,
        profile_image,
        created_at
     FROM staff
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $staff_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

/* =========================================================
   CHECK STAFF ACCOUNT
========================================================= */

if (!$staff) {
    session_unset();
    session_destroy();

    header("Location: ../login.php");
    exit();
}

/* =========================================================
   SECURITY CHECK
========================================================= */

if ($staff['role'] !== 'delivery_partner') {
    header("Location: ../dashboard.php");
    exit();
}

/* =========================================================
   DISPLAY VALUES
========================================================= */

$staff_name = htmlspecialchars($staff['name'] ?? 'Delivery Partner');
$staff_email = htmlspecialchars($staff['email'] ?? 'Not provided');
$staff_phone = htmlspecialchars($staff['phone'] ?? 'Not provided');
$staff_role = htmlspecialchars($staff['role'] ?? 'delivery_partner');
$staff_status = htmlspecialchars($staff['status'] ?? 'Active');

$created_at = !empty($staff['created_at'])
    ? date("F d, Y", strtotime($staff['created_at']))
    : 'Not available';

/* =========================================================
   PROFILE IMAGE
========================================================= */

$profile_image = trim($staff['profile_image'] ?? '');

if ($profile_image !== '') {

    /*
     * Images uploaded by the staff system are stored in
     * the main images folder.
     */
    $profile_image_url = "../../images/" . rawurlencode($profile_image);

} else {

    /*
     * Default avatar.
     */
    $profile_image_url = "https://ui-avatars.com/api/?name="
        . urlencode($staff['name'])
        . "&background=2e7d32&color=ffffff&size=300";
}

/* =========================================================
   MESSAGE HANDLING
========================================================= */

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Profile | GlowCare Delivery</title>

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Poppins -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Delivery Profile CSS -->
    <link
        rel="stylesheet"
        href="../css/delivery_profile.css"
    >

</head>

<body>

<div class="profile-page">

    <!-- =====================================================
         TOP BAR
    ====================================================== -->

    <header class="profile-topbar">

        <div class="topbar-left">

            <a
                href="dashboard.php"
                class="back-btn"
            >
                <i class="bi bi-arrow-left"></i>
                <span>Dashboard</span>
            </a>

        </div>

        <div class="topbar-title">

            <i class="bi bi-person-circle"></i>

            <span>My Profile</span>

        </div>

        <div class="topbar-right">

            <span class="partner-label">
                <i class="bi bi-truck"></i>
                Delivery Partner
            </span>

        </div>

    </header>


    <!-- =====================================================
         MAIN CONTENT
    ====================================================== -->

    <main class="profile-container">

        <!-- PAGE HEADING -->

        <div class="page-heading">

            <div>

                <span class="heading-small">
                    ACCOUNT
                </span>

                <h1>My Profile</h1>

                <p>
                    View and manage your delivery partner information.
                </p>

            </div>

        </div>


        <!-- =================================================
             MESSAGES
        ================================================== -->

        <?php if ($success !== ''): ?>

            <div class="alert-message alert-success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($success); ?>
                </span>

            </div>

        <?php endif; ?>


        <?php if ($error !== ''): ?>

            <div class="alert-message alert-error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             PROFILE LAYOUT
        ================================================== -->

        <div class="profile-grid">


            <!-- =================================================
                 PROFILE CARD
            ================================================== -->

            <section class="profile-card profile-main-card">

                <div class="profile-cover"></div>

                <div class="profile-main-content">

                    <!-- PROFILE IMAGE -->

                    <div class="profile-image-wrapper">

                        <img
                            src="<?= htmlspecialchars($profile_image_url); ?>"
                            alt="Profile Image"
                            class="profile-image"
                            onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($staff['name']); ?>&background=2e7d32&color=ffffff&size=300';"
                        >

                        <div class="online-dot"></div>

                    </div>


                    <!-- NAME -->

                    <h2>
                        <?= $staff_name; ?>
                    </h2>

                    <p class="profile-role">
                        <i class="bi bi-truck"></i>
                        Delivery Partner
                    </p>


                    <!-- STATUS -->

                    <div class="profile-status">

                        <span class="status-dot"></span>

                        <?= $staff_status; ?>

                    </div>


                    <!-- QUICK INFO -->

                    <div class="quick-info">

                        <div class="quick-info-item">

                            <div class="quick-icon">
                                <i class="bi bi-envelope"></i>
                            </div>

                            <div>

                                <span>Email</span>

                                <strong>
                                    <?= $staff_email; ?>
                                </strong>

                            </div>

                        </div>


                        <div class="quick-info-item">

                            <div class="quick-icon">
                                <i class="bi bi-telephone"></i>
                            </div>

                            <div>

                                <span>Phone</span>

                                <strong>
                                    <?= $staff_phone; ?>
                                </strong>

                            </div>

                        </div>


                        <div class="quick-info-item">

                            <div class="quick-icon">
                                <i class="bi bi-calendar3"></i>
                            </div>

                            <div>

                                <span>Member Since</span>

                                <strong>
                                    <?= htmlspecialchars($created_at); ?>
                                </strong>

                            </div>

                        </div>

                    </div>

                </div>

            </section>


            <!-- =================================================
                 ACCOUNT INFORMATION
            ================================================== -->

            <section class="profile-card">

                <div class="card-header">

                    <div class="card-title">

                        <div class="card-title-icon">
                            <i class="bi bi-person-vcard"></i>
                        </div>

                        <div>

                            <h2>Account Information</h2>

                            <p>
                                Your delivery partner account details
                            </p>

                        </div>

                    </div>

                </div>


                <div class="information-list">


                    <!-- NAME -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-person"></i>
                        </div>

                        <div class="information-content">

                            <span>Full Name</span>

                            <strong>
                                <?= $staff_name; ?>
                            </strong>

                        </div>

                    </div>


                    <!-- EMAIL -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-envelope"></i>
                        </div>

                        <div class="information-content">

                            <span>Email Address</span>

                            <strong>
                                <?= $staff_email; ?>
                            </strong>

                        </div>

                    </div>


                    <!-- PHONE -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-phone"></i>
                        </div>

                        <div class="information-content">

                            <span>Phone Number</span>

                            <strong>
                                <?= $staff_phone; ?>
                            </strong>

                        </div>

                    </div>


                    <!-- ROLE -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-person-badge"></i>
                        </div>

                        <div class="information-content">

                            <span>Account Role</span>

                            <strong>
                                Delivery Partner
                            </strong>

                        </div>

                    </div>


                    <!-- STATUS -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>

                        <div class="information-content">

                            <span>Account Status</span>

                            <strong class="active-text">
                                <?= $staff_status; ?>
                            </strong>

                        </div>

                    </div>


                    <!-- CREATED -->

                    <div class="information-row">

                        <div class="information-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>

                        <div class="information-content">

                            <span>Account Created</span>

                            <strong>
                                <?= htmlspecialchars($created_at); ?>
                            </strong>

                        </div>

                    </div>

                </div>

            </section>


            <!-- =================================================
                 PROFILE ACTIONS
            ================================================== -->

            <section class="profile-card actions-card">

                <div class="card-header">

                    <div class="card-title">

                        <div class="card-title-icon">
                            <i class="bi bi-gear"></i>
                        </div>

                        <div>

                            <h2>Profile Settings</h2>

                            <p>
                                Manage your account and security
                            </p>

                        </div>

                    </div>

                </div>


                <div class="action-list">


                    <!-- EDIT PROFILE -->

                    <a
                        href="edit_profile.php"
                        class="profile-action"
                    >

                        <div class="action-icon green">
                            <i class="bi bi-pencil-square"></i>
                        </div>

                        <div class="action-text">

                            <strong>
                                Edit Profile
                            </strong>

                            <span>
                                Update your name, phone and profile image
                            </span>

                        </div>

                        <i class="bi bi-chevron-right action-arrow"></i>

                    </a>


                    <!-- CHANGE PASSWORD -->

                    <a
                        href="change_password.php"
                        class="profile-action"
                    >

                        <div class="action-icon blue">
                            <i class="bi bi-lock"></i>
                        </div>

                        <div class="action-text">

                            <strong>
                                Change Password
                            </strong>

                            <span>
                                Update your account password
                            </span>

                        </div>

                        <i class="bi bi-chevron-right action-arrow"></i>

                    </a>


                    <!-- DASHBOARD -->

                    <a
                        href="dashboard.php"
                        class="profile-action"
                    >

                        <div class="action-icon orange">
                            <i class="bi bi-speedometer2"></i>
                        </div>

                        <div class="action-text">

                            <strong>
                                Delivery Dashboard
                            </strong>

                            <span>
                                View your assigned delivery orders
                            </span>

                        </div>

                        <i class="bi bi-chevron-right action-arrow"></i>

                    </a>

                </div>

            </section>


            <!-- =================================================
                 SECURITY INFORMATION
            ================================================== -->

            <section class="profile-card security-card">

                <div class="security-content">

                    <div class="security-icon">

                        <i class="bi bi-shield-lock"></i>

                    </div>

                    <div>

                        <h3>Account Security</h3>

                        <p>
                            Keep your password private and never share
                            your login information with others.
                        </p>

                    </div>

                </div>

            </section>


        </div>

    </main>

</div>


</body>
</html>