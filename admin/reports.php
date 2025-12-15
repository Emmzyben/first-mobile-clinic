<?php
$page_title = "Reports & Analytics";
$page_description = "Inventory reports and statistics";
include 'header.php';

// Fetch statistics
try {
    // Stock value by category
    $stockByCategory = $pdo->query("
        SELECT c.name, 
               SUM(pv.stock) as total_stock,
               COUNT(DISTINCT p.id) as product_count,
               COUNT(pv.id) as variant_count,
               SUM(CASE WHEN pv.stock = 0 THEN 1 ELSE 0 END) as out_of_stock_variants
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        LEFT JOIN product_variants pv ON p.id = pv.product_id
        GROUP BY c.id, c.name
        ORDER BY total_stock DESC
    ")->fetchAll();
    
    // Stock movements this month
    $stockMovements = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            SUM(CASE WHEN change_amount > 0 THEN change_amount ELSE 0 END) as added,
            SUM(CASE WHEN change_amount < 0 THEN ABS(change_amount) ELSE 0 END) as removed
        FROM stock_history
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ")->fetchAll();
    
    // Top low stock items
    $lowStockCount = $pdo->query("
        SELECT COUNT(*) FROM product_variants WHERE stock < min_stock_level
    ")->fetchColumn();
    
    // Total products and variants
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $totalVariants = $pdo->query("SELECT COUNT(*) FROM product_variants")->fetchColumn();
    $totalStock = $pdo->query("SELECT SUM(stock) FROM product_variants")->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Reports Error: " . $e->getMessage());
    $error = "Error loading reports";
}
?>

<style>
    .report-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
    }

    .report-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f7fafc;
    }

    .category-bar {
        margin-bottom: 20px;
    }

    .category-bar-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    .category-bar-fill {
        height: 40px;
        background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 8px;
        display: flex;
        align-items: center;
        padding: 0 15px;
        color: white;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .category-bar-fill:hover {
        transform: scaleY(1.1);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .movement-table {
        font-size: 14px;
    }

    .movement-table td {
        padding: 12px 8px;
    }

    .export-btn {
        margin-left: 10px;
        padding: 8px 16px;
        background: #e2e8f0;
        border: none;
        border-radius: 8px;
        color: var(--dark);
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .export-btn:hover {
        background: var(--primary);
        color: white;
    }
</style>

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
            <div class="stat-label">Total Products</div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-value"><?php echo number_format($totalVariants); ?></div>
            <div class="stat-label">Product Variants</div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-warehouse"></i>
            </div>
            <div class="stat-value"><?php echo number_format($totalStock); ?></div>
            <div class="stat-label">Total Stock Units</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="report-card">
            <h6 class="report-title">
                <i class="fas fa-chart-bar me-2"></i>
                Stock Distribution by Category
            </h6>
            
            <?php 
            $maxStock = max(array_column($stockByCategory, 'total_stock'));
            foreach ($stockByCategory as $cat): 
                $percentage = $maxStock > 0 ? ($cat['total_stock'] / $maxStock) * 100 : 0;
            ?>
                <div class="category-bar">
                    <div class="category-bar-header">
                        <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                        <span><?php echo number_format($cat['total_stock']); ?> units</span>
                    </div>
                    <div class="category-bar-fill" style="width: <?php echo $percentage; ?>%">
                        <?php echo $cat['product_count']; ?> products, <?php echo $cat['variant_count']; ?> variants
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="report-card">
            <h6 class="report-title">
                <i class="fas fa-download me-2"></i>
                Export Reports
            </h6>
            
            <div class="d-grid gap-2">
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print me-2"></i> Print Report
                </button>
                <a href="export-stock.php" class="btn btn-outline-primary">
                    <i class="fas fa-file-excel me-2"></i> Export to CSV
                </a>
            </div>

            <hr class="my-4">

            <h6 class="mb-3">Quick Stats</h6>
            <ul class="list-unstyled">
                <li class="mb-2">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    <strong><?php echo $lowStockCount; ?></strong> Low Stock Alerts
                </li>
                <li class="mb-2">
                    <i class="fas fa-tags text-info me-2"></i>
                    <strong><?php echo count($stockByCategory); ?></strong> Categories
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="report-card">
    <h6 class="report-title">
        <i class="fas fa-exchange-alt me-2"></i>
        Stock Movements (Last 30 Days)
    </h6>
    
    <div class="table-responsive">
        <table class="table table-modern movement-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Stock Added</th>
                    <th>Stock Removed</th>
                    <th>Net Change</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stockMovements as $movement): ?>
                    <?php $netChange = $movement['added'] - $movement['removed']; ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($movement['date'])); ?></td>
                        <td class="text-success">+<?php echo number_format($movement['added']); ?></td>
                        <td class="text-danger">-<?php echo number_format($movement['removed']); ?></td>
                        <td>
                            <strong class="<?php echo $netChange >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $netChange >= 0 ? '+' : ''; ?><?php echo number_format($netChange); ?>
                            </strong>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>
