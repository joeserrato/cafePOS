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

// Gagamit tayo ng MAX(C.FILEPATH) o subquery para makuha lang ang isang image kada product
$sql_select = "SELECT P.ID, P.PRODUCT_NAME, P.PRICE, P.CATEGORY, 
               (SELECT TOP 1 FILEPATH FROM IMG_COFFEE WHERE ID = P.ID ORDER BY DATE_UPLOADED DESC) as FILEPATH
               FROM PRODUCTS P 
               ORDER BY P.ID DESC";
                   
$result_select = sqlsrv_query($connis, $sql_select);

$menu_data = [];
if ($result_select !== false) {
    while ($row = sqlsrv_fetch_array($result_select, SQLSRV_FETCH_ASSOC)) {
        
        // PHP column names sa JavaScript camelCase names
        $menu_data[] = [
            'id' => $row['ID'], 
            'name' => $row['PRODUCT_NAME'],        // JS wants 'name'
            'price' => floatval($row['PRICE']),    // JS wants 'price' (float)
            'category' => $row['CATEGORY'],
            // JS wants 'imagePath' and needs a fallback if FILEPATH is null
            'imagePath' => $row['FILEPATH'] ?? 'icons/placeholder.jpg' 
        ];
    }
} else {
    // kung may error sa query, itago ito sa user
    error_log("SQL Query Error: " . print_r(sqlsrv_errors(), true));
}

sqlsrv_close($connis);

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="bg&icons/logo-icon.png" type="image/png" />
    <title>POS</title>
    <link rel="stylesheet" href="menu.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
</head>

<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            
            <div class="col-lg-2 d-none d-lg-block sidebar vh-100 sticky-top bg-white border-end shadow-sm">
    <div class="p-4 d-flex flex-column h-100">
        <h3 class="fw-bold mb-5 mt-2" style="color: #ff6b35; letter-spacing: -1px;">tuffees</h3>
        
        <nav class="nav flex-column gap-3 text-start">
            <a class="nav-link dashboard-link active rounded-4 p-3 d-flex align-items-center gap-3" href="menu.php">
                <span class="fs-5">🏠</span> 
                <span class="fw-bold">Menu</span>
            </a>
            <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="history.php">
                <span class="fs-5">📋</span> 
                <span>Order History</span>
            </a>
            <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="add_products.html">
                <span class="fs-5">➕</span> 
                <span>Add Products</span>
            </a>
            <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="deletemenu.php">
                <span class="fs-5">✏️</span> 
                <span>Edit/Delete</span>
            </a>
            <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="sales.php">
                <span class="fs-5">📈</span> 
                <span>Sales</span>
            </a>
        </nav>
    </div>
</div>


                <!-- upper -->
                    <div class="col-lg-7 p-4 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="search-container">
                            <input type="text" id="search-input" class="form-control border-0 shadow-sm p-3 rounded-4" 
                                placeholder="Search food" oninput="renderMenu()">
                            
                        </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn border-0 p-0 text-muted">
                            <i class="fs-4"><img src="icons/bell.png" width="25" height="25" alt="Bell"></i>
                        </button>

                        <div class="dropdown">
                            <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-4 shadow-sm px-3" 
                                role="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                                <img src="icons/profile.png" class="rounded-circle" width="35" height="35" alt="User">
                                <span class="fw-bold small text-dark">Groot Newtons</span>
                                <span class="small text-muted"><img src="icons/down.png" width="15" height="15" alt="down"></span>
                            </div>
                            
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2 p-2" aria-labelledby="profileDropdown" style="border-radius: 15px; min-width: 180px;">
                                <li><a class="dropdown-item rounded-3 p-2 mb-1" href="#"><span class="me-2">⚙️</span> Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item rounded-3 p-2 text-danger" href="logout.php"><span class="me-2">📤</span> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold mb-3">Explore Categories</h5>
                <div id="category-area" class="d-flex mb-4 overflow-auto pb-2 gap-3 no-scrollbar">
                </div>



                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark">Available Items</h5>
                </div>
                
                <div id="menu-area" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-4">
                </div>
            </div>

            <div class="col-lg-3 p-4 sticky-top vh-100">
    <div class="card border-0 shadow-sm h-100" style="border-radius: 24px; background: #ffffff; display: flex; flex-direction: column;">
        <div class="card-body p-4 d-flex flex-column h-100">
            <h4 class="fw-bold mb-3" style="color: #2D3436;">Invoice</h4>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label for="order-type" class="form-label small fw-semibold text-muted mb-1">Order</label>
                    <select id="order-type" class="form-select border-0 bg-light rounded-3" onchange="updateOrderDisplay()">
                        <option value="Dine In">📍 Dine In</option>
                        <option value="Take Out">🛍️ Take Out</option>
                    </select>
                </div>
                <div class="col-6">
                    <label for="discount-type" class="form-label small fw-semibold text-muted mb-1">Discount</label>
                    <select id="discount-type" class="form-select border-0 bg-light rounded-3" onchange="updateOrderDisplay()">
                        <option value="None">🏷️ None</option>
                        <option value="Senior">👴 Senior</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="payment-method" class="form-label small fw-semibold text-muted mb-1">Payment</label>
                    <select id="payment-method" class="form-select border-0 bg-light rounded-3" onchange="toggleCashInput()">
                        <option value="Cash">💵 Cash</option>
                        <option value="Online">💳 Online</option>
                    </select>
                </div>
            </div>

            <div id="order-list" class="flex-grow-1 overflow-auto mb-3 pe-2" style="min-height: 100px;">
                </div>

            <div class="mt-auto">
                <div class="p-3 rounded-4 mb-3" style="background-color: #F8F9FA; border: 1px dashed #DEE2E6;">
                    <div class="d-flex justify-content-between mb-1 small text-muted">
                        <span>Sub Total</span>
                        <span id="subtotal" class="fw-bold">₱0.00</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1 small text-danger">
                        <span>Tax (12%)</span>
                        <span id="tax">₱0.00</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small text-success">
                        <span>Discount</span>
                        <span id="discount-amount">₱0.00</span>
                    </div>
                    
                    <span id="taxable-subtotal" class="d-none">₱0.00</span>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold small">Total Payment</span>
                        <h5 id="total-amount" class="fw-bold mb-0" style="color: #ff6b35;">₱0.00</h5>
                    </div>
                </div>

                <div id="cash-input-group" class="mb-2">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded-3">
                        <label class="small fw-bold text-muted mb-0">Cash:</label>
                        <input type="number" id="cash-tendered" class="form-control form-control-sm border-0 bg-transparent text-end fw-bold" style="width: 100px;" placeholder="0.00">
                    </div>
                </div>

                <div id="change-due-output" class="mb-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-muted small">Change:</span>
                    <span id="change-due" class="fw-bold text-primary mb-0">₱0.00</span>
                </div>

                <button class="btn w-100 py-3 fw-bold text-white shadow-sm border-0" style="border-radius: 16px; background-color: #ff6b35;" onclick="processPayment()">
                    Place An Order Now
                </button>

                <button class="btn btn-link btn-sm w-100 text-decoration-none text-muted" onclick="clearOrder()">
                    🗑️ Clear Order
                </button>
            </div>
        </div>
    </div>
</div>


        </div> </div> <div class="modal fade" id="sizeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow rounded-5">
                <div class="modal-body p-4 text-center" id="size-modal-content">
                    </div>
            </div>
        </div>
    </div>


    <div class="modal fade animate__animated animate__fadeInUp" id="sizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 30px;">
            <div class="modal-body p-4" id="size-modal-content">
                </div>
        </div>
    </div>
</div>

    <script>
        const menu = <?php echo json_encode($menu_data, JSON_NUMERIC_CHECK); ?>; 
    </script>
    <script src="menu.js"></script>
    <script>
        if (typeof renderMenu === 'function') {
            renderCategories(); 
            renderMenu(); 
            toggleCashInput(); 
            updateOrderDisplay();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>