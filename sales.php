<?php
$serverName = "GROOT\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "CAFE",
    "Uid" => "",
    "PWD" => ""
];
$connis = sqlsrv_connect($serverName, $connectionOptions);

if ($connis === false) { 
    die(print_r(sqlsrv_errors(), true)); 
}

// --- DATA PARA SA SUMMARY CARDS ---
$total_today = sqlsrv_fetch_array(sqlsrv_query($connis, "SELECT SUM(TOTAL_AMOUNT) as total FROM RECEIPT WHERE CAST(DATE AS DATE) = CAST(GETDATE() AS DATE)"), SQLSRV_FETCH_ASSOC)['total'] ?? 0;
$total_month = sqlsrv_fetch_array(sqlsrv_query($connis, "SELECT SUM(TOTAL_AMOUNT) as total FROM RECEIPT WHERE MONTH(DATE) = MONTH(GETDATE()) AND YEAR(DATE) = YEAR(GETDATE())"), SQLSRV_FETCH_ASSOC)['total'] ?? 0;

// --- DATA PARA SA PROFIT GRAPH (Last 7 Days) ---
$profit_labels = [];
$profit_values = [];
$q_graph = "SELECT CAST(DATE AS DATE) as d, SUM(TOTAL_AMOUNT) as total FROM RECEIPT 
            WHERE DATE >= DATEADD(day, -7, GETDATE()) GROUP BY CAST(DATE AS DATE) ORDER BY d ASC";
$res_graph = sqlsrv_query($connis, $q_graph);
while($row = sqlsrv_fetch_array($res_graph, SQLSRV_FETCH_ASSOC)) {
    $profit_labels[] = $row['d']->format('M d');
    $profit_values[] = (float)$row['total'];
}

// --- DATA PARA SA TOP PRODUCTS (Best Sellers Placeholder) ---
$top_products = ['Cappuccino', 'Iced Latte', 'Pastry', 'Mocha']; 
$top_sales = [120, 90, 70, 50]; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Analytics - tuffees</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="historystyle.css">
    <style>
        :root {
            --primary-orange: #ff6b35;
            --active-orange: #fff0eb;
        }
        .chart-container { background: white; border-radius: 20px; padding: 20px; border: 1px solid #f0f0f0; }
        .sales-card { border-radius: 20px; border: none; background: white; }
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
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="history.php">
                        <span class="fs-5">📋</span> <span>Order History</span>
                    </a>
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="add_products.html">
                        <span class="fs-5">➕</span> <span>Add Products</span>
                    </a>
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="deletemenu.php">
                        <span class="fs-5">✏️</span> <span>Edit/Delete</span>
                    </a>
                    <a class="nav-link dashboard-link active rounded-4 p-3 d-flex align-items-center gap-3" href="sales.php" style="background: #fff0eb; color: #ff6b35 !important;">
                        <span class="fs-5">📈</span> <span class="fw-bold">Sales</span>
                    </a>
                </nav>
            </div>
        </div>

        <div class="col-lg-10 p-5">
            <h2 class="fw-bold mb-4">Sales Analytics</h2>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card sales-card shadow-sm p-4 border-start border-success border-4">
                        <small class="text-muted fw-bold">PROFIT TODAY</small>
                        <h2 class="fw-bold mb-0 text-success">₱<?php echo number_format($total_today, 2); ?></h2>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card sales-card shadow-sm p-4 border-start border-primary border-4">
                        <small class="text-muted fw-bold">MONTHLY REVENUE</small>
                        <h2 class="fw-bold mb-0 text-primary">₱<?php echo number_format($total_month, 2); ?></h2>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="chart-container shadow-sm h-100">
                        <h5 class="fw-bold mb-4">Profit Trend (Every Day)</h5>
                        <canvas id="profitChart"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-container shadow-sm h-100">
                        <h5 class="fw-bold mb-4">Best Sellers</h5>
                        <canvas id="bestSellerChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// --- PROFIT LINE CHART ---
const ctx1 = document.getElementById('profitChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($profit_labels); ?>,
        datasets: [{
            label: 'Daily Profit',
            data: <?php echo json_encode($profit_values); ?>,
            borderColor: '#ff6b35',
            backgroundColor: 'rgba(255, 107, 53, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

// --- BEST SELLER BAR CHART ---
const ctx2 = document.getElementById('bestSellerChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($top_products); ?>,
        datasets: [{
            label: 'Units Sold',
            data: <?php echo json_encode($top_sales); ?>,
            backgroundColor: '#ff6b35',
            borderRadius: 8
        }]
    },
    options: { indexAxis: 'y', plugins: { legend: { display: false } } }
});
</script>

</body>
</html>