<?php
$page_title = "Admin Management";
$page_description = "Manage administrator accounts and permissions";
include 'header.php';

// Only super_admin can access this page
if ($_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php");
    exit();
}

// Handle status toggle
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    try {
        $admin_id = $_GET['toggle_status'];
        
        // Get current status
        $stmt = $pdo->prepare("SELECT status FROM admin_users WHERE id = ?");
        $stmt->execute([$admin_id]);
        $current_status = $stmt->fetchColumn();
        
        // Toggle status
        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        
        $updateStmt = $pdo->prepare("UPDATE admin_users SET status = ? WHERE id = ?");
        $updateStmt->execute([$new_status, $admin_id]);
        
        header("Location: admins.php?success=Admin status updated successfully");
        exit();
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $admin_id = $_GET['delete'];
        
        // Prevent deletion of own account
        if ($admin_id == $_SESSION['admin_id']) {
            $error = "You cannot delete your own account.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
            $stmt->execute([$admin_id]);
            header("Location: admins.php?success=Admin deleted successfully");
            exit();
        }
    } catch (PDOException $e) {
        $error = "Error deleting admin: " . $e->getMessage();
    }
}

// Handle add admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $username = sanitize_input($_POST['username'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'admin';
    
    // Validate
    if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
        $error = "All fields are required.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        try {
            // Check if username or email exists
            $checkStmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
            $checkStmt->execute([$username, $email]);
            
            if ($checkStmt->fetch()) {
                $error = "Username or email already exists.";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert admin
                $stmt = $pdo->prepare("
                    INSERT INTO admin_users (username, email, full_name, password, role)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$username, $email, $full_name, $hashed_password, $role]);
                
                header("Location: admins.php?success=Admin added successfully");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Admin Insert Error: " . $e->getMessage());
            $error = "Error adding admin. Please try again.";
        }
    }
}

// Fetch all admins
try {
    $admins = $pdo->query("
        SELECT * FROM admin_users 
        ORDER BY created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Admins Error: " . $e->getMessage());
    $error = "Error loading admins";
}
?>

<style>
    .admin-avatar {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: white;
        font-weight: 700;
    }

    .role-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: capitalize;
    }

    .role-super_admin {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .role-admin {
        background: rgba(66, 153, 225, 0.15);
        color: var(--info);
    }

    .role-manager {
        background: rgba(237, 137, 54, 0.15);
        color: var(--warning);
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-active {
        background: #c6f6d5;
        color: #2f855a;
    }

    .status-inactive {
        background: #e2e8f0;
        color: #4a5568;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1050;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
    }

    .modal.show {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: white;
        border-radius: 16px;
        padding: 30px;
        max-width: 500px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        animation: modalSlideIn 0.3s ease-out;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-header {
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f7fafc;
    }

    .modal-header h5 {
        margin: 0;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .btn-close-modal {
        position: absolute;
        top: 20px;
        right: 20px;
        background: none;
        border: none;
        font-size: 24px;
        color: #a0aec0;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-close-modal:hover {
        color: var(--danger);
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
        <h5><i class="fas fa-user-shield me-2"></i> Admin Users (<?php echo count($admins); ?>)</h5>
        <button class="btn btn-primary" onclick="openAddAdminModal()">
            <i class="fas fa-plus me-2"></i> Add New Admin
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-modern data-table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Admin</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><strong>#<?php echo $admin['id']; ?></strong></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="admin-avatar">
                                        <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($admin['full_name']); ?></strong>
                                        <?php if ($admin['id'] == $_SESSION['admin_id']): ?>
                                            <span class="badge bg-info ms-2">You</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $admin['role']; ?>">
                                    <?php echo str_replace('_', ' ', $admin['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $admin['status']; ?>">
                                    <?php echo $admin['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                if ($admin['last_login']) {
                                    echo date('M d, Y H:i', strtotime($admin['last_login']));
                                } else {
                                    echo '<span class="text-muted">Never</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                        <button onclick="toggleStatus(<?php echo $admin['id']; ?>)" 
                                                class="btn-action btn-edit" 
                                                title="Toggle Status">
                                            <i class="fas fa-toggle-on"></i>
                                        </button>
                                        <button onclick="deleteAdmin(<?php echo $admin['id']; ?>)" 
                                                class="btn-action btn-delete" 
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">Current User</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Admin Modal -->
<div id="addAdminModal" class="modal">
    <div class="modal-content">
        <button class="btn-close-modal" onclick="closeAddAdminModal()">×</button>
        <div class="modal-header">
            <h5>
                <i class="fas fa-user-plus text-primary"></i>
                Add New Administrator
            </h5>
        </div>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Username <span class="required">*</span></label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email <span class="required">*</span></label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" minlength="8" required>
                <small class="text-muted">Minimum 8 characters</small>
            </div>
            <div class="mb-4">
                <label class="form-label">Role <span class="required">*</span></label>
                <select name="role" class="form-select" required>
                    <option value="admin">Admin</option>
                    <option value="manager">Manager</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="add_admin" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-save me-2"></i> Add Admin
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeAddAdminModal()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$extra_scripts = "
<script>
function openAddAdminModal() {
    document.getElementById('addAdminModal').classList.add('show');
}

function closeAddAdminModal() {
    document.getElementById('addAdminModal').classList.remove('show');
}

function toggleStatus(id) {
    Swal.fire({
        title: 'Toggle Admin Status?',
        text: 'This will change the admin account status.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#667eea',
        cancelButtonColor: '#718096',
        confirmButtonText: 'Yes, toggle it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'admins.php?toggle_status=' + id;
        }
    });
}

function deleteAdmin(id) {
    confirmDelete('This will permanently delete this admin account.')
        .then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'admins.php?delete=' + id;
            }
        });
}

// Close modal on outside click
document.getElementById('addAdminModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddAdminModal();
    }
});
</script>
";
include 'footer.php';
?>
