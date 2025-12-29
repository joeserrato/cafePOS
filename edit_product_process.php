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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Kunin ang mga variables mula sa modal form
    $productId = $_POST['product_id'];
    $prodName = $_POST['prodName'];
    $price = $_POST['price'];
    $category = $_POST['category'];

    // 1. I-update ang main product details sa PRODUCTS table
    $sql_update_prod = "UPDATE PRODUCTS SET PRODUCT_NAME = ?, PRICE = ?, CATEGORY = ? WHERE ID = ?";
    $params_prod = array($prodName, $price, $category, $productId);
    $stmt_prod = sqlsrv_query($connis, $sql_update_prod, $params_prod);

    if ($stmt_prod === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    // 2. I-check kung may in-upload na bagong image
    if (isset($_FILES['productimg']) && $_FILES['productimg']['error'] == 0) {
        $targetDir = "COFFEE_IMG/"; // Siguraduhin na exist ang folder na ito
        $fileName = basename($_FILES["productimg"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        // Payagan lang ang mga specific formats
        $allowTypes = array('jpg', 'png', 'jpeg');
        if (in_array(strtolower($fileType), $allowTypes)) {
            if (move_uploaded_file($_FILES["productimg"]["tmp_name"], $targetFilePath)) {
                
                // I-update ang FILEPATH sa IMG_COFFEE table
                $sql_update_img = "UPDATE IMG_COFFEE SET FILEPATH = ? WHERE ID = ?";
                $params_img = array($targetFilePath, $productId);
                $stmt_img = sqlsrv_query($connis, $sql_update_img, $params_img);

                if ($stmt_img === false) {
                    die(print_r(sqlsrv_errors(), true));
                }
            }
        }
    }

    // Pagkatapos ng update, bumalik sa deletemenu.php
    sqlsrv_close($connis);
    header("Location: deletemenu.php?status=updated");
    exit();
}
?>