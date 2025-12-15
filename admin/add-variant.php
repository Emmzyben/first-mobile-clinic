<?php
$page_title = "Add Product Variant";
$page_description = "Add size/variant and stock information for a product";
include 'header.php';

$error = '';
$success = '';

// Fetch products
try {
    $products = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.status = 'available'
        ORDER BY p.name
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Products Error: " . $e->getMessage());
    $error = "Error loading products";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? '';
    $size_label = sanitize_input($_POST['size_label'] ?? '');
    $extra_spec = sanitize_input($_POST['extra_spec'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $min_stock_level = intval($_POST['min_stock_level'] ?? 5);
    
    // Validate inputs
    if (empty($product_id) || empty($size_label)) {
        $error = "Product and size label are required.";
    } elseif ($stock < 0 || $min_stock_level < 0) {
        $error = "Stock values cannot be negative.";
    } else {
        try {
            // Check if variant already exists
            $checkStmt = $pdo->prepare("
                SELECT id FROM product_variants 
                WHERE product_id = ? AND size_label = ?
            ");
            $checkStmt->execute([$product_id, $size_label]);
            
            if ($checkStmt->fetch()) {
                $error = "A variant with this size already exists for this product.";
            } else {
                // Insert variant
                $stmt = $pdo->prepare("
                    INSERT INTO product_variants (product_id, size_label, extra_spec, stock, min_stock_level)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$product_id, $size_label, $extra_spec, $stock, $min_stock_level]);
                
                // Log stock history
                $variant_id = $pdo->lastInsertId();
                $historyStmt = $pdo->prepare("
                    INSERT INTO stock_history (variant_id, admin_id, previous_stock, new_stock, change_amount, action_type, notes)
                    VALUES (?, ?, 0, ?, ?, 'add', 'Initial stock added')
                ");
                $historyStmt->execute([$variant_id, $_SESSION['admin_id'], $stock, $stock]);
                
                header("Location: variants.php?success=Variant added successfully");
                exit();
            }
            
        } catch (PDOException $e) {
            error_log("Variant Insert Error: " . $e->getMessage());
            $error = "Error adding variant. Please try again.";
        }
    }
}
?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <form method="POST">
            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-info-circle"></i>
                    Variant Information
                </h6>

                <div class="mb-4">
                    <label class="form-label">
                        Select Product
                        <span class="required">*</span>
                    </label>
                    <select name="product_id" class="form-select" id="productSelect" required>
                        <option value="">Choose a product...</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>"
                                    data-category="<?php echo htmlspecialchars($product['category_name']); ?>"
                                    data-material="<?php echo htmlspecialchars($product['material']); ?>"
                                    <?php echo (isset($_POST['product_id']) && $_POST['product_id'] == $product['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($product['name']); ?> 
                                (<?php echo htmlspecialchars($product['category_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="productInfo" class="mt-2" style="display: none;">
                        <small class="text-muted">
                            <strong>Category:</strong> <span id="infoCategory"></span> | 
                            <strong>Material:</strong> <span id="infoMaterial"></span>
                        </small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Size Label
                            <span class="required">*</span>
                        </label>
                        <input type="text" 
                               name="size_label" 
                               class="form-control" 
                               placeholder="e.g., 44mm, Size 2, 6.5mm x 24mm"
                               value="<?php echo htmlspecialchars($_POST['size_label'] ?? ''); ?>"
                               required>
                        <small class="text-muted">The size or variant identifier</small>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">Extra Specification</label>
                        <input type="text" 
                               name="extra_spec" 
                               class="form-control" 
                               placeholder="e.g., +4, Long, Short"
                               value="<?php echo htmlspecialchars($_POST['extra_spec'] ?? ''); ?>">
                        <small class="text-muted">Optional additional specification</small>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-warehouse"></i>
                    Stock Information
                </h6>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Initial Stock Quantity
                            <span class="required">*</span>
                        </label>
                        <input type="number" 
                               name="stock" 
                               class="form-control" 
                               placeholder="0"
                               value="<?php echo htmlspecialchars($_POST['stock'] ?? '0'); ?>"
                               min="0"
                               required>
                        <small class="text-muted">Current available stock units</small>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Minimum Stock Level
                            <span class="required">*</span>
                        </label>
                        <input type="number" 
                               name="min_stock_level" 
                               class="form-control" 
                               placeholder="5"
                               value="<?php echo htmlspecialchars($_POST['min_stock_level'] ?? '5'); ?>"
                               min="0"
                               required>
                        <small class="text-muted">Alert threshold for low stock</small>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Stock Alert:</strong> You'll receive notifications when stock falls below the minimum level.
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save me-2"></i> Save Variant
                </button>
                <a href="variants.php" class="btn-cancel">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-lightbulb me-2"></i> Guidelines</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Size Label:</strong> Use clear, standardized sizes
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Examples:</strong>
                        <ul class="mt-2 ms-4">
                            <li>44mm, 46mm, 48mm</li>
                            <li>32mm +0, 32mm +4</li>
                            <li>Size 1, Size 2</li>
                        </ul>
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Stock:</strong> Set realistic minimum levels
                    </li>
                    <li>
                        <i class="fas fa-info-circle text-info me-2"></i>
                        <strong>Tip:</strong> Common sizes should have higher min levels
                    </li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="fas fa-plus me-2"></i> Quick Add Product</h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Don't see the product you need?</p>
                <a href="add-product.php" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-plus me-2"></i> Add New Product First
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$extra_scripts = "
<script>
// Show product info when selected
document.getElementById('productSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    if (selected.value) {
        document.getElementById('infoCategory').textContent = selected.dataset.category;
        document.getElementById('infoMaterial').textContent = selected.dataset.material || 'N/A';
        document.getElementById('productInfo').style.display = 'block';
    } else {
        document.getElementById('productInfo').style.display = 'none';
    }
});
</script>
";
include 'footer.php';
?>
