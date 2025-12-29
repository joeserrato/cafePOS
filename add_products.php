<?php

$serverName = "GROOT\\SQLEXPRESS";

$connectionOptions = [
    "Database" => "CAFE",
    "Uid" => "",
    "PWD" => ""
];

$connis = sqlsrv_connect($serverName, $connectionOptions);

if ($connis == false) {
    die(print_r(sqlsrv_errors(), true));
}

// FIX: I-check muna kung ang request ay nanggaling sa pag-click ng "Add Product" button
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $productName = $_POST['prodName'];
    $category = $_POST['category'];
    $price = $_POST['price'];

    $sql = "INSERT INTO PRODUCTS (PRODUCT_NAME, CATEGORY, PRICE)
            VALUES ('$productName', '$category', '$price')";

    $result = sqlsrv_query($connis, $sql);

    // FIX: Mas safe na gamitin ang SCOPE_IDENTITY() para makuha ang ID na kaka-insert lang
    $getid = "SELECT SCOPE_IDENTITY() AS ID";
    $resultgetid = sqlsrv_query($connis, $getid);
    $arraypics = sqlsrv_fetch_array($resultgetid, SQLSRV_FETCH_ASSOC);
    $idnum = $arraypics['ID']; 

    $destination = "COFFEE_IMG/";
    
    // Siguraduhin na may laman ang productimg para hindi mag-error
    if (isset($_FILES['productimg']) && $_FILES['productimg']['error'] == 0) {
        $picsname = basename($_FILES['productimg']['name']);
        $targetfilepath = $destination.$picsname;
        $allowtypes = array('jpg', 'png', 'jpeg');
        $checkfiletype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

        if(in_array(strtolower($checkfiletype), $allowtypes)){
            $finalpics = move_uploaded_file($_FILES['productimg']['tmp_name'], $targetfilepath);
            if($finalpics == true){
                // BURAHIN MUNA ang dating record ng image para sa ID na ito para iwas duplicate
                $sql_delete_old = "DELETE FROM IMG_COFFEE WHERE ID = '$idnum'";
                sqlsrv_query($connis, $sql_delete_old);

                // Saka i-insert ang bagong image
                $sqlpics = "INSERT INTO IMG_COFFEE ([FILENAME],[FILEPATH],[DATE_UPLOADED],[ID])
                            VALUES ('$picsname', '$targetfilepath', GETDATE(),'$idnum')";
                $resultsqlpics = sqlsrv_query($connis, $sqlpics);   
                if ($resultsqlpics) {
                    header('location: menu.php'); // Ibalik sa menu pagkatapos
                    exit();
                } else {
                    echo 'Insert Error sa Images';
                    print_r(sqlsrv_errors(),true);
                } 
            }
        }
    }
} else {
    // Kung tinype lang ang URL sa browser nang walang form submit, ibalik sa dashboard
    header('location: add_products.html');
    exit();
}
?>