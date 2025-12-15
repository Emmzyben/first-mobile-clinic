<?php
$page_title = "Add New Product";
$page_description = "Add a new orthopedic implant product to inventory";
include 'header.php';

$error = '';
$success = '';

// Fetch categories
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    error_log("Categories Error: " . $e->getMessage());
    $error = "Error loading categories";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $material = sanitize_input($_POST['material'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'available';
    
    // Validate inputs
    if (empty($name) || empty($category_id)) {
        $error = "Product name and category are required.";
    } else {
        try {
            // Handle image upload
            $image_path = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../img/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $new_filename = uniqid('product_') . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $image_path = 'img/products/' . $new_filename;
                    }
                }
            }
            
            // Insert product
            $stmt = $pdo->prepare("
                INSERT INTO products (name, category_id, material, description, image, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $category_id, $material, $description, $image_path, $status]);
            
            $product_id = $pdo->lastInsertId();
            
            header("Location: products.php?success=Product added successfully");
            exit();
            
        } catch (PDOException $e) {
            error_log("Product Insert Error: " . $e->getMessage());
            $error = "Error adding product. Please try again.";
        }
    }
}
?>

<style>
    .form-section {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        margin-bottom: 30px;
    }

    .form-section-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f7fafc;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .form-section-title i {
        color: var(--primary);
    }

    .form-label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-label .required {
        color: var(--danger);
        margin-left: 4px;
    }

    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        font-size: 15px;
        transition: all 0.3s ease;
        background: #f7fafc;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        background: white;
    }

    textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }

    .image-upload-area {
        border: 2px dashed #e2e8f0;
        border-radius: 12px;
        padding: 40px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #f7fafc;
    }

    .image-upload-area:hover {
        border-color: var(--primary);
        background: rgba(102, 126, 234, 0.05);
    }

    .image-upload-area i {
        font-size: 48px;
        color: #a0aec0;
        margin-bottom: 15px;
    }

    .image-upload-area p {
        margin: 0;
        color: #718096;
        font-size: 14px;
    }

    .image-preview {
        margin-top: 15px;
        display: none;
    }

    .image-preview img {
        max-width: 100%;
        max-height: 300px;
        border-radius: 12px;
        border: 2px solid #e2e8f0;
    }

    .btn-submit {
        padding: 14px 32px;
        font-weight: 600;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border: none;
        color: white;
        transition: all 0.3s ease;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }

    .btn-cancel {
        padding: 14px 32px;
        font-weight: 600;
        border-radius: 10px;
        background: #e2e8f0;
        border: none;
        color: var(--dark);
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s ease;
    }

    .btn-cancel:hover {
        background: #cbd5e0;
    }
</style>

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
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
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
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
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
                               value="<?php echo htmlspecialchars($_POST['material'] ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Description</label>
                    <textarea name="description" 
                              class="form-control" 
                              placeholder="Enter product description, features, and specifications..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="available" <?php echo (!isset($_POST['status']) || $_POST['status'] == 'available') ? 'selected' : ''; ?>>
                            Available
                        </option>
                        <option value="coming_soon" <?php echo (isset($_POST['status']) && $_POST['status'] == 'coming_soon') ? 'selected' : ''; ?>>
                            Coming Soon
                        </option>
                        <option value="discontinued" <?php echo (isset($_POST['status']) && $_POST['status'] == 'discontinued') ? 'selected' : ''; ?>>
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

            <div class="d-flex gap-3">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save me-2"></i> Save Product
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
                <h5><i class="fas fa-info-circle me-2"></i> Quick Tips</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Product Name:</strong> Use clear, descriptive names
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Category:</strong> Helps organize and filter products
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Material:</strong> Specify implant material type
                    </li>
                    <li class="mb-3">
                        <i class="fas fa-check-circle text-success me-2"></i>
                        <strong>Image:</strong> Use clear product photos for better visibility
                    </li>
                    <li>
                        <i class="fas fa-info-circle text-info me-2"></i>
                        <strong>Next Step:</strong> Add variants (sizes) after creating the product
                    </li>
                </ul>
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
