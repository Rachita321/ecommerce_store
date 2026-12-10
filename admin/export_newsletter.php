<?php

session_start();


/* =====================================
   ADMIN CHECK
===================================== */

if(!isset($_SESSION['admin_id'])){

    header("Location: Adminlogin.php");
    exit();

}


include "../php/db.php";



/* =====================================
   CSV HEADERS
===================================== */

header("Content-Type: text/csv; charset=UTF-8");

header(
    "Content-Disposition: attachment; filename=GlowCare_newsletter_subscribers.csv"
);



$output = fopen("php://output","w");



/* UTF-8 BOM for Excel */

fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));



/* =====================================
   CSV HEADER ROW
===================================== */

fputcsv(
    $output,
    [
        "ID",
        "Email",
        "Subscribed Date"
    ]
);



/* =====================================
   GET SUBSCRIBERS
===================================== */

$result = mysqli_query(
    $conn,
    "
    SELECT id,email,subscribed_at
    FROM newsletter_subscribers
    ORDER BY subscribed_at DESC
    "
);



if($result){

    while($row = mysqli_fetch_assoc($result)){


        fputcsv(
            $output,
            [
                $row['id'],
                $row['email'],
                $row['subscribed_at']
            ]
        );


    }

}



fclose($output);

exit();

?>