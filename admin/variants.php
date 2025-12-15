<?php
$page_title = "Product Variants";
$page_description = "Manage product sizes and stock levels";
include 'header.php';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM product_variants WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        header("Location: variants.php?success=Variant deleted successfully");
        exit();
    } catch (PDOException $e) {
        $error = "Error deleting variant: " . $e->getMessage();
    }
}

// Fetch all variants with product info
try {
    $variants = $pdo->query("
        SELECT pv.*, p.name as product_name, p.material, c.name as category_name
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        ORDER BY p.name, pv.size_label
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Variants Error: " . $e->getMessage());
    $error = "Error loading variants";
}
?>

<style>
    .stock-indicator {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 8px;
    }

    .stock-good {
        background: var(--success);
    }

    .stock-low {
        background: var(--warning);
    }

    .stock-out {
        background: var(--danger);
    }

    .variant-size {
        font-weight: 700;
        color: var(--dark);
        font-size: 15px;
    }
</style>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($_GET['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5><i class="fas fa-layer-group me-2"></i> All Product Variants (<?php echo count($variants); ?>)</h5>
        <a href="add-variant.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add New Variant
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (count($variants) > 0): ?>
            <div class="table-responsive">
                <table class="table table-modern data-table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Material</th>
                            <th>Size/Variant</th>
                            <th>Extra Spec</th>
                            <th>Current Stock</th>
                            <th>Min Level</th>
                            <th>Stock Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($variants as $variant): ?>
                            <?php
                            $stock_status = 'good';
                            $stock_text = 'Healthy';
                            $stock_class = 'stock-good';
                            
                            if ($variant['stock'] == 0) {
                                $stock_status = 'out';
                                $stock_text = 'Out of Stock';
                                $stock_class = 'stock-out';
                            } elseif ($variant['stock'] < $variant['min_stock_level']) {
                                $stock_status = 'low';
                                $stock_text = 'Low Stock';
                                $stock_class = 'stock-low';
                            }
                            ?>
                            <tr>
                                <td><strong>#<?php echo $variant['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($variant['product_name']); ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo htmlspecialchars($variant['category_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($variant['material'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="variant-size">
                                        <?php echo htmlspecialchars($variant['size_label']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($variant['extra_spec'] ?? '-'); ?></td>
                                <td>
                                    <strong style="font-size: 16px;">
                                        <?php echo number_format($variant['stock']); ?>
                                    </strong> units
                                </td>
                                <td><?php echo $variant['min_stock_level']; ?></td>
                                <td>
                                    <span class="<?php echo $stock_class; ?>"></span>
                                    <?php echo $stock_text; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-variant.php?id=<?php echo $variant['id']; ?>" 
                                           class="btn-action btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteVariant(<?php echo $variant['id']; ?>)" 
                                                class="btn-action btn-delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-layer-group text-muted" style="font-size: 64px; opacity: 0.3;"></i>
                <h4 class="mt-4 text-muted">No variants found</h4>
                <p class="text-muted">Add product variants to manage stock levels</p>
                <a href="add-variant.php" class="btn btn-primary mt-3">
                    <i class="fas fa-plus me-2"></i> Add Variant
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$extra_scripts = "
<script>
function deleteVariant(id) {
    confirmDelete('This will permanently delete this variant and its stock history.')
        .then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'variants.php?delete=' + id;
            }
        });
}
</script>
";
include 'footer.php';
?>
