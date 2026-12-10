<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================
   CHECK DELIVERY PARTNER ID
===================================== */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {

    $_SESSION['error'] = "Invalid Delivery Partner.";

    header("Location: delivery_partners.php");
    exit();
}


/* =====================================
   CHECK IF PARTNER EXISTS
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT photo
     FROM delivery_partners
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {

    $_SESSION['error'] = "Delivery Partner not found.";

    header("Location: delivery_partners.php");
    exit();
}

$partner = mysqli_fetch_assoc($result);

$photo = $partner['photo'];


/* =====================================
   CHECK ACTIVE ORDERS
===================================== */

$check = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner = ?
     AND tracking_status NOT IN ('Delivered', 'Cancelled')"
);

mysqli_stmt_bind_param(
    $check,
    "i",
    $id
);

mysqli_stmt_execute($check);

$check_result = mysqli_stmt_get_result($check);

$row = mysqli_fetch_assoc($check_result);


/* =====================================
   STOP DELETE IF ACTIVE ORDERS EXIST
===================================== */

if ($row['total'] > 0) {

    $_SESSION['error'] =
        "Cannot delete this partner because they are assigned to active orders.";

    header("Location: delivery_partners.php");
    exit();
}


/* =====================================
   DELETE DELIVERY PARTNER
===================================== */

$delete = mysqli_prepare(
    $conn,
    "DELETE FROM delivery_partners
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $delete,
    "i",
    $id
);

if (mysqli_stmt_execute($delete)) {

    /* ================================
       DELETE PARTNER PHOTO
    ================================= */

    if (!empty($photo)) {

        $photoPath =
            "../uploads/delivery_partners/" . basename($photo);

        if (file_exists($photoPath)) {
            unlink($photoPath);
        }
    }

    $_SESSION['success'] =
        "Delivery Partner deleted successfully.";

} else {

    $_SESSION['error'] =
        "Unable to delete Delivery Partner.";
}


/* =====================================
   RETURN TO DELIVERY PARTNERS
===================================== */

header("Location: delivery_partners.php");
exit();

?>