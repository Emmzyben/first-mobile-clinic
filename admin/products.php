<?php
$page_title = "Products Management";
$page_description = "View and manage all orthopedic implant products";
include 'header.php';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        header("Location: products.php?success=Product deleted successfully");
        exit();
    } catch (PDOException $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}

// Fetch all products with category info and variant count
try {
    $products = $pdo->query("
        SELECT p.*, c.name as category_name, 
               COUNT(pv.id) as variant_count,
               SUM(pv.stock) as total_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_variants pv ON p.id = pv.product_id
        GROUP BY p.id
        ORDER BY p.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Products Error: " . $e->getMessage());
    $error = "Error loading products";
}
?>

<style>
    .product-image-thumb {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        object-fit: cover;
        border: 2px solid #e2e8f0;
    }

    .no-image-placeholder {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f7fafc 0%, #e2e8f0 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #a0aec0;
        font-size: 24px;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .btn-action {
        padding: 8px 12px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-view {
        background: rgba(66, 153, 225, 0.1);
        color: var(--info);
    }

    .btn-view:hover {
        background: var(--info);
        color: white;
    }

    .btn-edit {
        background: rgba(237, 137, 54, 0.1);
        color: var(--warning);
    }

    .btn-edit:hover {
        background: var(--warning);
        color: white;
    }

    .btn-delete {
        background: rgba(245, 101, 101, 0.1);
        color: var(--danger);
    }

    .btn-delete:hover {
        background: var(--danger);
        color: white;
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-available {
        background: #c6f6d5;
        color: #2f855a;
    }

    .status-coming_soon {
        background: #feebc8;
        color: #c05621;
    }

    .status-discontinued {
        background: #e2e8f0;
        color: #4a5568;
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
        <h5><i class="fas fa-box me-2"></i> All Products (<?php echo count($products); ?>)</h5>
        <a href="add-product.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add New Product
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (count($products) > 0): ?>
            <div class="table-responsive">
                <table class="table table-modern data-table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Material</th>
                            <th>Variants</th>
                            <th>Total Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong>#<?php echo $product['id']; ?></strong></td>
                                <td>
                                    <?php if ($product['image']): ?>
                                        <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                             class="product-image-thumb">
                                    <?php else: ?>
                                        <div class="no-image-placeholder">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($product['material'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $product['variant_count']; ?> variant(s)
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo number_format($product['total_stock'] ?? 0); ?></strong> units
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo str_replace('_', ' ', $product['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view-product.php?id=<?php echo $product['id']; ?>" 
                                           class="btn-action btn-view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit-product.php?id=<?php echo $product['id']; ?>" 
                                           class="btn-action btn-edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteProduct(<?php echo $product['id']; ?>)" 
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
                <i class="fas fa-box text-muted" style="font-size: 64px; opacity: 0.3;"></i>
                <h4 class="mt-4 text-muted">No products found</h4>
                <p class="text-muted">Start by adding your first product</p>
                <a href="add-product.php" class="btn btn-primary mt-3">
                    <i class="fas fa-plus me-2"></i> Add Product
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$extra_scripts = "
<script>
function deleteProduct(id) {
    confirmDelete('This will also delete all variants associated with this product. This action cannot be undone.')
        .then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'products.php?delete=' + id;
            }
        });
}
</script>
";
include 'footer.php';
?>
