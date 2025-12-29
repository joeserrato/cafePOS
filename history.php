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

// Logic para sa Time Filter - Idinagdag ang 'today'
$filter = isset($_GET['range']) ? $_GET['range'] : 'all';
$dateCondition = "";

if ($filter == 'today') {
    // Kinukuha lahat ng transactions na ang date ay kapareho ng petsa ngayon
    $dateCondition = " WHERE CAST(DATE AS DATE) = CAST(GETDATE() AS DATE)";
} elseif ($filter == '1week') {
    $dateCondition = " WHERE DATE >= DATEADD(day, -7, GETDATE())";
} elseif ($filter == '1month') {
    $dateCondition = " WHERE DATE >= DATEADD(month, -1, GETDATE())";
} elseif ($filter == '1year') {
    $dateCondition = " WHERE DATE >= DATEADD(year, -1, GETDATE())";
}

// Same variable name: $results
$sql = "SELECT * FROM RECEIPT" . $dateCondition . " ORDER BY DATE DESC";
$results = sqlsrv_query($connis, $sql);

if ($results === false) {
    $error_msg = print_r(sqlsrv_errors(), true);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - tuffees</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="historystyle.css">
    <style>
        .filter-btn {
            border-radius: 10px;
            padding: 8px 18px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #f0f0f0;
            background: white;
            color: #636e72;
            transition: 0.3s;
        }
        .filter-btn.active {
            background: #ff6b35 !important;
            color: white !important;
            border-color: #ff6b35;
        }
        .table thead th {
            background: #fdfdfd;
            color: #b2bec3;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 20px;
        }
        .table tbody td {
            padding: 20px;
            border-bottom: 1px solid #f8f9fa;
        }
        .badge-type {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .text-orange { color: #ff6b35 !important; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-2 d-none d-lg-block sidebar vh-100 sticky-top bg-white border-end shadow-sm">
            <div class="p-4 d-flex flex-column h-100">
                <h3 class="fw-bold mb-5 mt-2" style="color: #ff6b35; letter-spacing: -1px;">tuffees</h3>
                <nav class="nav flex-column gap-3 text-start">
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="menu.php">
                        <span class="fs-5">🏠</span> <span>Menu</span>
                    </a>
                    <a class="nav-link dashboard-link active rounded-4 p-3 d-flex align-items-center gap-3" href="history.php" style="background: #fff0eb; color: #ff6b35 !important;">
                        <span class="fs-5">📋</span> <span class="fw-bold">Order History</span>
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

        <div class="col-lg-10 p-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold m-0">Order History</h2>
                <div class="dropdown">
                    <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-4 shadow-sm px-3" role="button" data-bs-toggle="dropdown">
                        <img src="icons/profile.png" class="rounded-circle" width="35" height="35" alt="User">
                        <span class="fw-bold small text-dark">Groot Newtons</span>
                        <span class="small text-muted"><img src="icons/down.png" width="15" height="15" alt="down"></span>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-2">
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4">
                <a href="?range=all" class="filter-btn text-decoration-none <?php echo $filter == 'all' ? 'active' : ''; ?>">All Time</a>
                <a href="?range=today" class="filter-btn text-decoration-none <?php echo $filter == 'today' ? 'active' : ''; ?>">Today</a>
                <a href="?range=1week" class="filter-btn text-decoration-none <?php echo $filter == '1week' ? 'active' : ''; ?>">1 Week</a>
                <a href="?range=1month" class="filter-btn text-decoration-none <?php echo $filter == '1month' ? 'active' : ''; ?>">1 Month</a>
                <a href="?range=1year" class="filter-btn text-decoration-none <?php echo $filter == '1year' ? 'active' : ''; ?>">1 Year</a>
            </div>

            <div class="card history-card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date & Time</th>
                                <th>Type</th>
                                <th>Payment</th>
                                <th>Discount</th>
                                <th class="text-end">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($results !== false && sqlsrv_has_rows($results)) {
                                while ($row = sqlsrv_fetch_array($results, SQLSRV_FETCH_ASSOC)) {
                                    $date = ($row['DATE'] instanceof DateTime) ? $row['DATE']->format('M d, Y | h:i A') : 'No Date';
                                    $typeBadgeStyle = ($row['ORDER_TYPE'] == 'Dine In') ? 'background: #e3f2fd; color: #1976d2;' : 'background: #f3e5f5; color: #7b1fa2;';
                                    
                                    echo "<tr>
                                            <td class='fw-bold text-dark'>#{$row['ID']}</td>
                                            <td class='text-muted small'>{$date}</td>
                                            <td><span class='badge-type' style='{$typeBadgeStyle}'>".strtoupper($row['ORDER_TYPE'])."</span></td>
                                            <td class='text-muted'>{$row['PAYMENT_METHOD']}</td>
                                            <td class='text-muted'>" . ($row['DISCOUNT_TYPE'] ?? 'None') . "</td>
                                            <td class='fw-bold text-orange text-end'>₱" . number_format($row['TOTAL_AMOUNT'], 2) . "</td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6' class='text-center py-5 text-muted'>No transactions recorded for this period.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>