<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check if a file was selected
    if (isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] == 0) {

        $allowed = array("jpg", "jpeg", "png", "webp");

        $fileName = $_FILES["profile_image"]["name"];
        $fileTmp = $_FILES["profile_image"]["tmp_name"];
        $fileSize = $_FILES["profile_image"]["size"];

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Validate extension
        if (!in_array($extension, $allowed)) {
            die("Only JPG, JPEG, PNG and WEBP images are allowed.");
        }

        // Validate size (2MB)
        if ($fileSize > 2 * 1024 * 1024) {
            die("Image size must be less than 2MB.");
        }

        // Create unique filename
        $newFileName = "user_" . $user_id . "_" . time() . "." . $extension;

       $uploadPath = "../uploads/" . $newFileName;

        // Upload image
        if (move_uploaded_file($fileTmp, $uploadPath)) {

            // Delete old image (except default)
            $old = mysqli_query($conn, "SELECT profile_image FROM users WHERE id='$user_id'");
            $oldImage = mysqli_fetch_assoc($old);

            if (!empty($oldImage['profile_image'])) {

                $oldPath = "../uploads/profile/" . $oldImage['profile_image'];

                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            // Update database
            mysqli_query($conn,
            "UPDATE users
             SET profile_image='$newFileName'
             WHERE id='$user_id'");

            header("Location: ../profile.php?updated=1");
            exit();

        } else {

            echo "Failed to upload image.";

        }

    } else {

        echo "Please choose an image.";

    }

} else {

    header("Location: ../edit_profile.php");
    exit();

}
?>