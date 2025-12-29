<?php
$serverName = "GROOT\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "CAFE",
    "Uid" => "", 
    "PWD" => ""
];

$connis = sqlsrv_connect($serverName, $connectionOptions);

if ($connis === false) {
    die("Connection Error: " . print_r(sqlsrv_errors(), true));
}

// Check kung may POST data talaga
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_id'])) {
    
    $product_id = $_POST['product_id']; 
    // Baguhin ito para bumalik sa inventory list (deletemenu.php)
    $menu_page_redirect = 'deletemenu.php'; 

    // DELETE sa IMG_COFFEE table (Foreign Key/Related Data)
    $sql_delete_pics = "DELETE FROM IMG_COFFEE WHERE ID = ?";
    $params = array($product_id);
    sqlsrv_query($connis, $sql_delete_pics, $params);

    // DELETE sa PRODUCTS table
    $sql_delete_prod = "DELETE FROM PRODUCTS WHERE ID = ?";
    sqlsrv_query($connis, $sql_delete_prod, $params);

    sqlsrv_close($connis);

    // Redirect pabalik
    header("Location: $menu_page_redirect");
    exit();
} else {
    // Kung tinype lang ang URL o walang POST, ibalik sa listahan
    header("Location: deletemenu.php");
    exit();
}
?>