<?php

session_start();


if(!isset($_SESSION['admin_id'])){

    header("Location: Adminlogin.php");
    exit();

}


require "../vendor/autoload.php";

include "../php/db.php";


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;



$where = "1";



if(!empty($_GET['from'])){

    $from = mysqli_real_escape_string($conn,$_GET['from']);

    $where .= " AND DATE(o.order_date)>='$from'";

}



if(!empty($_GET['to'])){

    $to = mysqli_real_escape_string($conn,$_GET['to']);

    $where .= " AND DATE(o.order_date)<='$to'";

}



if(!empty($_GET['status'])){

    $status = mysqli_real_escape_string($conn,$_GET['status']);

    $where .= " AND o.status='$status'";

}



if(!empty($_GET['payment_status'])){

    $payment = mysqli_real_escape_string($conn,$_GET['payment_status']);

    $where .= " AND o.payment_status='$payment'";

}





$result = mysqli_query($conn,"

SELECT

o.id,
u.name AS customer_name,
o.order_date,
o.status,
o.payment_status,
o.total


FROM orders o


LEFT JOIN users u

ON o.user_id=u.id


WHERE $where


ORDER BY o.order_date DESC


");



if(!$result){

    die(mysqli_error($conn));

}





$spreadsheet = new Spreadsheet();

$sheet = $spreadsheet->getActiveSheet();



$sheet->setTitle("Sales Report");



/* TITLE */

$sheet->mergeCells("A1:F1");

$sheet->setCellValue(
"A1",
"GlowCare Sales Report"
);



$sheet->mergeCells("A2:F2");

$sheet->setCellValue(
"A2",
"Generated on: ".date("d M Y h:i A")
);





$sheet->getStyle("A1")
->getFont()
->setBold(true)
->setSize(18);



$sheet->getStyle("A1:A2")
->getAlignment()
->setHorizontal(
\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
);





/* HEADERS */


$headers=[

"Order ID",
"Customer",
"Order Date",
"Status",
"Payment",
"Total"

];



$column="A";


foreach($headers as $header){

    $sheet->setCellValue(
        $column."3",
        $header
    );

    $column++;

}



$sheet->getStyle("A3:F3")
->getFont()
->setBold(true);



$sheet->getStyle("A3:F3")
->getFill()
->setFillType(
\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
)
->getStartColor()
->setRGB("2E7D32");



$sheet->getStyle("A3:F3")
->getFont()
->getColor()
->setRGB("FFFFFF");



$sheet->freezePane("A4");





/* DATA */


$rowNumber=4;


while($row=mysqli_fetch_assoc($result)){


$sheet->setCellValue(
"A".$rowNumber,
$row['id']
);


$sheet->setCellValue(
"B".$rowNumber,
$row['customer_name'] ?? "Customer"
);


$sheet->setCellValue(
"C".$rowNumber,
$row['order_date']
);


$sheet->setCellValue(
"D".$rowNumber,
$row['status']
);


$sheet->setCellValue(
"E".$rowNumber,
$row['payment_status']
);


$sheet->setCellValue(
"F".$rowNumber,
$row['total']
);



$rowNumber++;


}





/* STYLE */


$lastRow=$rowNumber-1;



$sheet->getStyle("A3:F".$lastRow)
->getBorders()
->getAllBorders()
->setBorderStyle(
\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
);



$sheet->getStyle("A3:F".$lastRow)
->getAlignment()
->setHorizontal(
\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
);



$sheet->getStyle("F4:F".$lastRow)
->getNumberFormat()
->setFormatCode('#,##0.00');





/* Zebra rows */


for($i=4;$i<=$lastRow;$i++){


if($i%2==0){


$sheet->getStyle("A{$i}:F{$i}")
->getFill()
->setFillType(
\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
)
->getStartColor()
->setRGB("F8F9FA");


}


}





foreach(range("A","F") as $column){

    $sheet->getColumnDimension($column)
    ->setAutoSize(true);

}





$sheet->getPageSetup()
->setOrientation(
\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
);



$sheet->getPageSetup()
->setFitToWidth(1);



$writer=new Xlsx($spreadsheet);



if(ob_get_length()){

    ob_end_clean();

}



header(
'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
);


header(
'Content-Disposition: attachment; filename="GlowCare_Sales_Report.xlsx"'
);


header(
'Cache-Control: max-age=0'
);



$writer->save("php://output");


exit();

?>