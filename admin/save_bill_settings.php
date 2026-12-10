<?php

session_start();

/* =========================================
   ADMIN LOGIN CHECK
========================================= */

if (!isset($_SESSION['admin_id'])) {

    header("Location: Adminlogin.php");
    exit();

}


/* =========================================
   DATABASE CONNECTION
========================================= */

include "../php/db.php";


/* =========================================
   GET FORM VALUES
========================================= */

$business_name = trim($_POST['business_name'] ?? '');

$phone = trim($_POST['phone'] ?? '');

$email = trim($_POST['email'] ?? '');

$website = trim($_POST['website'] ?? '');

$address = trim($_POST['address'] ?? '');

$vat_number = trim($_POST['vat_number'] ?? '');

$invoice_prefix = trim($_POST['invoice_prefix'] ?? 'INV-');

$currency = trim($_POST['currency'] ?? 'NPR');

$currency_symbol = trim($_POST['currency_symbol'] ?? '');

$tax_rate = (float)($_POST['tax_rate'] ?? 0);

$delivery_charge = (float)($_POST['delivery_charge'] ?? 0);

$footer_message = trim($_POST['footer_message'] ?? '');


/* =========================================
   BUSINESS NAME
========================================= */

if ($business_name === '') {

    $business_name = 'GlowCare Pvt. Ltd.';

}


/* =========================================
   INVOICE PREFIX
========================================= */

/*
   Prefix should be something like:

   INV-
   GC-
   BILL-

   It should NOT contain order numbers.
*/

if ($invoice_prefix === '') {

    $invoice_prefix = 'INV-';

}


/*
   Remove numbers from prefix.

   Example:

   INV-223333
   becomes
   INV-
*/

$invoice_prefix = preg_replace('/[0-9]+/', '', $invoice_prefix);


/*
   If everything was removed,
   use the default.
*/

if ($invoice_prefix === '') {

    $invoice_prefix = 'INV-';

}


/* =========================================
   CURRENCY
========================================= */

$allowedCurrencies = [
    'NPR',
    'USD',
    'INR'
];


if (!in_array($currency, $allowedCurrencies, true)) {

    $currency = 'NPR';

}


/* =========================================
   CURRENCY SYMBOL
========================================= */

/*
   We automatically control the symbol.

   NPR = Rs.
   USD = $
   INR = ₹

   This prevents values such as:

   Rs.1400
   Rs.14001200
   Rs.300
*/

switch ($currency) {

    case 'USD':

        $currency_symbol = '$';

        break;


    case 'INR':

        $currency_symbol = '₹';

        break;


    case 'NPR':

    default:

        $currency_symbol = 'Rs.';

        break;

}


/* =========================================
   TAX
========================================= */

$tax_rate = max(
    0,
    min(
        100,
        $tax_rate
    )
);


/* =========================================
   DELIVERY CHARGE
========================================= */

$delivery_charge = max(
    0,
    $delivery_charge
);


/* =========================================
   GET EXISTING LOGO
========================================= */

$result = mysqli_query(
    $conn,
    "
    SELECT logo
    FROM bill_settings
    WHERE id = 1
    LIMIT 1
    "
);


$current = mysqli_fetch_assoc($result);

$logo = $current['logo'] ?? '';


/* =========================================
   LOGO UPLOAD
========================================= */

if (
    isset($_FILES['logo']) &&
    $_FILES['logo']['error'] === UPLOAD_ERR_OK
) {

    $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $extension = strtolower(
        pathinfo(
            $_FILES['logo']['name'],
            PATHINFO_EXTENSION
        )
    );


    if (
        !in_array(
            $extension,
            $allowedExtensions,
            true
        )
    ) {

        die(
            "Invalid logo format. Only JPG, JPEG, PNG and WEBP are allowed."
        );

    }


    $folder = "../uploads/logo/";


    if (!is_dir($folder)) {

        mkdir(
            $folder,
            0777,
            true
        );

    }


    $filename =
        'logo_' .
        time() .
        '_' .
        bin2hex(
            random_bytes(4)
        ) .
        '.' .
        $extension;


    $target = $folder . $filename;


    if (
        move_uploaded_file(
            $_FILES['logo']['tmp_name'],
            $target
        )
    ) {

        /*
           Delete old logo
        */

        if (!empty($logo)) {

            $oldLogo =
                $folder .
                basename($logo);


            if (
                file_exists($oldLogo) &&
                is_file($oldLogo)
            ) {

                unlink($oldLogo);

            }

        }


        $logo = $filename;

    }

}


/* =========================================
   ESCAPE TEXT VALUES
========================================= */

$business_name_sql =
    mysqli_real_escape_string(
        $conn,
        $business_name
    );


$logo_sql =
    mysqli_real_escape_string(
        $conn,
        $logo
    );


$phone_sql =
    mysqli_real_escape_string(
        $conn,
        $phone
    );


$email_sql =
    mysqli_real_escape_string(
        $conn,
        $email
    );


$website_sql =
    mysqli_real_escape_string(
        $conn,
        $website
    );


$address_sql =
    mysqli_real_escape_string(
        $conn,
        $address
    );


$vat_number_sql =
    mysqli_real_escape_string(
        $conn,
        $vat_number
    );


$invoice_prefix_sql =
    mysqli_real_escape_string(
        $conn,
        $invoice_prefix
    );


$currency_sql =
    mysqli_real_escape_string(
        $conn,
        $currency
    );


$currency_symbol_sql =
    mysqli_real_escape_string(
        $conn,
        $currency_symbol
    );


$footer_message_sql =
    mysqli_real_escape_string(
        $conn,
        $footer_message
    );


/* =========================================
   FORMAT NUMBERS
========================================= */

$tax_rate_sql = number_format(
    $tax_rate,
    2,
    '.',
    ''
);


$delivery_charge_sql = number_format(
    $delivery_charge,
    2,
    '.',
    ''
);


/* =========================================
   UPDATE BILL SETTINGS
========================================= */

$sql = "

UPDATE bill_settings SET

business_name = '$business_name_sql',

logo = '$logo_sql',

phone = '$phone_sql',

email = '$email_sql',

website = '$website_sql',

address = '$address_sql',

vat_number = '$vat_number_sql',

invoice_prefix = '$invoice_prefix_sql',

currency = '$currency_sql',

currency_symbol = '$currency_symbol_sql',

tax_rate = '$tax_rate_sql',

delivery_charge = '$delivery_charge_sql',

footer_message = '$footer_message_sql'

WHERE id = 1

";


/* =========================================
   SAVE SETTINGS
========================================= */

if (mysqli_query($conn, $sql)) {

    header(
        "Location: bill_settings.php?success=1"
    );

    exit();

}


/* =========================================
   DATABASE ERROR
========================================= */

die(
    "Database Error: " .
    mysqli_error($conn)
);

?>