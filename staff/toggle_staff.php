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
   ONLY NORMAL STAFF CAN TOGGLE STAFF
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
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}


/* =========================================================
   ONLY POST REQUESTS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: staff.php");
    exit();
}


/* =========================================================
   CSRF VALIDATION
========================================================= */

$postedToken = $_POST['csrf_token'] ?? '';

if (
    $postedToken === '' ||
    !hash_equals($_SESSION['staff_csrf'], $postedToken)
) {
    header("Location: staff.php?error=csrf");
    exit();
}


/* =========================================================
   GET STAFF ID
========================================================= */

$staffId = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

if (!$staffId || $staffId <= 0) {
    header("Location: staff.php?error=invalid_id");
    exit();
}


/* =========================================================
   GET CURRENT STAFF
========================================================= */

$sql = "
    SELECT
        id,
        name,
        role,
        status
    FROM staff
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    header("Location: staff.php?error=database");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $staffId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   STAFF NOT FOUND
========================================================= */

if (!$staff) {
    header("Location: staff.php?error=not_found");
    exit();
}


/* =========================================================
   PREVENT SELF-DEACTIVATION
========================================================= */

if ((int)$staff['id'] === (int)$_SESSION['staff_id']) {
    header("Location: staff.php?error=self_toggle");
    exit();
}


/* =========================================================
   DETERMINE NEW STATUS
========================================================= */

$newStatus =
    $staff['status'] === 'Active'
        ? 'Inactive'
        : 'Active';


/* =========================================================
   UPDATE STATUS
========================================================= */

$updateSql = "
    UPDATE staff
    SET status = ?
    WHERE id = ?
    LIMIT 1
";

$updateStmt = mysqli_prepare($conn, $updateSql);

if (!$updateStmt) {
    header("Location: staff.php?error=database");
    exit();
}

mysqli_stmt_bind_param($updateStmt, "si", $newStatus, $staffId);

if (mysqli_stmt_execute($updateStmt)) {

    mysqli_stmt_close($updateStmt);

    if ($newStatus === 'Active') {
        header("Location: staff.php?success=activated");
    } else {
        header("Location: staff.php?success=deactivated");
    }

    exit();
}


/* =========================================================
   UPDATE FAILED
========================================================= */

mysqli_stmt_close($updateStmt);

header("Location: staff.php?error=update_failed");
exit();