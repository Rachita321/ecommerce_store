
<?php

session_start();

header(
    "Content-Type: application/json"
);


if (!isset($_SESSION['admin_id'])) {

    echo json_encode([
        "success" => false,
        "message" => "Not logged in."
    ]);

    exit();

}


include "../php/db.php";


$admin_id =
    (int)$_SESSION['admin_id'];


/* =========================================================
   MARK ADMIN NOTIFICATIONS READ
========================================================= */

$sql = "
    UPDATE notifications
    SET is_read = 1
    WHERE
        recipient_type = 'admin'
        OR
        (
            recipient_type = 'staff'
            AND recipient_id = ?
        )
";


$stmt = mysqli_prepare(
    $conn,
    $sql
);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => mysqli_error($conn)
    ]);

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $admin_id
);


if (mysqli_stmt_execute($stmt)) {

    echo json_encode([
        "success" => true
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => mysqli_stmt_error($stmt)
    ]);

}


mysqli_stmt_close($stmt);

?>
