<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$name = mysqli_real_escape_string($conn, $_POST['name']);
$phone = mysqli_real_escape_string($conn, $_POST['phone']);
$email = mysqli_real_escape_string($conn, $_POST['email']);
$vehicle = mysqli_real_escape_string($conn, $_POST['vehicle']);
$vehicle_no = mysqli_real_escape_string($conn, $_POST['vehicle_no']);
$status = mysqli_real_escape_string($conn, $_POST['status']);

$photo = "";

/* Upload Photo */
if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0){

    $uploadDir = "../uploads/delivery_partners/";

    if(!is_dir($uploadDir)){
        mkdir($uploadDir, 0777, true);
    }

    $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);

    $photo = "partner_" . time() . "." . $extension;

    move_uploaded_file(
        $_FILES['photo']['tmp_name'],
        $uploadDir . $photo
    );
}

/* Insert into Database */

$sql = "
INSERT INTO delivery_partners
(
name,
phone,
email,
vehicle,
vehicle_no,
photo,
status
)

VALUES
(
'$name',
'$phone',
'$email',
'$vehicle',
'$vehicle_no',
'$photo',
'$status'
)
";

if(mysqli_query($conn, $sql)){

    $_SESSION['success'] = "Delivery Partner added successfully.";

}else{

    $_SESSION['error'] = mysqli_error($conn);

}

header("Location: delivery_partners.php");
exit();
?>

