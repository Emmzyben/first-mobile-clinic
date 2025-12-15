<?php
$page_title = "Product Details";
$page_description = "View complete product information and variants";
include 'header.php';

// Get product ID
$product_id = $_GET['id'] ?? 0;

if (!is_numeric($product_id) || $product_id <= 0) {
    header("Location: products.php");
    exit();
}

// Fetch product with category
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header("Location: products.php");
        exit();
    }
    
    // Fetch all variants for this product
    $variantsStmt = $pdo->prepare("
        SELECT * FROM product_variants 
        WHERE product_id = ?
        ORDER BY size_label
    ");
    $variantsStmt->execute([$product_id]);
    $variants = $variantsStmt->fetchAll();
    
    // Calculate statistics
    $total_stock = 0;
    $low_stock_count = 0;
    $out_of_stock_count = 0;
    
    foreach ($variants as $v) {
        $total_stock += $v['stock'];
        if ($v['stock'] == 0) $out_of_stock_count++;
        elseif ($v['stock'] < $v['min_stock_level']) $low_stock_count++;
    }
    
} catch (PDOException $e) {
    error_log("Product View Error: " . $e->getMessage());
    header("Location: products.php");
    exit();
}
?>

<style>
    .product-detail-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
    }

    .product-image-large {
        max-width: 100%;
        border-radius: 16px;
        border: 2px solid #e2e8f0;
        margin-bottom: 20px;
    }

    .no-image-large {
        width: 100%;
        height: 400px;
        border-radius: 16px;
        background: linear-gradient(135deg, #f7fafc 0%, #e2e8f0 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        color: #a0aec0;
        margin-bottom: 20px;
    }

    .no-image-large i {
        font-size: 80px;
        margin-bottom: 15px;
    }

    .info-row {
        display: flex;
        padding: 15px 0;
        border-bottom: 1px solid #f7fafc;
    }

    .info-row:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #4a5568;
        width: 150px;
        flex-shrink: 0;
    }

    .info-value {
        color: var(--dark);
        flex-grow: 1;
    }

    .variant-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 15px;
    }

    .variant-card {
        background: white;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        transition: all 0.3s ease;
    }

    .variant-card:hover {
        border-color: var(--primary);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
    }

    .variant-size {
        font-size: 20px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 10px;
    }

    .variant-stock {
        font-size: 28px;
        font-weight: 800;
        margin: 10px 0;
    }

    .variant-stock.healthy {
        color: var(--success);
    }

    .variant-stock.low {
        color: var(--warning);
    }

    .variant-stock.out {
        color: var(--danger);
    }

    .action-buttons-group {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }
</style>

<div class="action-buttons-group">
    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary">
        <i class="fas fa-edit me-2"></i> Edit Product
    </a>
    <a href="add-variant.php" class="btn btn-success">
        <i class="fas fa-plus me-2"></i> Add Variant
    </a>
    <a href="products.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i> Back to Products
    </a>
</div>

<div class="row">
    <div class="col-lg-4">
        <div class="product-detail-card">
            <?php if ($product['image']): ?>
                <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="product-image-large">
            <?php else: ?>
                <div class="no-image-large">
                    <i class="fas fa-image"></i>
                    <p>No Image Available</p>
                </div>
            <?php endif; ?>

            <h3 class="mb-4"><?php echo htmlspecialchars($product['name']); ?></h3>

            <div class="info-row">
                <div class="info-label">Category:</div>
                <div class="info-value">
                    <span class="badge bg-primary"><?php echo htmlspecialchars($product['category_name']); ?></span>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Material:</div>
                <div class="info-value"><?php echo htmlspecialchars($product['material'] ?? 'N/A'); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status-badge status-<?php echo $product['status']; ?>">
                        <?php echo str_replace('_', ' ', ucfirst($product['status'])); ?>
                    </span>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Product ID:</div>
                <div class="info-value">#<?php echo $product['id']; ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Created:</div>
                <div class="info-value"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></div>
            </div>

            <div class="info-row">
                <div class="info-label">Last Updated:</div>
                <div class="info-value"><?php echo date('M d, Y', strtotime($product['updated_at'])); ?></div>
            </div>
        </div>

        <div class="product-detail-card">
            <h5 class="mb-3"><i class="fas fa-chart-bar me-2"></i> Stock Summary</h5>
            <div class="info-row">
                <div class="info-label">Total Variants:</div>
                <div class="info-value"><strong><?php echo count($variants); ?></strong></div>
            </div>
            <div class="info-row">
                <div class="info-label">Total Stock:</div>
                <div class="info-value"><strong><?php echo number_format($total_stock); ?></strong> units</div>
            </div>
            <div class="info-row">
                <div class="info-label">Low Stock:</div>
                <div class="info-value">
                    <span class="badge bg-warning"><?php echo $low_stock_count; ?></span> variant(s)
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Out of Stock:</div>
                <div class="info-value">
                    <span class="badge bg-danger"><?php echo $out_of_stock_count; ?></span> variant(s)
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($product['description']): ?>
            <div class="product-detail-card">
                <h5 class="mb-3"><i class="fas fa-file-alt me-2"></i> Description</h5>
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
        <?php endif; ?>

        <div class="product-detail-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">
                    <i class="fas fa-layer-group me-2"></i> 
                    Product Variants (<?php echo count($variants); ?>)
                </h5>
            </div>

            <?php if (count($variants) > 0): ?>
                <div class="variant-grid">
                    <?php foreach ($variants as $variant): ?>
                        <?php
                        $stock_class = 'healthy';
                        $stock_label = 'In Stock';
                        
                        if ($variant['stock'] == 0) {
                            $stock_class = 'out';
                            $stock_label = 'Out of Stock';
                        } elseif ($variant['stock'] < $variant['min_stock_level']) {
                            $stock_class = 'low';
                            $stock_label = 'Low Stock';
                        }
                        ?>
                        <div class="variant-card">
                            <div class="variant-size">
                                <?php echo htmlspecialchars($variant['size_label']); ?>
                            </div>
                            <?php if ($variant['extra_spec']): ?>
                                <div class="text-muted small mb-2">
                                    <?php echo htmlspecialchars($variant['extra_spec']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="variant-stock <?php echo $stock_class; ?>">
                                <?php echo number_format($variant['stock']); ?>
                            </div>
                            <div class="text-muted small mb-3">
                                units in stock
                            </div>
                            <div class="mb-3">
                                <span class="badge bg-secondary" style="font-size: 11px;">
                                    Min: <?php echo $variant['min_stock_level']; ?>
                                </span>
                                <span class="badge <?php echo $stock_class == 'healthy' ? 'bg-success' : ($stock_class == 'low' ? 'bg-warning' : 'bg-danger'); ?>" style="font-size: 11px;">
                                    <?php echo $stock_label; ?>
                                </span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="edit-variant.php?id=<?php echo $variant['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary flex-grow-1">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="stock.php" 
                                   class="btn btn-sm btn-outline-success flex-grow-1">
                                    <i class="fas fa-warehouse"></i> Stock
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-layer-group text-muted" style="font-size: 64px; opacity: 0.3;"></i>
                    <h4 class="mt-4 text-muted">No Variants Yet</h4>
                    <p class="text-muted">Add sizes and stock information for this product</p>
                    <a href="add-variant.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-2"></i> Add First Variant
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
