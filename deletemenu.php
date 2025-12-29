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

$sql_select = "SELECT P.ID, P.PRODUCT_NAME, P.PRICE, P.CATEGORY, C.FILEPATH 
               FROM PRODUCTS P 
               LEFT JOIN IMG_COFFEE C ON P.ID = C.ID
               ORDER BY P.ID DESC"; 

$result_select = sqlsrv_query($connis, $sql_select);
$menu_data = [];

if ($result_select !== false) {
    while ($row = sqlsrv_fetch_array($result_select, SQLSRV_FETCH_ASSOC)) {
        $menu_data[] = [
            'id' => $row['ID'], 
            'name' => $row['PRODUCT_NAME'],
            'price' => floatval($row['PRICE']),
            'category' => $row['CATEGORY'],
            'imagePath' => $row['FILEPATH'] ?? 'icons/placeholder.jpg' 
        ];
    }
}
sqlsrv_close($connis);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin: Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="historystyle.css"> 
    <style>
        /* Custom styles aligned to your menu theme */
        :root {
            --primary-orange: #ff6b35;
            --hover-orange: #fffaf8;
            --active-orange: #fff0eb;
        }

        body { background-color: #f8f9fb !important; }

        .product-img-circle {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 12px;
            background: #f1f3f5;
        }

        .table-container {
            background: white;
            border-radius: 25px;
            padding: 25px;
            border: 1px solid #f0f0f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .table thead th {
            background-color: #fdfdfd;
            color: #b2bec3;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            padding: 15px;
            border-bottom: 1px solid #f1f3f5;
        }

        .badge-category {
            background-color: var(--active-orange);
            color: var(--primary-orange);
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 10px;
            font-size: 0.8rem;
        }

        .btn-edit { 
            background-color: #6c5ce7; 
            color: white; 
            border-radius: 10px; 
            font-weight: 600;
            transition: 0.3s;
        }
        
        .btn-edit:hover { 
            background-color: #5b4bc4; 
            color: white; 
            transform: translateY(-2px);
        }

        .btn-orange {
            background-color: var(--primary-orange) !important;
            color: white !important;
            border-radius: 12px !important;
            font-weight: 600;
        }

        .action-icon-btn {
            border: 1px solid #f0f0f0;
            background: white;
            border-radius: 10px;
            padding: 5px 10px;
            transition: 0.2s;
        }

        .action-icon-btn:hover { background: #fff5f5; border-color: #ff7675; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-2 d-none d-lg-block sidebar vh-100 sticky-top bg-white border-end shadow-sm">
            <div class="p-4 d-flex flex-column h-100">
                <h3 class="fw-bold mb-5 mt-2" style="color: #ff6b35; letter-spacing: -1px;">tuffees</h3>
                
                <nav class="nav flex-column gap-3 text-start">
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3 text-decoration-none" href="menu.php">
                        <span class="fs-5">🏠</span> 
                        <span>Menu</span>
                    </a>
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3 text-decoration-none" href="history.php">
                        <span class="fs-5">📋</span> 
                        <span>Order History</span>
                    </a>
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3 text-decoration-none" href="add_products.html">
                        <span class="fs-5">➕</span> 
                        <span>Add Products</span>
                    </a>
                    <a class="nav-link dashboard-link active rounded-4 p-3 d-flex align-items-center gap-3 text-decoration-none" href="deletemenu.php">
                        <span class="fs-5">✏️</span> 
                        <span class="fw-bold">Edit/Delete</span>
                    </a>
                    <a class="nav-link dashboard-link text-muted p-3 d-flex align-items-center gap-3" href="sales.php">
                        <span class="fs-5">📈</span> 
                        <span>Sales</span>
                    </a>
                </nav>
            </div>
        </div>

        <div class="col-lg-10 p-5">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <h2 class="fw-bold m-0">Product Inventory</h2>
                <div class="d-flex gap-2">
                    <a href="add_products.html" class="btn btn-orange px-4 py-2">+ New Product</a>
                    <a href="adminlogs.html" class="btn btn-outline-secondary px-4 py-2 rounded-3 border-0">Back</a>
                </div>
            </div>

            <div class="table-container bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product Details</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($menu_data)): ?>
                                <tr><td colspan="5" class="text-center py-5">No products found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($menu_data as $item): ?>
                                <tr>
                                    <td class="text-muted small">#<?php echo $item['id']; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?php echo $item['imagePath']; ?>" class="product-img-circle shadow-sm">
                                            <div>
                                                <div class="fw-bold text-dark"><?php echo $item['name']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-category"><?php echo $item['category']; ?></span></td>
                                    <td class="fw-bold text-dark">₱<?php echo number_format($item['price'], 2); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-edit px-4 py-2 me-2" 
                                                onclick="openEditModal(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                            Edit
                                        </button>
                                        
                                        <form action="delete_products.php" method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete <?php echo addslashes($item['name']); ?>?');">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="action-icon-btn text-danger">🗑️</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg" style="border-radius: 28px; border:none;">
            <form action="edit_product_process.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header border-0 p-4 pb-0">
                    <h5 class="fw-bold">Update Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 pt-2">
                    <input type="hidden" name="product_id" id="edit_id">
                    
                    <div class="mb-4 text-center">
                        <div class="p-2 border rounded-4 bg-light d-inline-block">
                            <img id="edit_preview" src="" class="rounded-3" style="width: 120px; height: 120px; object-fit: cover;">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Product Name</label>
                        <input type="text" class="form-control bg-light border-0 py-2" name="prodName" id="edit_name" required style="border-radius:12px;">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold text-muted">Price (₱)</label>
                            <input type="number" step="0.01" class="form-control bg-light border-0 py-2" name="price" id="edit_price" required style="border-radius:12px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold text-muted">Category</label>
                            <select class="form-select bg-light border-0 py-2" name="category" id="edit_category" style="border-radius:12px;">
                                <option value="Hot Coffee">Hot Coffee</option>
                                <option value="Iced Drinks">Iced Drinks</option>
                                <option value="Pastries">Pastries</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-muted">New Image (Optional)</label>
                        <input type="file" class="form-control bg-light border-0 py-2" name="productimg" id="productimg" accept=".jpg, .jpeg, .png" style="border-radius:12px;">
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light px-4 py-2 rounded-3 border-0" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-orange px-5 py-2">Update Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openEditModal(item) {
    document.getElementById('edit_id').value = item.id;
    document.getElementById('edit_name').value = item.name;
    document.getElementById('edit_price').value = item.price;
    document.getElementById('edit_category').value = item.category;
    document.getElementById('edit_preview').src = item.imagePath;
    
    var myModal = new bootstrap.Modal(document.getElementById('editModal'));
    myModal.show();
}
</script>
</body>
</html>