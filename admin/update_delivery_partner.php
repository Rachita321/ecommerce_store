<?php

session_start();


if (!isset($_SESSION['admin_id'])) {

    header("Location: Adminlogin.php");
    exit();

}


include "../php/db.php";



$id = (int)$_POST['id'];


$name = mysqli_real_escape_string($conn,$_POST['name']);

$phone = mysqli_real_escape_string($conn,$_POST['phone']);

$email = mysqli_real_escape_string($conn,$_POST['email']);

$vehicle = mysqli_real_escape_string($conn,$_POST['vehicle']);

$vehicle_no = mysqli_real_escape_string($conn,$_POST['vehicle_no']);

$status = mysqli_real_escape_string($conn,$_POST['status']);



$photo = $_POST['old_photo'] ?? "";



$uploadDir = "../uploads/delivery_partners/";



// Create folder if missing

if(!is_dir($uploadDir)){

    mkdir($uploadDir,0777,true);

}



/* ==========================
   UPLOAD NEW PHOTO
========================== */


if(isset($_FILES['photo']) && $_FILES['photo']['error']==0){


    $allowed = [
        "jpg",
        "jpeg",
        "png",
        "webp"
    ];


    $extension = strtolower(
        pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION)
    );



    if(in_array($extension,$allowed)){



        // delete old image

        if(!empty($photo) && file_exists($uploadDir.$photo)){

            unlink($uploadDir.$photo);

        }



        $photo = "partner_".time().".".$extension;



        move_uploaded_file(
            $_FILES['photo']['tmp_name'],
            $uploadDir.$photo
        );


    }

}



/* ==========================
   UPDATE DATABASE
========================== */


$sql = "

UPDATE delivery_partners SET

name='$name',

phone='$phone',

email='$email',

vehicle='$vehicle',

vehicle_no='$vehicle_no',

photo='$photo',

status='$status'


WHERE id='$id'

";



if(mysqli_query($conn,$sql)){


    $_SESSION['success'] = 
    "Delivery Partner updated successfully.";


}else{


    $_SESSION['error'] = mysqli_error($conn);


}



header("Location: delivery_partners.php");

exit();


?>