<?php

/**
 * User Management Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'User Management';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has permission to manage users (only super admin and admin can access this page)
$userRole = $currentUser['role_name'] ?? '';
if (!in_array($userRole, ['super_admin', 'admin'])) {
    redirect('../pages/dashboard.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add_user') {
            $username = sanitizeInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $email = sanitizeInput($_POST['email'] ?? '');
            $full_name = sanitizeInput($_POST['full_name'] ?? '');
            $department = sanitizeInput($_POST['department'] ?? '');
            $role_id = intval($_POST['role_id'] ?? 0);

            // Validation
            if (empty($username) || empty($password) || empty($email) || empty($full_name) || $role_id <= 0) {
                $error = 'Please fill in all required fields.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                // Check role creation permissions
                $canCreate = false;
                $db = getDB();

                $stmt = $db->prepare("SELECT role_name FROM roles WHERE id = ?");
                $stmt->execute([$role_id]);
                $targetRole = $stmt->fetch();

                if ($targetRole) {
                    $roleName = $targetRole['role_name'];

                    // Super admin can create anyone
                    if ($userRole === 'super_admin') {
                        $canCreate = true;
                    }
                    // Admin can create specific roles
                    elseif ($userRole === 'admin' && in_array($roleName, ['bursar_admin', 'auditor_admin', 'staff'])) {
                        $canCreate = true;
                    }
                    // Bursar admin can create bursar staff
                    elseif ($userRole === 'bursar_admin' && $roleName === 'bursar_staff') {
                        $canCreate = true;
                    }
                    // Auditor admin can create auditor staff
                    elseif ($userRole === 'auditor_admin' && $roleName === 'auditor_staff') {
                        $canCreate = true;
                    }
                }

                if (!$canCreate) {
                    $error = 'You do not have permission to create users with this role.';
                } else {
                    try {
                        // Check if username or email already exists
                        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                        $stmt->execute([$username, $email]);
                        if ($stmt->fetch()) {
                            $error = 'Username or email already exists.';
                        } else {
                            // Create user
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $db->prepare("
                                INSERT INTO users (username, password, email, full_name, department, role_id, is_active, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
                            ");
                            $stmt->execute([$username, $hashed_password, $email, $full_name, $department, $role_id]);

                            $success = 'User created successfully!';
                        }
                    } catch (Exception $e) {
                        $error = 'Error creating user: ' . $e->getMessage();
                    }
                }
            }
        } elseif ($action === 'toggle_status') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $new_status = intval($_POST['new_status'] ?? 0);

            if ($user_id > 0 && $user_id !== $currentUser['id']) {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_status, $user_id]);

                    $success = 'User status updated successfully!';
                } catch (Exception $e) {
                    $error = 'Error updating user status: ' . $e->getMessage();
                }
            } else {
                $error = 'Invalid user or cannot modify your own status.';
            }
        } elseif ($action === 'reset_password') {
            $user_id = intval($_POST['user_id'] ?? 0);
            $new_password = $_POST['new_password'] ?? '';

            if ($user_id > 0 && !empty($new_password) && strlen($new_password) >= 6) {
                try {
                    $db = getDB();
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$hashed_password, $user_id]);

                    $success = 'Password reset successfully!';
                } catch (Exception $e) {
                    $error = 'Error resetting password: ' . $e->getMessage();
                }
            } else {
                $error = 'Invalid user or password must be at least 6 characters.';
            }
        }
    }
}

// Get users with their roles
$db = getDB();
$stmt = $db->prepare("
    SELECT u.*, r.role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

// Get available roles based on current user permissions
$available_roles = [];
if ($userRole === 'super_admin') {
    $stmt = $db->prepare("SELECT * FROM roles ORDER BY role_name");
    $stmt->execute();
    $available_roles = $stmt->fetchAll();
} elseif ($userRole === 'admin') {
    $stmt = $db->prepare("SELECT * FROM roles WHERE role_name IN ('bursar_admin', 'auditor_admin', 'staff') ORDER BY role_name");
    $stmt->execute();
    $available_roles = $stmt->fetchAll();
} elseif ($userRole === 'bursar_admin') {
    $stmt = $db->prepare("SELECT * FROM roles WHERE role_name = 'bursar_staff'");
    $stmt->execute();
    $available_roles = $stmt->fetchAll();
} elseif ($userRole === 'auditor_admin') {
    $stmt = $db->prepare("SELECT * FROM roles WHERE role_name = 'auditor_staff'");
    $stmt->execute();
    $available_roles = $stmt->fetchAll();
}

// Get user statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users,
        COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_created
    FROM users
");
$stmt->execute();
$stats = $stmt->fetch();

include '../includes/header.php';
?>
<style>
    .avatar-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 18px;
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">User Management</h2>
                <p class="text-muted mb-0">Manage system users and their roles</p>
            </div>
            <?php if (!empty($available_roles)): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal" onclick="addUser()">
                    <i class="fas fa-plus"></i> Add New User
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-6">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="text-primary mb-1"><?php echo $stats['total_users'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Users</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="text-success mb-1"><?php echo $stats['active_users'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Active Users</p>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-user-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="text-warning mb-1"><?php echo $stats['inactive_users'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Inactive Users</p>
                    </div>
                    <div class="text-warning">
                        <i class="fas fa-user-times fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="text-info mb-1"><?php echo $stats['today_created'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Created Today</p>
                    </div>
                    <div class="text-info">
                        <i class="fas fa-user-plus fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alerts -->
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">System Users</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?> me-3">
                                        <span class="avatar-title rounded-circle">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br>
                                        <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['department'] ?: 'N/A'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo getRoleBadgeColor($user['role_name']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $user['role_name'])); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="table-dropdown">
                                    <button class="btn btn-sm btn-outline table-dropdown-toggle" type="button">
                                        Actions
                                    </button>
                                    <ul class="table-dropdown-menu">
                                        <?php if ($user['id'] !== $currentUser['id']): ?>
                                            <li>
                                                <a class="table-dropdown-item" href="#"
                                                    onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active'] ? 0 : 1; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                    <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                                    <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </a>
                                            </li>
                                            <li>
                                                <a class="table-dropdown-item" href="#"
                                                    onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                    <i class="fas fa-key"></i> Reset Password
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <li>
                                            <a class="table-dropdown-item" href="profile.php?user_id=<?php echo $user['id']; ?>">
                                                <i class="fas fa-user"></i> View Profile
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<?php if (!empty($available_roles)): ?>
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="add_user">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" id="username" name="username" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" id="email" name="email" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" id="full_name" name="full_name" class="form-control" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="department" class="form-label">Department</label>
                                    <input type="text" id="department" name="department" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="role_id" class="form-label">Role <span class="text-danger">*</span></label>
                                    <select id="role_id" name="role_id" class="form-control" required>
                                        <option value="">Select Role</option>
                                        <?php foreach ($available_roles as $role): ?>
                                            <option value="<?php echo $role['id']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $role['role_name'])); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" id="password" name="password" class="form-control"
                                        minlength="6" required>
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                        minlength="6" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('addUserModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Toggle Status Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="toggleStatusForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="toggleStatusTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="user_id" id="toggleUserId">
                    <input type="hidden" name="new_status" id="toggleNewStatus">

                    <p id="toggleStatusMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('toggleStatusModal')">Cancel</button>
                    <button type="submit" class="btn" id="toggleStatusBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="resetPasswordForm">
                <div class="modal-header">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="resetUserId">

                    <p id="resetPasswordMessage"></p>

                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" id="new_password" name="new_password" class="form-control"
                            minlength="6" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('resetPasswordModal')">Cancel</button>
                    <button type="submit" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("click", function (e) {
        const btn = e.target.closest(".table-dropdown-toggle");

        if (btn) {
            e.preventDefault();
            e.stopPropagation();

            const menu = btn.parentElement.querySelector(".table-dropdown-menu");

            // Close all other table dropdowns
            document.querySelectorAll(".table-dropdown-menu").forEach(m => {
                if (m !== menu) m.style.display = "none";
            });

            // Toggle
            menu.style.display = (menu.style.display === "block") ? "none" : "block";
        } else {
            // Clicked outside → close only table dropdowns
            document.querySelectorAll(".table-dropdown-menu").forEach(m => {
                m.style.display = "none";
            });
        }
    });

    function toggleUserStatus(userId, newStatus, userName) {
        document.getElementById('toggleUserId').value = userId;
        document.getElementById('toggleNewStatus').value = newStatus;

        const action = newStatus === 1 ? 'activate' : 'deactivate';
        const title = newStatus === 1 ? 'Activate User' : 'Deactivate User';
        const message = `Are you sure you want to ${action} ${userName}?`;
        const btnClass = newStatus === 1 ? 'btn-success' : 'btn-warning';
        const btnText = newStatus === 1 ? 'Activate' : 'Deactivate';

        document.getElementById('toggleStatusTitle').textContent = title;
        document.getElementById('toggleStatusMessage').textContent = message;
        document.getElementById('toggleStatusBtn').className = `btn ${btnClass}`;
        document.getElementById('toggleStatusBtn').textContent = btnText;

        const modal = document.getElementById('toggleStatusModal');
        modal.style.display = "block";
    }

    function resetPassword(userId, userName) {
        document.getElementById('resetUserId').value = userId;
        document.getElementById('resetPasswordMessage').textContent =
            `Reset password for ${userName}? The user will need to use the new password to log in.`;
        document.getElementById('new_password').value = '';

        const modal = document.getElementById('resetPasswordModal');
        modal.style.display = "block";
    }

    // Password confirmation validation
    document.getElementById('confirm_password')?.addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;

        if (password !== confirmPassword) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
    });

    function addUser() {
        const modal = document.getElementById('addUserModal');
        modal.style.display = "block";
    }

    function closeModal(modalID) {
        const modal = document.getElementById(modalID);
        modal.style.display = "none";
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            // var bsAlert = new bootstrap.Alert(alert);
            // bsAlert.close();
        });
    }, 5000);
</script>

<?php
// Helper function for role badge colors
function getRoleBadgeColor($roleName)
{
    switch ($roleName) {
        case 'super_admin':
            return 'danger';
        case 'admin':
            return 'warning';
        case 'rector':
            return 'primary';
        case 'bursar_admin':
        case 'bursar_staff':
            return 'success';
        case 'auditor_admin':
        case 'auditor_staff':
            return 'info';
        case 'staff':
            return 'secondary';
        default:
            return 'light';
    }
}

include '../includes/footer.php';
?>