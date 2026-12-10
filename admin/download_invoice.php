<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/* =====================================
   DOMPDF
===================================== */

require "../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;


/* =====================================
   CHECK ORDER ID
===================================== */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Invoice.");
}

$order_id = (int) $_GET['id'];


/* =====================================
   DOMPDF OPTIONS
===================================== */

$options = new Options();

$options->set(
    'isHtml5ParserEnabled',
    true
);

$options->set(
    'isRemoteEnabled',
    true
);

$dompdf = new Dompdf($options);


/* =====================================
   MAKE ORDER ID AVAILABLE TO invoice.php
===================================== */

$_GET['id'] = $order_id;


/* =====================================
   CAPTURE INVOICE HTML
===================================== */

ob_start();

include "invoice.php";

$html = ob_get_clean();


/* =====================================
   REMOVE PDF DOWNLOAD / PRINT BUTTONS
===================================== */

$html = str_replace(
    '<div class="invoice-buttons">',
    '<div style="display:none;">',
    $html
);


/* =====================================
   LOAD HTML
===================================== */

$dompdf->loadHtml($html);


/* =====================================
   A4 PAPER
===================================== */

$dompdf->setPaper(
    'A4',
    'portrait'
);


/* =====================================
   GENERATE PDF
===================================== */

$dompdf->render();


/* =====================================
   DOWNLOAD PDF
===================================== */

$filename =
    "GlowCare_Invoice_" .
    $order_id .
    ".pdf";

$dompdf->stream(
    $filename,
    [
        "Attachment" => true
    ]
);

exit();

?>