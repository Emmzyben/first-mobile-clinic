<?php
$page_title = "Stock Management";
$page_description = "Manage inventory stock levels and track changes";
include 'header.php';

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $variant_id = $_POST['variant_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $amount = intval($_POST['amount'] ?? 0);
    $notes = sanitize_input($_POST['notes'] ?? '');
    
    if (empty($variant_id) || empty($action) || $amount <= 0) {
        $error = "Please provide valid stock update information.";
    } else {
        try {
            // Get current stock
            $stmt = $pdo->prepare("SELECT stock FROM product_variants WHERE id = ?");
            $stmt->execute([$variant_id]);
            $current_stock = $stmt->fetchColumn();
            
            $new_stock = $current_stock;
            $change_amount = 0;
            
            switch ($action) {
                case 'add':
                    $new_stock = $current_stock + $amount;
                    $change_amount = $amount;
                    break;
                case 'remove':
                    $new_stock = max(0, $current_stock - $amount);
                    $change_amount = -$amount;
                    break;
                case 'adjust':
                    $new_stock = $amount;
                    $change_amount = $amount - $current_stock;
                    break;
            }
            
            // Update stock
            $updateStmt = $pdo->prepare("UPDATE product_variants SET stock = ? WHERE id = ?");
            $updateStmt->execute([$new_stock, $variant_id]);
            
            // Log history
            $historyStmt = $pdo->prepare("
                INSERT INTO stock_history (variant_id, admin_id, previous_stock, new_stock, change_amount, action_type, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $historyStmt->execute([$variant_id, $_SESSION['admin_id'], $current_stock, $new_stock, $change_amount, $action, $notes]);
            
            $success = "Stock updated successfully!";
            
        } catch (PDOException $e) {
            error_log("Stock Update Error: " . $e->getMessage());
            $error = "Error updating stock. Please try again.";
        }
    }
}

// Fetch all variants with stock
try {
    $variants = $pdo->query("
        SELECT pv.*, p.name as product_name, p.material, c.name as category_name
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        ORDER BY pv.stock ASC, p.name
    ")->fetchAll();
    
    // Recent stock history
    $history = $pdo->query("
        SELECT sh.*, pv.size_label, p.name as product_name, au.full_name as admin_name
        FROM stock_history sh
        JOIN product_variants pv ON sh.variant_id = pv.id
        JOIN products p ON pv.product_id = p.id
        JOIN admin_users au ON sh.admin_id = au.id
        ORDER BY sh.created_at DESC
        LIMIT 20
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Stock Error: " . $e->getMessage());
    $error = "Error loading stock data";
}
?>

<style>
    .stock-quick-update {
        padding: 4px 8px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .stock-quick-update.btn-add {
        background: rgba(72, 187, 120, 0.1);
        color: var(--success);
    }

    .stock-quick-update.btn-add:hover {
        background: var(--success);
        color: white;
    }

    .stock-quick-update.btn-remove {
        background: rgba(245, 101, 101, 0.1);
        color: var(--danger);
    }

    .stock-quick-update.btn-remove:hover {
        background: var(--danger);
        color: white;
    }

    .history-timeline {
        position: relative;
        padding-left: 30px;
    }

    .history-item {
        position: relative;
        padding: 15px;
        margin-bottom: 15px;
        background: white;
        border-radius: 12px;
        border-left: 3px solid #e2e8f0;
    }

    .history-item::before {
        content: '';
        position: absolute;
        left: -18px;
        top: 20px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--primary);
        border: 3px solid white;
        box-shadow: 0 0 0 2px #e2e8f0;
    }

    .history-item.add::before {
        background: var(--success);
    }

    .history-item.remove::before {
        background: var(--danger);
    }

    .change-badge {
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
    }

    .change-positive {
        background: #c6f6d5;
        color: #2f855a;
    }

    .change-negative {
        background: #fed7d7;
        color: #c53030;
    }
</style>

<?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-warehouse me-2"></i> Current Stock Levels</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern data-table mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Size</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Min Level</th>
                                <th>Status</th>
                                <th>Quick Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($variants as $variant): ?>
                                <?php
                                $stock_status = 'good';
                                $stock_class = 'stock-good';
                                
                                if ($variant['stock'] == 0) {
                                    $stock_status = 'Out of Stock';
                                    $stock_class = 'stock-out';
                                } elseif ($variant['stock'] < $variant['min_stock_level']) {
                                    $stock_status = 'Low Stock';
                                    $stock_class = 'stock-low';
                                } else {
                                    $stock_status = 'Healthy';
                                }
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($variant['product_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($variant['size_label']); ?></td>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($variant['category_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="font-size: 16px;">
                                            <?php echo number_format($variant['stock']); ?>
                                        </strong>
                                    </td>
                                    <td><?php echo $variant['min_stock_level']; ?></td>
                                    <td>
                                        <span class="<?php echo $stock_class; ?>"></span>
                                        <?php echo $stock_status; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button onclick="openStockModal(<?php echo $variant['id']; ?>, '<?php echo htmlspecialchars($variant['product_name']); ?>', '<?php echo htmlspecialchars($variant['size_label']); ?>', <?php echo $variant['stock']; ?>, 'add')" 
                                                    class="stock-quick-update btn-add">
                                                <i class="fas fa-plus"></i> Add
                                            </button>
                                            <button onclick="openStockModal(<?php echo $variant['id']; ?>, '<?php echo htmlspecialchars($variant['product_name']); ?>', '<?php echo htmlspecialchars($variant['size_label']); ?>', <?php echo $variant['stock']; ?>, 'remove')" 
                                                    class="stock-quick-update btn-remove">
                                                <i class="fas fa-minus"></i> Remove
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-history me-2"></i> Recent Changes</h5>
            </div>
            <div class="card-body">
                <div class="history-timeline">
                    <?php foreach (array_slice($history, 0, 10) as $record): ?>
                        <div class="history-item <?php echo $record['action_type']; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong><?php echo htmlspecialchars($record['product_name']); ?></strong>
                                    <span class="text-muted small"> - <?php echo htmlspecialchars($record['size_label']); ?></span>
                                </div>
                                <span class="change-badge <?php echo $record['change_amount'] >= 0 ? 'change-positive' : 'change-negative'; ?>">
                                    <?php echo $record['change_amount'] >= 0 ? '+' : ''; ?><?php echo $record['change_amount']; ?>
                                </span>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($record['admin_name']); ?>
                                <br>
                                <i class="fas fa-clock me-1"></i> <?php echo date('M d, Y H:i', strtotime($record['created_at'])); ?>
                                <?php if ($record['notes']): ?>
                                    <br>
                                    <i class="fas fa-comment me-1"></i> <?php echo htmlspecialchars($record['notes']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stock Update Modal -->
<div id="stockModal" class="modal">
    <div class="modal-content">
        <button class="btn-close-modal" onclick="closeStockModal()">×</button>
        <div class="modal-header">
            <h5 id="modalTitle">
                <i class="fas fa-edit text-primary"></i>
                Update Stock
            </h5>
        </div>
        <form method="POST">
            <input type="hidden" name="variant_id" id="variantId">
            <input type="hidden" name="action" id="actionType">
            
            <div class="mb-3">
                <label class="form-label">Product & Size</label>
                <input type="text" id="productInfo" class="form-control" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Current Stock</label>
                <input type="text" id="currentStock" class="form-control" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Amount <span class="required">*</span></label>
                <input type="number" name="amount" id="amount" class="form-control" min="1" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes about this stock change"></textarea>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" name="update_stock" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-save me-2"></i> Update Stock
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeStockModal()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$extra_scripts = "
<script>
function openStockModal(variantId, productName, size, currentStock, action) {
    document.getElementById('variantId').value = variantId;
    document.getElementById('actionType').value = action;
    document.getElementById('productInfo').value = productName + ' - ' + size;
    document.getElementById('currentStock').value = currentStock + ' units';
    document.getElementById('amount').value = '';
    
    const actionText = action.charAt(0).toUpperCase() + action.slice(1);
    document.getElementById('modalTitle').innerHTML = '<i class=\"fas fa-edit text-primary\"></i> ' + actionText + ' Stock';
    
    document.getElementById('stockModal').classList.add('show');
}

function closeStockModal() {
    document.getElementById('stockModal').classList.remove('show');
}

document.getElementById('stockModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStockModal();
    }
});
</script>
";
include 'footer.php';
?>
