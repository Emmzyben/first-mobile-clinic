<?php
$page_title = "Dashboard";
$page_description = "Overview of inventory and system statistics";
include 'header.php';

// Fetch statistics
try {
    // Total products
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'available'")->fetchColumn();
    
    // Total variants
    $totalVariants = $pdo->query("SELECT COUNT(*) FROM product_variants")->fetchColumn();
    
    // Total stock
    $totalStock = $pdo->query("SELECT SUM(stock) FROM product_variants")->fetchColumn();
    
    // Low stock count (where stock < min_stock_level)
    $lowStock = $pdo->query("SELECT COUNT(*) FROM product_variants WHERE stock < min_stock_level")->fetchColumn();
    
    // Out of stock
    $outOfStock = $pdo->query("SELECT COUNT(*) FROM product_variants WHERE stock = 0")->fetchColumn();
    
    // Categories
    $totalCategories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    
    // Recent low stock items
    $lowStockItems = $pdo->query("
        SELECT pv.*, p.name as product_name, p.material 
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.id
        WHERE pv.stock < pv.min_stock_level
        ORDER BY pv.stock ASC
        LIMIT 10
    ")->fetchAll();
    
    // Stock by category
    $stockByCategory = $pdo->query("
        SELECT c.name, SUM(pv.stock) as total_stock, COUNT(DISTINCT p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        LEFT JOIN product_variants pv ON p.id = pv.product_id
        GROUP BY c.id, c.name
        ORDER BY total_stock DESC
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $error = "Error loading dashboard data";
}
?>

<style>
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        opacity: 0.1;
        border-radius: 50%;
        transform: translate(30%, -30%);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        margin-bottom: 15px;
    }

    .stat-icon.primary {
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        color: var(--primary);
    }

    .stat-icon.success {
        background: rgba(72, 187, 120, 0.1);
        color: var(--success);
    }

    .stat-icon.warning {
        background: rgba(237, 137, 54, 0.1);
        color: var(--warning);
    }

    .stat-icon.danger {
        background: rgba(245, 101, 101, 0.1);
        color: var(--danger);
    }

    .stat-icon.info {
        background: rgba(66, 153, 225, 0.1);
        color: var(--info);
    }

    .stat-value {
        font-size: 32px;
        font-weight: 800;
        color: var(--dark);
        margin: 10px 0 5px 0;
    }

    .stat-label {
        color: #718096;
        font-size: 14px;
        font-weight: 500;
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin: 30px 0;
    }

    .action-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 20px;
        background: white;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        text-decoration: none;
        color: var(--dark);
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .action-btn:hover {
        border-color: var(--primary);
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
        transform: translateY(-2px);
        color: var(--primary);
    }

    .action-btn i {
        font-size: 24px;
    }

    .table-modern {
        background: white;
        border-radius: 12px;
        overflow: hidden;
    }

    .table-modern thead {
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
    }

    .table-modern thead th {
        border: none;
        color: var(--dark);
        font-weight: 700;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 18px 20px;
    }

    .table-modern tbody td {
        padding: 16px 20px;
        border-bottom: 1px solid #f7fafc;
        vertical-align: middle;
    }

    .table-modern tbody tr:hover {
        background: #f7fafc;
    }

    .badge-stock {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .badge-low {
        background: #fed7d7;
        color: #c53030;
    }

    .badge-out {
        background: #e2e8f0;
        color: #4a5568;
    }

    .badge-good {
        background: #c6f6d5;
        color: #2f855a;
    }

    .category-chart {
        padding: 20px;
    }

    .category-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f7fafc;
    }

    .category-item:last-child {
        border-bottom: none;
    }

    .category-name {
        font-weight: 600;
        color: var(--dark);
    }

    .category-stats {
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .category-stat {
        text-align: right;
    }

    .category-stat-value {
        font-size: 18px;
        font-weight: 700;
        color: var(--primary);
    }

    .category-stat-label {
        font-size: 11px;
        color: #718096;
        text-transform: uppercase;
    }
</style>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($_GET['success']); ?>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-value"><?php echo number_format($totalVariants); ?></div>
            <div class="stat-label">Product Variants</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value"><?php echo number_format($lowStock); ?></div>
            <div class="stat-label">Low Stock Alerts</div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-value"><?php echo number_format($outOfStock); ?></div>
            <div class="stat-label">Out of Stock</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="add-product.php" class="action-btn">
        <i class="fas fa-plus-circle"></i>
        <span>Add New Product</span>
    </a>
    <a href="add-variant.php" class="action-btn">
        <i class="fas fa-plus-square"></i>
        <span>Add Variant</span>
    </a>
    <a href="stock.php" class="action-btn">
        <i class="fas fa-warehouse"></i>
        <span>Manage Stock</span>
    </a>
    <a href="reports.php" class="action-btn">
        <i class="fas fa-chart-line"></i>
        <span>View Reports</span>
    </a>
</div>

<div class="row">
    <!-- Low Stock Items -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-exclamation-triangle text-warning me-2"></i> Low Stock Alerts</h5>
                <a href="stock.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($lowStockItems) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-modern mb-0">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Size/Variant</th>
                                    <th>Material</th>
                                    <th>Current Stock</th>
                                    <th>Min Level</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockItems as $item): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($item['size_label']); ?></td>
                                        <td><?php echo htmlspecialchars($item['material']); ?></td>
                                        <td>
                                            <span class="badge-stock <?php echo $item['stock'] == 0 ? 'badge-out' : 'badge-low'; ?>">
                                                <?php echo $item['stock']; ?> units
                                            </span>
                                        </td>
                                        <td><?php echo $item['min_stock_level']; ?></td>
                                        <td>
                                            <?php if ($item['stock'] == 0): ?>
                                                <span class="badge bg-danger">Out of Stock</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Low Stock</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle text-success" style="font-size: 48px;"></i>
                        <p class="mt-3 text-muted">All stock levels are healthy!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Stock by Category -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-chart-pie text-primary me-2"></i> Stock by Category</h5>
            </div>
            <div class="card-body category-chart">
                <?php foreach ($stockByCategory as $cat): ?>
                    <div class="category-item">
                        <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
                        <div class="category-stats">
                            <div class="category-stat">
                                <div class="category-stat-value"><?php echo number_format($cat['product_count']); ?></div>
                                <div class="category-stat-label">Products</div>
                            </div>
                            <div class="category-stat">
                                <div class="category-stat-value"><?php echo number_format($cat['total_stock'] ?? 0); ?></div>
                                <div class="category-stat-label">Stock</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
