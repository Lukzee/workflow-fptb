<?php
/**
 * User Settings Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Settings';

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
        $action = $_POST['action'] ?? '';
        
        if ($action === 'notifications') {
            // Handle notification preferences
            $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
            $smsNotifications = isset($_POST['sms_notifications']) ? 1 : 0;
            $pushNotifications = isset($_POST['push_notifications']) ? 1 : 0;
            
            $db = getDB();
            
            // Check if user preferences exist
            $stmt = $db->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
            $stmt->execute([$currentUser['id']]);
            $preferences = $stmt->fetch();
            
            if ($preferences) {
                // Update existing preferences
                $stmt = $db->prepare("UPDATE user_preferences SET email_notifications = ?, sms_notifications = ?, push_notifications = ?, updated_at = NOW() WHERE user_id = ?");
                $stmt->execute([$emailNotifications, $smsNotifications, $pushNotifications, $currentUser['id']]);
            } else {
                // Insert new preferences
                $stmt = $db->prepare("INSERT INTO user_preferences (user_id, email_notifications, sms_notifications, push_notifications, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$currentUser['id'], $emailNotifications, $smsNotifications, $pushNotifications]);
            }
            
            $success = 'Notification preferences updated successfully!';
            
        } elseif ($action === 'privacy') {
            // Handle privacy settings
            $profileVisibility = sanitizeInput($_POST['profile_visibility'] ?? 'private');
            $showEmail = isset($_POST['show_email']) ? 1 : 0;
            $showDepartment = isset($_POST['show_department']) ? 1 : 0;
            
            $db = getDB();
            
            // Check if user preferences exist
            $stmt = $db->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
            $stmt->execute([$currentUser['id']]);
            $preferences = $stmt->fetch();
            
            if ($preferences) {
                // Update existing preferences
                $stmt = $db->prepare("UPDATE user_preferences SET profile_visibility = ?, show_email = ?, show_department = ?, updated_at = NOW() WHERE user_id = ?");
                $stmt->execute([$profileVisibility, $showEmail, $showDepartment, $currentUser['id']]);
            } else {
                // Insert new preferences
                $stmt = $db->prepare("INSERT INTO user_preferences (user_id, profile_visibility, show_email, show_department, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$currentUser['id'], $profileVisibility, $showEmail, $showDepartment]);
            }
            
            $success = 'Privacy settings updated successfully!';
            
        } elseif ($action === 'security') {
            // Handle security settings
            $twoFactorAuth = isset($_POST['two_factor_auth']) ? 1 : 0;
            $sessionTimeout = intval($_POST['session_timeout'] ?? 30);
            $loginAlerts = isset($_POST['login_alerts']) ? 1 : 0;
            
            $db = getDB();
            
            // Check if user preferences exist
            $stmt = $db->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
            $stmt->execute([$currentUser['id']]);
            $preferences = $stmt->fetch();
            
            if ($preferences) {
                // Update existing preferences
                $stmt = $db->prepare("UPDATE user_preferences SET two_factor_auth = ?, session_timeout = ?, login_alerts = ?, updated_at = NOW() WHERE user_id = ?");
                $stmt->execute([$twoFactorAuth, $sessionTimeout, $loginAlerts, $currentUser['id']]);
            } else {
                // Insert new preferences
                $stmt = $db->prepare("INSERT INTO user_preferences (user_id, two_factor_auth, session_timeout, login_alerts, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$currentUser['id'], $twoFactorAuth, $sessionTimeout, $loginAlerts]);
            }
            
            $success = 'Security settings updated successfully!';
        }
    }
}

// Get current user preferences
$db = getDB();
$stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
$stmt->execute([$currentUser['id']]);
$preferences = $stmt->fetch();

// Set default values if no preferences exist
if (!$preferences) {
    $preferences = [
        'email_notifications' => 1,
        'sms_notifications' => 0,
        'push_notifications' => 1,
        'profile_visibility' => 'private',
        'show_email' => 0,
        'show_department' => 1,
        'two_factor_auth' => 0,
        'session_timeout' => 30,
        'login_alerts' => 1
    ];
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Settings</h2>
                <p class="text-muted mb-0">Manage your account preferences and security settings.</p>
            </div>
            <div>
                <a href="profile.php" class="btn btn-secondary">
                    <i class="fas fa-user"></i> My Profile
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-3 col-12">
        <!-- Settings Navigation -->
        <div class="card">
            <div class="card-body">
                <nav class="nav nav-pills flex-column">
                    <a class="nav-link active" href="#notifications" data-bs-toggle="pill">
                        <i class="fas fa-bell"></i> Notifications
                    </a>
                    <a class="nav-link" href="#privacy" data-bs-toggle="pill">
                        <i class="fas fa-shield-alt"></i> Privacy
                    </a>
                    <a class="nav-link" href="#security" data-bs-toggle="pill">
                        <i class="fas fa-lock"></i> Security
                    </a>
                    <a class="nav-link" href="#preferences" data-bs-toggle="pill">
                        <i class="fas fa-cog"></i> Preferences
                    </a>
                </nav>
            </div>
        </div>
    </div>
    
    <div class="col-lg-9 col-12">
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
        
        <div class="tab-content">
            <!-- Notifications Tab -->
            <div class="tab-pane fade show active" id="notifications">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Notification Preferences</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="notifications">
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="email_notifications" 
                                       name="email_notifications" <?php echo $preferences['email_notifications'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="email_notifications">
                                    <strong>Email Notifications</strong><br>
                                    <small class="text-muted">Receive email notifications for request updates, approvals, and system messages.</small>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="sms_notifications" 
                                       name="sms_notifications" <?php echo $preferences['sms_notifications'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="sms_notifications">
                                    <strong>SMS Notifications</strong><br>
                                    <small class="text-muted">Receive SMS notifications for urgent updates and approvals.</small>
                                </label>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="push_notifications" 
                                       name="push_notifications" <?php echo $preferences['push_notifications'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="push_notifications">
                                    <strong>Push Notifications</strong><br>
                                    <small class="text-muted">Receive browser push notifications when you're online.</small>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notification Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Privacy Tab -->
            <div class="tab-pane fade" id="privacy">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Privacy Settings</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="privacy">
                            
                            <div class="form-group mb-4">
                                <label for="profile_visibility" class="form-label">Profile Visibility</label>
                                <select id="profile_visibility" name="profile_visibility" class="form-control form-select">
                                    <option value="private" <?php echo $preferences['profile_visibility'] === 'private' ? 'selected' : ''; ?>>Private</option>
                                    <option value="department" <?php echo $preferences['profile_visibility'] === 'department' ? 'selected' : ''; ?>>Department Only</option>
                                    <option value="public" <?php echo $preferences['profile_visibility'] === 'public' ? 'selected' : ''; ?>>Public</option>
                                </select>
                                <small class="form-text text-muted">Control who can view your profile information.</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_email" 
                                       name="show_email" <?php echo $preferences['show_email'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_email">
                                    <strong>Show Email Address</strong><br>
                                    <small class="text-muted">Allow others to see your email address in your profile.</small>
                                </label>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="show_department" 
                                       name="show_department" <?php echo $preferences['show_department'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_department">
                                    <strong>Show Department</strong><br>
                                    <small class="text-muted">Display your department information in your profile.</small>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Privacy Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Security Tab -->
            <div class="tab-pane fade" id="security">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Security Settings</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="security">
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="two_factor_auth" 
                                       name="two_factor_auth" <?php echo $preferences['two_factor_auth'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="two_factor_auth">
                                    <strong>Two-Factor Authentication</strong><br>
                                    <small class="text-muted">Add an extra layer of security to your account.</small>
                                </label>
                            </div>
                            
                            <div class="form-group mb-4">
                                <label for="session_timeout" class="form-label">Session Timeout (minutes)</label>
                                <select id="session_timeout" name="session_timeout" class="form-control form-select">
                                    <option value="15" <?php echo $preferences['session_timeout'] == 15 ? 'selected' : ''; ?>>15 minutes</option>
                                    <option value="30" <?php echo $preferences['session_timeout'] == 30 ? 'selected' : ''; ?>>30 minutes</option>
                                    <option value="60" <?php echo $preferences['session_timeout'] == 60 ? 'selected' : ''; ?>>1 hour</option>
                                    <option value="120" <?php echo $preferences['session_timeout'] == 120 ? 'selected' : ''; ?>>2 hours</option>
                                    <option value="480" <?php echo $preferences['session_timeout'] == 480 ? 'selected' : ''; ?>>8 hours</option>
                                </select>
                                <small class="form-text text-muted">Automatically log out after this period of inactivity.</small>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="login_alerts" 
                                       name="login_alerts" <?php echo $preferences['login_alerts'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="login_alerts">
                                    <strong>Login Alerts</strong><br>
                                    <small class="text-muted">Receive notifications when someone logs into your account.</small>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Security Settings
                            </button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6>Password</h6>
                                <small class="text-muted">Last changed: <?php echo formatDate($currentUser['updated_at']); ?></small>
                            </div>
                            <a href="profile.php" class="btn btn-outline">Change Password</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Preferences Tab -->
            <div class="tab-pane fade" id="preferences">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">General Preferences</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-group mb-4">
                            <label for="language" class="form-label">Language</label>
                            <select id="language" name="language" class="form-control form-select" disabled>
                                <option value="en">English</option>
                            </select>
                            <small class="form-text text-muted">More languages will be available in future updates.</small>
                        </div>
                        
                        <div class="form-group mb-4">
                            <label for="timezone" class="form-label">Timezone</label>
                            <select id="timezone" name="timezone" class="form-control form-select" disabled>
                                <option value="Africa/Lagos">Africa/Lagos (WAT)</option>
                            </select>
                            <small class="form-text text-muted">Timezone settings will be configurable in future updates.</small>
                        </div>
                        
                        <div class="form-group mb-4">
                            <label for="date_format" class="form-label">Date Format</label>
                            <select id="date_format" name="date_format" class="form-control form-select" disabled>
                                <option value="d/m/Y">DD/MM/YYYY</option>
                                <option value="m/d/Y">MM/DD/YYYY</option>
                                <option value="Y-m-d">YYYY-MM-DD</option>
                            </select>
                            <small class="form-text text-muted">Date format preferences will be available in future updates.</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Coming Soon:</strong> Additional preference options will be available in future updates.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabLinks = document.querySelectorAll('[data-bs-toggle="pill"]');
    const tabPanes = document.querySelectorAll('.tab-pane');

    // Hide all tab panes except the first active one on load
    tabPanes.forEach(pane => {
        if (!pane.classList.contains('show') && !pane.classList.contains('active')) {
            pane.style.display = 'none';
        }
    });

    // Ensure only the active link/pane show initially
    tabLinks.forEach(link => {
        const targetId = link.getAttribute('href').substring(1);
        const targetPane = document.getElementById(targetId);
        if (link.classList.contains('active')) {
            targetPane.style.display = 'block';
            targetPane.classList.add('show', 'active');
        } else {
            targetPane.classList.remove('show', 'active');
            targetPane.style.display = 'none';
        }
    });

    // Handle tab switching
    tabLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();

            // Remove active states
            tabLinks.forEach(l => l.classList.remove('active'));
            tabPanes.forEach(p => {
                p.classList.remove('show', 'active');
                p.style.display = 'none';
            });

            // Activate clicked tab
            this.classList.add('active');
            const targetId = this.getAttribute('href').substring(1);
            const targetPane = document.getElementById(targetId);
            if (targetPane) {
                targetPane.classList.add('show', 'active');
                targetPane.style.display = 'block';
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>

