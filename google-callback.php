<?php
session_start();

require_once "google-config.php";
require_once "php/db.php";

if(isset($_GET['code'])){

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if(!isset($token['error'])){

        $client->setAccessToken($token['access_token']);

        $google = new Google\Service\Oauth2($client);

        $google_user = $google->userinfo->get();

        $google_id = mysqli_real_escape_string($conn,$google_user->id);
        $name      = mysqli_real_escape_string($conn,$google_user->name);
        $email     = mysqli_real_escape_string($conn,$google_user->email);
        $picture   = mysqli_real_escape_string($conn,$google_user->picture);

        // Check if user already exists
        $check = mysqli_query($conn,"SELECT * FROM users WHERE email='$email'");

        if(mysqli_num_rows($check)>0){

            $user = mysqli_fetch_assoc($check);

            mysqli_query($conn,"
            UPDATE users
            SET
            google_id='$google_id',
            profile_image='$picture'
            WHERE id='".$user['id']."'
            ");

            $_SESSION['user_id']=$user['id'];
            $_SESSION['user_name']=$user['name'];

        }else{

            // Random password for Google users
            $random_password=password_hash(uniqid(),PASSWORD_DEFAULT);

            mysqli_query($conn,"
            INSERT INTO users
            (
            name,
            email,
            password,
            google_id,
            profile_image,
            created_at
            )
            VALUES
            (
            '$name',
            '$email',
            '$random_password',
            '$google_id',
            '$picture',
            NOW()
            )
            ");

            $id=mysqli_insert_id($conn);

            $_SESSION['user_id']=$id;
            $_SESSION['user_name']=$name;

        }

        header("Location: profile.php");
        exit();

    }

}

echo "Google Login Failed.";