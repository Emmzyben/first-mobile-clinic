<?php
$page_title = "Edit Product";
$page_description = "Update product information";
include 'header.php';

$error = '';
$success = '';
$product = null;

// Get product ID
$product_id = $_GET['id'] ?? 0;

if (!is_numeric($product_id) || $product_id <= 0) {
    header("Location: products.php");
    exit();
}

// Fetch categories
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    error_log("Categories Error: " . $e->getMessage());
    $error = "Error loading categories";
}

// Fetch product data
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header("Location: products.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Product Fetch Error: " . $e->getMessage());
    $error = "Error loading product";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $material = sanitize_input($_POST['material'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'available';
    $remove_image = isset($_POST['remove_image']);
    
    // Validate inputs
    if (empty($name) || empty($category_id)) {
        $error = "Product name and category are required.";
    } else {
        try {
            $image_path = $product['image'];
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../img/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    // Delete old image if exists
                    if ($product['image'] && file_exists('../' . $product['image'])) {
                        unlink('../' . $product['image']);
                    }
                    
                    $new_filename = uniqid('product_') . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image_path = 'img/products/' . $new_filename;
                    }
                }
            }
            
            // Handle image removal
            if ($remove_image && $product['image']) {
                if (file_exists('../' . $product['image'])) {
                    unlink('../' . $product['image']);
                }
                $image_path = null;
            }
            
            // Update product
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, category_id = ?, material = ?, description = ?, image = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$name, $category_id, $material, $description, $image_path, $status, $product_id]);
            
            $success = "Product updated successfully!";
            
            // Refresh product data
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
        } catch (PDOException $e) {
            error_log("Product Update Error: " . $e->getMessage());
            $error = "Error updating product. Please try again.";
        }
    }
}
?>

<style>
    .current-image {
        max-width: 300px;
        border-radius: 12px;
        border: 2px solid #e2e8f0;
        margin-bottom: 15px;
    }

    .image-actions {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
    }

    .remove-image-label {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        background: #fed7d7;
        color: #c53030;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .remove-image-label:hover {
        background: #c53030;
        color: white;
    }

    .remove-image-label input {
        cursor: pointer;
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
        <form method="POST" enctype="multipart/form-data">
            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-info-circle"></i>
                    Basic Information
                </h6>

                <div class="mb-4">
                    <label class="form-label">
                        Product Name
                        <span class="required">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           class="form-control" 
                           placeholder="e.g., Uncemented Acetabular Shell"
                           value="<?php echo htmlspecialchars($product['name']); ?>"
                           required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">
                            Category
                            <span class="required">*</span>
                        </label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                        <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label class="form-label">Material</label>
                        <input type="text" 
                               name="material" 
                               class="form-control" 
                               placeholder="e.g., Titanium, COCR"
                               value="<?php echo htmlspecialchars($product['material'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" 
                              class="form-control" 
                              placeholder="Enter product description, features, and specifications..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="available" <?php echo ($product['status'] == 'available') ? 'selected' : ''; ?>>
                            Available
                        </option>
                        <option value="coming_soon" <?php echo ($product['status'] == 'coming_soon') ? 'selected' : ''; ?>>
                            Coming Soon
                        </option>
                        <option value="discontinued" <?php echo ($product['status'] == 'discontinued') ? 'selected' : ''; ?>>
                            Discontinued
                        </option>
                    </select>
                </div>
            </div>

            <div class="form-section">
                <h6 class="form-section-title">
                    <i class="fas fa-image"></i>
                    Product Image
                </h6>

                <?php if ($product['image']): ?>
                    <div class="mb-3">
                        <label class="form-label">Current Image</label>
                        <div>
                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="current-image">
                        </div>
                        <label class="remove-image-label">
                            <input type="checkbox" name="remove_image" value="1">
                            <i class="fas fa-trash"></i>
                            Remove Current Image
                        </label>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">
                        <?php echo $product['image'] ? 'Replace Image' : 'Upload Image'; ?>
                    </label>
                    <div class="image-upload-area" onclick="document.getElementById('imageInput').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p><strong>Click to upload</strong> or drag and drop</p>
                        <p class="text-muted small mt-2">PNG, JPG, WEBP up to 5MB</p>
                    </div>
                    <input type="file" 
                           id="imageInput" 
                           name="image" 
                           accept="image/*" 
                           style="display: none;"
                           onchange="previewImage(this)">
                    
                    <div class="image-preview" id="imagePreview">
                        <img src="" alt="Preview" id="previewImg">
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save me-2"></i> Update Product
                </button>
                <a href="products.php" class="btn-cancel">
                    <i class="fas fa-times me-2"></i> Cancel
                </a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i> Product Info</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <strong>Product ID:</strong><br>
                        #<?php echo $product['id']; ?>
                    </li>
                    <li class="mb-3">
                        <strong>Created:</strong><br>
                        <?php echo date('M d, Y H:i', strtotime($product['created_at'])); ?>
                    </li>
                    <li class="mb-3">
                        <strong>Last Updated:</strong><br>
                        <?php echo date('M d, Y H:i', strtotime($product['updated_at'])); ?>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="fas fa-layer-group me-2"></i> Variants</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $variantStmt = $pdo->prepare("
                        SELECT COUNT(*) as count, SUM(stock) as total_stock 
                        FROM product_variants 
                        WHERE product_id = ?
                    ");
                    $variantStmt->execute([$product_id]);
                    $variantInfo = $variantStmt->fetch();
                ?>
                    <p class="mb-2">
                        <strong><?php echo $variantInfo['count']; ?></strong> variant(s)
                    </p>
                    <p class="mb-3">
                        <strong><?php echo number_format($variantInfo['total_stock'] ?? 0); ?></strong> total units in stock
                    </p>
                    <a href="variants.php" class="btn btn-sm btn-primary w-100">
                        <i class="fas fa-eye me-2"></i> View All Variants
                    </a>
                <?php
                } catch (PDOException $e) {
                    echo '<p class="text-muted">Unable to load variant info</p>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php
$extra_scripts = "
<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
";
include 'footer.php';
?>
