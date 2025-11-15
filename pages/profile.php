<?php
/**
 * User Profile Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'My Profile';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $department = sanitizeInput($_POST['department'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validate required fields
        if (empty($fullName) || empty($email)) {
            $error = 'Full name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $db = getDB();
            
            // Check if email is already taken by another user
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $currentUser['id']]);
            if ($stmt->fetch()) {
                $error = 'This email address is already in use by another user.';
            } else {
                // Update profile information
                $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, department = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$fullName, $email, $department, $currentUser['id']]);
                
                // Handle password change if provided
                if (!empty($newPassword)) {
                    if (empty($currentPassword)) {
                        $error = 'Current password is required to set a new password.';
                    } elseif (!password_verify($currentPassword, $currentUser['password'])) {
                        $error = 'Current password is incorrect.';
                    } elseif ($newPassword !== $confirmPassword) {
                        $error = 'New passwords do not match.';
                    } elseif (strlen($newPassword) < 6) {
                        $error = 'New password must be at least 6 characters long.';
                    } else {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$hashedPassword, $currentUser['id']]);
                        
                        $success = 'Profile and password updated successfully!';
                    }
                } else {
                    $success = 'Profile updated successfully!';
                }
                
                // Refresh current user data
                if (empty($error)) {
                    $currentUser = getCurrentUser();
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">My Profile</h2>
                <p class="text-muted mb-0">Manage your personal information and account settings.</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 col-12">
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" id="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['username']); ?>" 
                                       disabled>
                                <small class="form-text text-muted">Username cannot be changed.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="role" class="form-label">Role</label>
                                <input type="text" id="role" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['role_name']); ?>" 
                                       disabled>
                                <small class="form-text text-muted">Role is assigned by administrators.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="full_name" name="full_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="department" class="form-label">Department</label>
                        <input type="text" id="department" name="department" class="form-control" 
                               value="<?php echo htmlspecialchars($currentUser['department'] ?? ''); ?>">
                    </div>
                    
                    <hr class="my-6">
                    
                    <h6 class="mb-4">Change Password</h6>
                    <p class="text-muted mb-4">Leave password fields empty if you don't want to change your password.</p>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" id="current_password" name="current_password" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" id="new_password" name="new_password" class="form-control">
                                <small class="form-text text-muted">Minimum 6 characters.</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-3 mt-6">
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Account Information</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-4">
                    <div class="avatar-circle bg-primary text-white me-3">
                        <?php echo strtoupper(substr($currentUser['full_name'], 0, 2)); ?>
                    </div>
                    <div>
                        <h6 class="mb-1"><?php echo htmlspecialchars($currentUser['full_name']); ?></h6>
                        <small class="text-muted"><?php echo htmlspecialchars($currentUser['role_name']); ?></small>
                    </div>
                </div>
                
                <div class="info-item">
                    <strong>Member Since:</strong><br>
                    <span class="text-muted"><?php echo formatDate($currentUser['created_at']); ?></span>
                </div>
                
                <div class="info-item mt-3">
                    <strong>Last Updated:</strong><br>
                    <span class="text-muted"><?php echo formatDate($currentUser['updated_at']); ?></span>
                </div>
                
                <div class="info-item mt-3">
                    <strong>Account Status:</strong><br>
                    <span class="badge badge-success">Active</span>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="new_request.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> New Request
                    </a>
                    <a href="requests.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-list"></i> My Requests
                    </a>
                    <a href="settings.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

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

.info-item {
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}

.info-item:last-child {
    border-bottom: none;
}
</style>

<script>
// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    const confirmPassword = document.getElementById('confirm_password');
    if (confirmPassword.value) {
        confirmPassword.dispatchEvent(new Event('input'));
    }
});
</script>

<?php include '../includes/footer.php'; ?>

