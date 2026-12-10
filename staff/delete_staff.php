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
   ONLY NORMAL STAFF CAN DELETE STAFF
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


/* =========================================================
   VALIDATE STAFF ID
========================================================= */

if (!$staffId || $staffId <= 0) {
    header("Location: staff.php?error=invalid_id");
    exit();
}


/* =========================================================
   PREVENT SELF DELETE
========================================================= */

$currentStaffId = (int) $_SESSION['staff_id'];

if ($staffId === $currentStaffId) {
    header("Location: staff.php?error=self_delete");
    exit();
}


/* =========================================================
   GET STAFF INFORMATION
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        role,
        profile_image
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
   PROFILE IMAGE FILENAME
========================================================= */

$profileImage = trim((string) ($staff['profile_image'] ?? ''));
$imageFile = '';

if ($profileImage !== '') {
    $imageFile = basename($profileImage);
}


/* =========================================================
   DELETE STAFF RECORD
========================================================= */

$deleteSql = "
    DELETE FROM staff
    WHERE id = ?
    LIMIT 1
";

$deleteStmt = mysqli_prepare($conn, $deleteSql);

if (!$deleteStmt) {
    header("Location: staff.php?error=database");
    exit();
}

mysqli_stmt_bind_param($deleteStmt, "i", $staffId);

if (mysqli_stmt_execute($deleteStmt)) {

    $deletedRows = mysqli_stmt_affected_rows($deleteStmt);
    mysqli_stmt_close($deleteStmt);

    /* =====================================================
       DELETE PROFILE IMAGE FROM SERVER
    ===================================================== */

    if ($deletedRows > 0 && $imageFile !== '') {

        $imagePath =
            __DIR__ .
            "/../uploads/staff/" .
            $imageFile;

        if (is_file($imagePath)) {
            @unlink($imagePath);
        }
    }

    header("Location: staff.php?success=deleted");
    exit();
}


/* =========================================================
   DELETE FAILED
========================================================= */

mysqli_stmt_close($deleteStmt);

header("Location: staff.php?error=delete_failed");
exit();