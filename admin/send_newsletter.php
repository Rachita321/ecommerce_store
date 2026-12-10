<?php

session_start();


if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}


include "../php/db.php";

require "../vendor/autoload.php";


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;



if(isset($_POST['send']))
{


$subject = mysqli_real_escape_string($conn,$_POST['subject']);

$message = mysqli_real_escape_string($conn,$_POST['message']);



$query = mysqli_query($conn,"
SELECT email 
FROM newsletter_subscribers
");



if(mysqli_num_rows($query)==0){

    echo "
    <script>
    alert('No subscribers found!');
    window.location='newsletter.php';
    </script>";

    exit();

}




$success = 0;
$failed = 0;



while($row=mysqli_fetch_assoc($query))
{


$mail = new PHPMailer(true);



try{


$mail->isSMTP();

$mail->Host = "smtp.gmail.com";

$mail->SMTPAuth = true;


/*
   Your Gmail account
*/

$mail->Username = "yourgmail@gmail.com";


/*
   Gmail App Password
*/

$mail->Password = "YOUR_APP_PASSWORD";


$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

$mail->Port = 587;



$mail->setFrom(
"yourgmail@gmail.com",
"GlowCare"
);



$mail->addAddress(
$row['email']
);



$mail->isHTML(true);



$mail->Subject = $subject;



$mail->Body = "

<h2 style='color:#2e7d32'>
GlowCare Newsletter
</h2>

<p>
".$message."
</p>

<br>

<p>
Thank you for being part of GlowCare.
</p>

";



$mail->send();


$success++;


}

catch(Exception $e){


$failed++;


}


}




echo "

<script>

alert(
'Newsletter Sent Successfully!\\nSent: $success\\nFailed: $failed'
);

window.location='newsletter.php';

</script>

";



}

?>