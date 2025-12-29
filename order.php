<?php
$serverName = "GROOT\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "CAFE",
    "Uid" => "",
    "PWD" => ""  
];

$cons = sqlsrv_connect($serverName, $connectionOptions);


$grandTotal = $_POST['grand_total'];
$subtotal = $_POST['subtotal'];
$discountType = $_POST['discount_type'];
$discountApplied = $_POST['discount_applied'] ;
$paymentMethod = $_POST['payment_method'];
$orderType = $_POST['order_type'];
$cashTendered = $_POST['cash_tendered'];
$changeDue = $_POST['change_due'];


$sql = "INSERT INTO RECEIPT (
            DATE, 
            DISCOUNT_TYPE, 
            PAYMENT_METHOD, 
            TOTAL_AMOUNT,
            SUBTOTAL,
            DISCOUNT_AMOUNT,
            CASH_TENDERED,
            CHANGE_DUE,
            ORDER_TYPE
        ) 
        VALUES (
            GETDATE(), 
            '$discountType', 
            '$paymentMethod', 
            $grandTotal,       
            $subtotal,         
            $discountApplied,  
            $cashTendered,     
            $changeDue,        
            '$orderType'
        )";


$result = sqlsrv_query($cons, $sql);

sqlsrv_close($cons);
// Dahil nag-print na sa JS, balik agad sa menu
header("Location: menu.php");
exit();

?>

