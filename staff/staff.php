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
   ONLY NORMAL STAFF CAN MANAGE STAFF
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

require_once "../php/db.php";


/* =========================================================
   SEARCH + FILTER
========================================================= */

$search = trim($_GET['search'] ?? '');

$role_filter = $_GET['role'] ?? 'all';

$status_filter = $_GET['status'] ?? 'all';


/* =========================================================
   BUILD QUERY
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        role,
        status,
        profile_image,
        created_at
    FROM staff
    WHERE 1=1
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
            OR phone LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}


/* =========================================================
   ROLE FILTER
========================================================= */

if (
    $role_filter === 'staff' ||
    $role_filter === 'delivery_partner'
) {

    $sql .= " AND role = ?";

    $params[] = $role_filter;

    $types .= "s";
}


/* =========================================================
   STATUS FILTER
========================================================= */

if (
    $status_filter === 'Active' ||
    $status_filter === 'Inactive'
) {

    $sql .= " AND status = ?";

    $params[] = $status_filter;

    $types .= "s";
}


$sql .= " ORDER BY id DESC";


/* =========================================================
   EXECUTE QUERY
========================================================= */

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}


if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );
}


mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   COUNTS
========================================================= */

$countResult = mysqli_query(
    $conn,
    "
    SELECT
        COUNT(*) AS total,
        SUM(role = 'staff') AS normal_staff,
        SUM(role = 'delivery_partner') AS delivery_partners,
        SUM(status = 'Active') AS active_staff,
        SUM(status = 'Inactive') AS inactive_staff
    FROM staff
    "
);

$counts = mysqli_fetch_assoc($countResult);

$totalStaff = (int)($counts['total'] ?? 0);

$normalStaff = (int)($counts['normal_staff'] ?? 0);

$deliveryPartners = (int)($counts['delivery_partners'] ?? 0);

$activeStaff = (int)($counts['active_staff'] ?? 0);

$inactiveStaff = (int)($counts['inactive_staff'] ?? 0);


/* =========================================================
   HELPER
========================================================= */

function staffEscape($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   SUCCESS / ERROR MESSAGES
========================================================= */

$successMessage = '';

$errorMessage = '';

$success = $_GET['success'] ?? '';

$error = $_GET['error'] ?? '';


/* =========================================================
   SUCCESS MESSAGES
========================================================= */

switch ($success) {

    case 'added':

        $successMessage =
            'Staff member added successfully.';

        break;


    case 'updated':

        $successMessage =
            'Staff member updated successfully.';

        break;


    case 'activated':

        $successMessage =
            'Staff member activated successfully.';

        break;


    case 'deactivated':

        $successMessage =
            'Staff member deactivated successfully.';

        break;


    case 'deleted':

        $successMessage =
            'Staff member deleted successfully.';

        break;
}


/* =========================================================
   ERROR MESSAGES
========================================================= */

switch ($error) {

    case 'invalid_id':

        $errorMessage =
            'Invalid staff member ID.';

        break;


    case 'not_found':

        $errorMessage =
            'Staff member could not be found.';

        break;


    case 'database':

        $errorMessage =
            'A database error occurred. Please try again.';

        break;


    case 'update_failed':

        $errorMessage =
            'Could not update the staff member.';

        break;


    case 'delete_failed':

        $errorMessage =
            'Could not delete the staff member.';

        break;


    case 'self_toggle':

        $errorMessage =
            'You cannot deactivate your own staff account.';

        break;


    case 'self_delete':

        $errorMessage =
            'You cannot delete your own staff account.';

        break;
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
    Staff Management | GlowCare
</title>


<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<style>

/* =========================================================
   GLOBAL
========================================================= */

* {
    box-sizing: border-box;
}


body {

    margin: 0;

    font-family:
        Inter,
        Arial,
        sans-serif;

    background: #f4f8f5;

    color: #37474f;
}


/* =========================================================
   TOPBAR
========================================================= */

.topbar {

    min-height: 72px;

    background: #ffffff;

    border-bottom:
        1px solid #e1e8e2;

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 0 30px;

    position: sticky;

    top: 0;

    z-index: 100;
}


.brand {

    display: flex;

    align-items: center;

    gap: 10px;

    color: #1b5e20;

    font-size: 22px;

    font-weight: 700;
}


.brand i {

    font-size: 25px;
}


.top-actions {

    display: flex;

    align-items: center;

    gap: 20px;
}


.top-link {

    color: #2e7d32;

    text-decoration: none;

    font-size: 14px;

    font-weight: 600;
}


.top-link:hover {

    text-decoration: underline;
}


.logout {

    color: #c62828;
}


/* =========================================================
   MAIN
========================================================= */

.container {

    width: 100%;

    max-width: 1250px;

    margin: auto;

    padding: 35px 25px;
}


/* =========================================================
   ALERT MESSAGES
========================================================= */

.alert {

    display: flex;

    align-items: center;

    gap: 10px;

    padding: 14px 17px;

    border-radius: 10px;

    margin-bottom: 20px;

    font-size: 14px;

    font-weight: 600;

    animation:
        alertSlide .3s ease;
}


.alert-success {

    background: #e8f5e9;

    border:
        1px solid #c8e6c9;

    color: #2e7d32;
}


.alert-error {

    background: #ffebee;

    border:
        1px solid #ffcdd2;

    color: #c62828;
}


.alert i {

    font-size: 18px;
}


@keyframes alertSlide {

    from {

        opacity: 0;

        transform:
            translateY(-8px);
    }

    to {

        opacity: 1;

        transform:
            translateY(0);
    }
}


/* =========================================================
   PAGE HEADER
========================================================= */

.page-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 30px;
}


.page-title h1 {

    margin:
        0 0 7px;

    color: #1b5e20;

    font-size: 30px;
}


.page-title p {

    margin: 0;

    color: #78909c;

    font-size: 14px;
}


.add-btn {

    display: inline-flex;

    align-items: center;

    gap: 8px;

    padding:
        12px 18px;

    border-radius: 9px;

    background: #2e7d32;

    color: #ffffff;

    text-decoration: none;

    font-weight: 700;

    font-size: 14px;

    box-shadow:
        0 5px 15px
        rgba(46,125,50,.18);
}


.add-btn:hover {

    background: #1b5e20;
}


/* =========================================================
   STAT CARDS
========================================================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(5, 1fr);

    gap: 16px;

    margin-bottom: 25px;
}


.stat-card {

    background: #ffffff;

    border:
        1px solid #e1e8e2;

    border-radius: 13px;

    padding: 18px;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,.04);
}


.stat-icon {

    width: 42px;

    height: 42px;

    border-radius: 10px;

    background: #e8f5e9;

    color: #2e7d32;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 20px;

    margin-bottom: 12px;
}


.stat-card strong {

    display: block;

    color: #263238;

    font-size: 24px;
}


.stat-card span {

    display: block;

    margin-top: 4px;

    color: #78909c;

    font-size: 12px;
}


/* =========================================================
   FILTER CARD
========================================================= */

.filter-card {

    background: #ffffff;

    border:
        1px solid #e1e8e2;

    border-radius: 13px;

    padding: 18px;

    margin-bottom: 20px;
}


.filter-form {

    display: grid;

    grid-template-columns:
        1fr 180px 180px auto;

    gap: 12px;

    align-items: end;
}


.form-group label {

    display: block;

    font-size: 12px;

    color: #607d8b;

    font-weight: 700;

    margin-bottom: 6px;
}


.form-control {

    width: 100%;

    height: 43px;

    border:
        1px solid #d8e2da;

    border-radius: 8px;

    padding:
        0 12px;

    background: #fbfdfb;

    color: #37474f;

    outline: none;
}


.form-control:focus {

    border-color: #66bb6a;

    box-shadow:
        0 0 0 3px
        rgba(102,187,106,.12);
}


.filter-btn {

    height: 43px;

    border: 0;

    border-radius: 8px;

    background: #2e7d32;

    color: white;

    padding:
        0 18px;

    font-weight: 700;

    cursor: pointer;
}


.filter-btn:hover {

    background: #1b5e20;
}


.reset-btn {

    height: 43px;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding:
        0 15px;

    border:
        1px solid #d8e2da;

    border-radius: 8px;

    color: #546e7a;

    text-decoration: none;

    background: #ffffff;

    font-size: 13px;

    font-weight: 600;
}


.reset-btn:hover {

    background: #f5f8f5;
}


/* =========================================================
   STAFF CARD
========================================================= */

.staff-card {

    background: #ffffff;

    border:
        1px solid #e1e8e2;

    border-radius: 14px;

    overflow: hidden;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,.04);
}


.staff-card-header {

    padding:
        20px 22px;

    border-bottom:
        1px solid #edf1ee;

    display: flex;

    align-items: center;

    justify-content: space-between;
}


.staff-card-header h2 {

    margin: 0;

    color: #1b5e20;

    font-size: 19px;
}


.staff-card-header span {

    color: #78909c;

    font-size: 13px;
}


/* =========================================================
   TABLE
========================================================= */

.table-wrapper {

    overflow-x: auto;
}


table {

    width: 100%;

    border-collapse: collapse;

    min-width: 1000px;
}


th {

    padding:
        14px 18px;

    background: #f1f8f2;

    color: #1b5e20;

    text-align: left;

    font-size: 12px;

    text-transform: uppercase;

    letter-spacing: .4px;
}


td {

    padding:
        15px 18px;

    border-top:
        1px solid #edf1ee;

    font-size: 14px;

    vertical-align: middle;
}


tr:hover td {

    background: #fafdfb;
}


/* =========================================================
   STAFF PROFILE
========================================================= */

.staff-user {

    display: flex;

    align-items: center;

    gap: 12px;
}


.staff-avatar {

    width: 48px;

    height: 48px;

    border-radius: 50%;

    object-fit: cover;

    border:
        3px solid #e8f5e9;

    background: #e8f5e9;
}


.staff-avatar-default {

    width: 48px;

    height: 48px;

    border-radius: 50%;

    background: #e8f5e9;

    color: #2e7d32;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 23px;
}


.staff-name {

    color: #263238;

    font-weight: 700;

    margin-bottom: 3px;
}


.staff-email {

    color: #90a4ae;

    font-size: 12px;
}


/* =========================================================
   ROLE
========================================================= */

.role-badge {

    display: inline-flex;

    align-items: center;

    gap: 5px;

    padding:
        6px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: 700;
}


.role-staff {

    background: #e8f5e9;

    color: #2e7d32;
}


.role-delivery {

    background: #e3f2fd;

    color: #1565c0;
}


/* =========================================================
   STATUS
========================================================= */

.status-badge {

    display: inline-flex;

    align-items: center;

    gap: 6px;

    padding:
        6px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: 700;
}


.status-active {

    background: #e8f5e9;

    color: #2e7d32;
}


.status-inactive {

    background: #ffebee;

    color: #c62828;
}


.status-dot {

    width: 7px;

    height: 7px;

    border-radius: 50%;

    background: currentColor;
}


/* =========================================================
   ACTIONS
========================================================= */

.actions {

    display: flex;

    gap: 7px;

    flex-wrap: wrap;
}


.action-btn {

    width: 34px;

    height: 34px;

    border-radius: 7px;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    text-decoration: none;

    border: 0;

    cursor: pointer;

    font-size: 15px;
}


.edit-btn {

    background: #e3f2fd;

    color: #1565c0;
}


.toggle-btn {

    background: #fff8e1;

    color: #f57f17;
}


.delete-btn {

    background: #ffebee;

    color: #c62828;
}


.action-btn:hover {

    filter:
        brightness(.95);
}


/* =========================================================
   EMPTY
========================================================= */

.empty {

    padding:
        55px 20px;

    text-align: center;

    color: #78909c;
}


.empty i {

    display: block;

    font-size: 48px;

    margin-bottom: 12px;

    color: #b0bec5;
}


.empty p {

    margin: 0;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1050px) {

    .stats {

        grid-template-columns:
            repeat(3, 1fr);
    }


    .filter-form {

        grid-template-columns:
            1fr 1fr;
    }
}


@media (max-width: 700px) {

    .topbar {

        padding: 15px;

        flex-direction: column;

        align-items: flex-start;

        gap: 12px;
    }


    .top-actions {

        width: 100%;

        justify-content: space-between;

        flex-wrap: wrap;
    }


    .container {

        padding:
            25px 15px;
    }


    .page-header {

        align-items: flex-start;

        flex-direction: column;
    }


    .stats {

        grid-template-columns:
            repeat(2, 1fr);
    }


    .filter-form {

        grid-template-columns: 1fr;
    }
}


@media (max-width: 450px) {

    .stats {

        grid-template-columns: 1fr;
    }
}

</style>

</head>


<body>


<!-- =====================================================
     TOPBAR
====================================================== -->

<div class="topbar">


    <div class="brand">

        <i class="bi bi-people-fill"></i>

        GlowCare Staff

    </div>


    <div class="top-actions">


        <a
            href="dashboard.php"
            class="top-link"
        >

            <i class="bi bi-grid"></i>

            Dashboard

        </a>


        <a
            href="customers.php"
            class="top-link"
        >

            <i class="bi bi-person-lines-fill"></i>

            Customers

        </a>


        <a
            href="logout.php"
            class="top-link logout"
        >

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>


    </div>


</div>



<!-- =====================================================
     MAIN
====================================================== -->

<div class="container">


    <!-- =================================================
         SUCCESS MESSAGE
    ================================================== -->

    <?php if ($successMessage !== ''): ?>

        <div class="alert alert-success">

            <i class="bi bi-check-circle-fill"></i>

            <?= staffEscape($successMessage); ?>

        </div>

    <?php endif; ?>


    <!-- =================================================
         ERROR MESSAGE
    ================================================== -->

    <?php if ($errorMessage !== ''): ?>

        <div class="alert alert-error">

            <i class="bi bi-exclamation-triangle-fill"></i>

            <?= staffEscape($errorMessage); ?>

        </div>

    <?php endif; ?>



    <!-- =================================================
         PAGE HEADER
    ================================================== -->

    <div class="page-header">


        <div class="page-title">

            <h1>

                <i class="bi bi-person-gear"></i>

                Staff Management

            </h1>


            <p>

                Manage authorized GlowCare staff members
                and delivery partners.

            </p>

        </div>


        <a
            href="add_staff.php"
            class="add-btn"
        >

            <i class="bi bi-person-plus-fill"></i>

            Add Staff

        </a>


    </div>



    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-people"></i>

            </div>


            <strong>

                <?= $totalStaff; ?>

            </strong>


            <span>

                Total Staff

            </span>

        </div>



        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-person-badge"></i>

            </div>


            <strong>

                <?= $normalStaff; ?>

            </strong>


            <span>

                Normal Staff

            </span>

        </div>



        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-truck"></i>

            </div>


            <strong>

                <?= $deliveryPartners; ?>

            </strong>


            <span>

                Delivery Partners

            </span>

        </div>



        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-check-circle"></i>

            </div>


            <strong>

                <?= $activeStaff; ?>

            </strong>


            <span>

                Active

            </span>

        </div>



        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-x-circle"></i>

            </div>


            <strong>

                <?= $inactiveStaff; ?>

            </strong>


            <span>

                Inactive

            </span>

        </div>


    </div>



    <!-- =================================================
         FILTER
    ================================================== -->

    <div class="filter-card">


        <form
            method="GET"
            class="filter-form"
        >


            <!-- SEARCH -->

            <div class="form-group">

                <label>

                    Search Staff

                </label>


                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search name, email or phone..."
                    value="<?= staffEscape($search); ?>"
                >

            </div>



            <!-- ROLE -->

            <div class="form-group">

                <label>

                    Role

                </label>


                <select
                    name="role"
                    class="form-control"
                >


                    <option
                        value="all"
                        <?= $role_filter === 'all'
                            ? 'selected'
                            : ''; ?>
                    >

                        All Roles

                    </option>


                    <option
                        value="staff"
                        <?= $role_filter === 'staff'
                            ? 'selected'
                            : ''; ?>
                    >

                        Normal Staff

                    </option>


                    <option
                        value="delivery_partner"
                        <?= $role_filter === 'delivery_partner'
                            ? 'selected'
                            : ''; ?>
                    >

                        Delivery Partner

                    </option>


                </select>

            </div>



            <!-- STATUS -->

            <div class="form-group">

                <label>

                    Status

                </label>


                <select
                    name="status"
                    class="form-control"
                >


                    <option
                        value="all"
                        <?= $status_filter === 'all'
                            ? 'selected'
                            : ''; ?>
                    >

                        All Status

                    </option>


                    <option
                        value="Active"
                        <?= $status_filter === 'Active'
                            ? 'selected'
                            : ''; ?>
                    >

                        Active

                    </option>


                    <option
                        value="Inactive"
                        <?= $status_filter === 'Inactive'
                            ? 'selected'
                            : ''; ?>
                    >

                        Inactive

                    </option>


                </select>

            </div>



            <!-- BUTTONS -->

            <div>


                <button
                    type="submit"
                    class="filter-btn"
                >

                    <i class="bi bi-search"></i>

                    Filter

                </button>


                <a
                    href="staff.php"
                    class="reset-btn"
                >

                    Reset

                </a>


            </div>


        </form>


    </div>



    <!-- =================================================
         STAFF LIST
    ================================================== -->

    <div class="staff-card">


        <div class="staff-card-header">


            <h2>

                <i class="bi bi-person-lines-fill"></i>

                Staff Members

            </h2>


            <span>

                <?= $result
                    ? mysqli_num_rows($result)
                    : 0; ?>

                result(s)

            </span>


        </div>



        <?php if (
            $result &&
            mysqli_num_rows($result) > 0
        ): ?>


            <div class="table-wrapper">


                <table>


                    <thead>

                        <tr>

                            <th>
                                Staff Member
                            </th>

                            <th>
                                Phone
                            </th>

                            <th>
                                Role
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Joined
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>



                    <tbody>


                    <?php while (
                        $staff =
                        mysqli_fetch_assoc($result)
                    ): ?>


                        <?php

                        $profileImage = trim(
                            (string)(
                                $staff['profile_image']
                                ?? ''
                            )
                        );


                        $imageFile = basename(
                            $profileImage
                        );


                        $imagePath = '';


                        if ($imageFile !== '') {


                            $serverPath =
                                __DIR__ .
                                "/../uploads/staff/" .
                                $imageFile;


                            if (
                                file_exists($serverPath)
                            ) {

                                $imagePath =
                                    "../uploads/staff/" .
                                    rawurlencode(
                                        $imageFile
                                    );

                            }

                        }

                        ?>


                        <tr>


                            <!-- STAFF -->

                            <td>


                                <div class="staff-user">


                                    <?php if (
                                        $imagePath !== ''
                                    ): ?>


                                        <img
                                            src="<?= staffEscape($imagePath); ?>"
                                            class="staff-avatar"
                                            alt="Staff profile"
                                            onerror="
                                                this.style.display='none';
                                                this.nextElementSibling.style.display='flex';
                                            "
                                        >


                                        <div
                                            class="staff-avatar-default"
                                            style="display:none;"
                                        >

                                            <i class="bi bi-person"></i>

                                        </div>


                                    <?php else: ?>


                                        <div class="staff-avatar-default">

                                            <i class="bi bi-person"></i>

                                        </div>


                                    <?php endif; ?>


                                    <div>


                                        <div class="staff-name">

                                            <?= staffEscape(
                                                $staff['name']
                                            ); ?>

                                        </div>


                                        <div class="staff-email">

                                            <?= staffEscape(
                                                $staff['email']
                                            ); ?>

                                        </div>


                                    </div>


                                </div>


                            </td>



                            <!-- PHONE -->

                            <td>


                                <?php if (
                                    !empty($staff['phone'])
                                ): ?>

                                    <?= staffEscape(
                                        $staff['phone']
                                    ); ?>

                                <?php else: ?>

                                    <span
                                        style="color:#90a4ae;"
                                    >

                                        Not added

                                    </span>

                                <?php endif; ?>


                            </td>



                            <!-- ROLE -->

                            <td>


                                <?php if (
                                    $staff['role']
                                    === 'delivery_partner'
                                ): ?>


                                    <span
                                        class="role-badge role-delivery"
                                    >

                                        <i class="bi bi-truck"></i>

                                        Delivery Partner

                                    </span>


                                <?php else: ?>


                                    <span
                                        class="role-badge role-staff"
                                    >

                                        <i class="bi bi-person-badge"></i>

                                        Normal Staff

                                    </span>


                                <?php endif; ?>


                            </td>



                            <!-- STATUS -->

                            <td>


                                <?php if (
                                    $staff['status']
                                    === 'Active'
                                ): ?>


                                    <span
                                        class="
                                            status-badge
                                            status-active
                                        "
                                    >

                                        <span
                                            class="status-dot"
                                        ></span>

                                        Active

                                    </span>


                                <?php else: ?>


                                    <span
                                        class="
                                            status-badge
                                            status-inactive
                                        "
                                    >

                                        <span
                                            class="status-dot"
                                        ></span>

                                        Inactive

                                    </span>


                                <?php endif; ?>


                            </td>



                            <!-- CREATED -->

                            <td>


                                <?php

                                if (
                                    !empty(
                                        $staff['created_at']
                                    )
                                ) {

                                    echo staffEscape(
                                        date(
                                            "M d, Y",
                                            strtotime(
                                                $staff['created_at']
                                            )
                                        )
                                    );

                                } else {

                                    echo "Not available";

                                }

                                ?>


                            </td>



                            <!-- ACTIONS -->

                            <td>


                                <div class="actions">


                                    <!-- EDIT -->

                                    <a
                                        href="edit_staff.php?id=<?= (int)$staff['id']; ?>"
                                        class="
                                            action-btn
                                            edit-btn
                                        "
                                        title="Edit Staff"
                                    >

                                        <i class="bi bi-pencil"></i>

                                    </a>



                                    <!-- TOGGLE -->

                                    <a
                                        href="toggle_staff.php?id=<?= (int)$staff['id']; ?>"
                                        class="
                                            action-btn
                                            toggle-btn
                                        "
                                        title="<?= $staff['status'] === 'Active'
                                            ? 'Deactivate'
                                            : 'Activate'; ?>"
                                        onclick="
                                            return confirm(
                                                'Are you sure you want to <?= $staff['status'] === 'Active'
                                                    ? 'deactivate'
                                                    : 'activate'; ?> this staff member?'
                                            );
                                        "
                                    >


                                        <?php if (
                                            $staff['status']
                                            === 'Active'
                                        ): ?>

                                            <i
                                                class="bi bi-person-slash"
                                            ></i>

                                        <?php else: ?>

                                            <i
                                                class="bi bi-person-check"
                                            ></i>

                                        <?php endif; ?>


                                    </a>



                                    <!-- DELETE -->

                                    <a
                                        href="delete_staff.php?id=<?= (int)$staff['id']; ?>"
                                        class="
                                            action-btn
                                            delete-btn
                                        "
                                        title="Delete Staff"
                                        onclick="
                                            return confirm(
                                                'WARNING: This will permanently delete this staff member. Continue?'
                                            );
                                        "
                                    >

                                        <i
                                            class="bi bi-trash3"
                                        ></i>

                                    </a>


                                </div>


                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>


                </table>


            </div>


        <?php else: ?>


            <div class="empty">


                <i class="bi bi-people"></i>


                <p>

                    No staff members found.

                </p>


            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>