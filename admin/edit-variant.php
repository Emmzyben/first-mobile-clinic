<?php
$page_title = "Edit Product Variant";
$page_description = "Update variant size and stock information";
include 'header.php';

$error = '';
$success = '';
$variant = null;

// Get variant ID
$variant_id = $_GET['id'] ?? 0;

if (!is_numeric($variant_id) || $variant_id <= 0) {
    header("Location: variants.php");
    exit();
}

// Fetch variant data with product info
try {
    $stmt = $pdo->prepare("
        SELECT pv.*, p.name as product_name, p.material, c.name as category_name
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE pv.id = ?
    ");
    $stmt->execute([$variant_id]);
    $variant = $stmt->fetch();
    
    if (!$variant) {
        header("Location: variants.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Variant Fetch Error: " . $e->getMessage());
    $error = "Error loading variant";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $size_label = sanitize_input($_POST['size_label'] ?? '');
    $extra_spec = sanitize_input($_POST['extra_spec'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $min_stock_level = intval($_POST['min_stock_level'] ?? 5);
    $update_notes = sanitize_input($_POST['update_notes'] ?? '');
    
    // Validate inputs
    if (empty($size_label)) {
        $error = "Size label is required.";
    } elseif ($stock < 0 || $min_stock_level < 0) {
        $error = "Stock values cannot be negative.";
    } else {
        try {
            // Check if size already exists for this product (excluding current variant)
            $checkStmt = $pdo->prepare("
                SELECT id FROM product_variants 
                WHERE product_id = ? AND size_label = ? AND id != ?
            ");
            $checkStmt->execute([$variant['product_id'], $size_label, $variant_id]);
            
            if ($checkStmt->fetch()) {
                $error = "A variant with this size already exists for this product.";
            } else {
                // Check if stock changed
                $stock_changed = ($stock != $variant['stock']);
                $old_stock = $variant['stock'];
                
                // Update variant
                $stmt = $pdo->prepare("
                    UPDATE product_variants 
                    SET size_label = ?, extra_spec = ?, stock = ?, min_stock_level = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$size_label, $extra_spec, $stock, $min_stock_level, $variant_id]);
                
                // Log stock change if stock was modified
                if ($stock_changed) {
                    $change_amount = $stock - $old_stock;
                    $action_type = 'adjust';
                    
                    $historyStmt = $pdo->prepare("
                        INSERT INTO stock_history (variant_id, admin_id, previous_stock, new_stock, change_amount, action_type, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $notes = "Stock adjusted via edit. " . ($update_notes ? $update_notes : "Updated from $old_stock to $stock units.");
                    $historyStmt->execute([$variant_id, $_SESSION['admin_id'], $old_stock, $stock, $change_amount, $action_type, $notes]);
                }
                
                $success = "Variant updated successfully!";
                
                // Refresh variant data
                $stmt = $pdo->prepare("
                    SELECT pv.*, p.name as product_name, p.material, c.name as category_name
                    FROM product_variants pv
                    JOIN products p ON pv.product_id = p.id
                    JOIN categories c ON p.category_id = c.id
                    WHERE pv.id = ?
                ");
                $stmt->execute([$variant_id]);
                $variant = $stmt->fetch();
            }
            
        } catch (PDOException $e) {
            error_log("Variant Update Error: " . $e->getMessage());
            $error = "Error updating variant. Please try again.";
        }
    }
}

// Fetch stock history for this variant
try {
    $historyStmt = $pdo->prepare("
        SELECT sh.*, au.full_name as admin_name
        FROM stock_history sh
        JOIN admin_users au ON sh.admin_id = au.id
        WHERE sh.variant_id = ?
        ORDER BY sh.created_at DESC
        LIMIT 10
    ");
    $historyStmt->execute([$variant_id]);
    $history = $historyStmt->fetchAll();
} catch (PDOException $e) {
    $history = [];
}
?>

<style>
    .stock-status-indicator {
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stock-status-indicator.healthy {
        background: #c6f6d5;
        color: #2f855a;
        border-left: 4px solid #48bb78;
    }

    .stock-status-indicator.low {
        background: #feebc8;
        color: #c05621;
        border-left: 4px solid #ed8936;
    }

    .stock-status-indicator.out {
        background: #fed7d7;
        color: #c53030;
        border-left: 4px solid #f56565;
    }

    .stock-status-indicator i {
        font-size: 32px;
    }

    .history-mini {
        max-height: 400px;
        overflow-y: auto;
    }

    .history-mini-item {
        padding: 12px;
        background: #f7fafc;
        border-radius: 8px;
        margin-bottom: 10px;
        border-left: 3px solid #e2e8f0;
    }

    .history-mini-item.add {
        border-left-color: var(--success);
    }

    .history-mini-item.remove {
        border-left-color: var(--danger);
    }

    .history-mini-item.adjust {
        border-left-color: var(--info);
    }
</style>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <?php
        // Determine stock status
        $stock_status = 'healthy';
        $stock_message = 'Stock level is healthy';
        $stock_icon = 'fa-check-circle';
        
        if ($variant['stock'] == 0) {
            $stock_status = 'out';
            $stock_message = 'Out of Stock! Restock immediately.';
            $stock_icon = 'fa-times-circle';
        } elseif ($variant['stock'] < $variant['min_stock_level']) {
            $stock_status = 'low';
            $stock_message = 'Low Stock! Consider restocking soon.';
            $stock_icon = 'fa-exclamation-triangle';
        }
        ?>
        
        <div class="stock-status-indicator <?php echo $stock_status; ?>">
            <i class="fas <?php echo $stock_icon; ?>"></i>
            <div>
                <strong><?php echo $stock_message; ?></strong>
                <div class="small mt-1">
                    Current: <strong><?php echo $variant['stock']; ?></strong> units | 
                    Minimum: <strong><?php echo $variant['min_stock_level']; ?></strong> units
                </div>
            </div>
        </div>

        <form method="POST">
            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-box"></i>
                    Product Information
                </h6>

                <div class="mb-3">
                    <label class="form-label">Product</label>
                    <input type="text" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($variant['product_name']); ?> (<?php echo htmlspecialchars($variant['category_name']); ?>)"
                           readonly>
                    <small class="text-muted">Material: <?php echo htmlspecialchars($variant['material'] ?? 'N/A'); ?></small>
                </div>
            </div>

            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-info-circle"></i>
                    Variant Information
                </h6>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Size Label
                            <span class="required">*</span>
                        </label>
                        <input type="text" 
                               name="size_label" 
                               class="form-control" 
                               placeholder="e.g., 44mm, Size 2"
                               value="<?php echo htmlspecialchars($variant['size_label']); ?>"
                               required>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">Extra Specification</label>
                        <input type="text" 
                               name="extra_spec" 
                               class="form-control" 
                               placeholder="e.g., +4, Long"
                               value="<?php echo htmlspecialchars($variant['extra_spec'] ?? ''); ?>">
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
                            Current Stock
                            <span class="required">*</span>
                        </label>
                        <input type="number" 
                               name="stock" 
                               class="form-control" 
                               value="<?php echo $variant['stock']; ?>"
                               min="0"
                               required>
                        <small class="text-muted">Current: <?php echo $variant['stock']; ?> units</small>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Minimum Stock Level
                            <span class="required">*</span>
                        </label>
                        <input type="number" 
                               name="min_stock_level" 
                               class="form-control" 
                               value="<?php echo $variant['min_stock_level']; ?>"
                               min="0"
                               required>
                        <small class="text-muted">Alert threshold</small>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Update Notes</label>
                    <textarea name="update_notes" 
                              class="form-control" 
                              rows="2"
                              placeholder="Optional: Reason for changes or notes about the update"></textarea>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> If you change the stock quantity, it will be logged in the stock history.
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save me-2"></i> Update Variant
                </button>
                <a href="variants.php" class="btn-cancel">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
                <a href="stock.php" class="btn btn-outline-primary">
                    <i class="fas fa-warehouse me-2"></i> Go to Stock Management
                </a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i> Variant Info</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <strong>Variant ID:</strong><br>
                        #<?php echo $variant['id']; ?>
                    </li>
                    <li class="mb-3">
                        <strong>Created:</strong><br>
                        <?php echo date('M d, Y H:i', strtotime($variant['created_at'])); ?>
                    </li>
                    <li class="mb-3">
                        <strong>Last Updated:</strong><br>
                        <?php echo date('M d, Y H:i', strtotime($variant['updated_at'])); ?>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="fas fa-history me-2"></i> Recent Changes</h5>
            </div>
            <div class="card-body p-2">
                <?php if (count($history) > 0): ?>
                    <div class="history-mini">
                        <?php foreach ($history as $record): ?>
                            <div class="history-mini-item <?php echo $record['action_type']; ?>">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong style="font-size: 13px;">
                                        <?php echo ucfirst($record['action_type']); ?>
                                    </strong>
                                    <span class="badge <?php echo $record['change_amount'] >= 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $record['change_amount'] >= 0 ? '+' : ''; ?><?php echo $record['change_amount']; ?>
                                    </span>
                                </div>
                                <div class="small text-muted">
                                    <?php echo $record['previous_stock']; ?> → <?php echo $record['new_stock']; ?> units
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($record['admin_name']); ?>
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-clock"></i> <?php echo date('M d, H:i', strtotime($record['created_at'])); ?>
                                </div>
                                <?php if ($record['notes']): ?>
                                    <div class="small text-muted mt-1">
                                        <i class="fas fa-comment"></i> <?php echo htmlspecialchars($record['notes']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center small mb-0">No history available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
