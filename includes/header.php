<?php

/**
 * Common Header Include
 * Workflow System for Tertiary Institution
 */

if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
if (!$currentUser) {
    redirect('../index.php');
}

require_once 'notifications.php';
$count_noti = getHeaderNotificationCount();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mAsR'])) {
    // Mark all notifications as read
    Notifications::markAllAsRead($currentUser['id']);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3 class="mb-0">
                <i class="fas fa-cogs text-primary"></i>
                WorkFlow
            </h3>
            <p class="text-muted mb-0"><?php echo INSTITUTION_NAME; ?></p>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>

            <?php if (hasPermission('submit_travel_request') || hasPermission('submit_staff_request') || hasPermission('submit_contractor_request')): ?>
                <a href="requests.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'requests.php' ? 'active' : ''; ?>">
                    <i class="fas fa-paper-plane"></i>
                    My Requests
                </a>

                <a href="new_request.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'new_request.php' ? 'active' : ''; ?>">
                    <i class="fas fa-plus-circle"></i>
                    New Request
                </a>
            <?php endif; ?>

            <?php if (hasPermission('approve_rector')): ?>
                <a href="rector_approvals.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'rector_approvals.php' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i>
                    Rector Approvals
                </a>
            <?php endif; ?>

            <?php if (hasPermission('approve_bursar') || hasPermission('send_payment_voucher')): ?>
                <a href="bursar_dashboard.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'bursar_dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-money-check-alt"></i>
                    Bursary
                </a>
            <?php endif; ?>

            <?php if (hasPermission('confirm_audit')): ?>
                <a href="auditor_dashboard.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'auditor_dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-search-dollar"></i>
                    Audit
                </a>
            <?php endif; ?>

            <?php if (hasPermission('view_grant') || hasPermission('create_grant')): ?>
                <a href="grants.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'grants.php' ? 'active' : ''; ?>">
                    <i class="fas fa-gift"></i>
                    Grants
                </a>
            <?php endif; ?>

            <?php if (hasPermission('view_igr') || hasPermission('create_igr')): ?>
                <a href="igr.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'igr.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    IGR
                </a>
            <?php endif; ?>

            <?php if ($currentUser['role_name'] === 'super_admin' || $currentUser['role_name'] === 'admin'): ?>
                <a href="users.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    User Management
                </a>
            <?php endif; ?>

            <a href="profile.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i>
                Profile
            </a>

            <a href="reports.php" class="sidebar-nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                Reports
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <button id="sidebar-toggle" class="btn btn-secondary d-md-none">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h4 class="mb-0 ml-3"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h4>
                </div>

                <div class="d-flex align-items-center gap-4">
                    <!-- Notifications -->
                    <div class="dropdown">
                        <button class="btn btn-outline position-relative" data-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <span class="badge badge-danger position-absolute" style="top: -5px; right: -5px; font-size: 10px;">
                                <?= $count_noti ?>
                            </span>
                        </button>

                        <div class="dropdown-menu dropdown-menu-right shadow-lg" style="width: 320px; max-height: 400px; overflow-y: auto; padding: 10px;">
                            <div class="dropdown-header bg-light d-flex justify-content-between align-items-center px-3 py-2">
                                <span><strong>Notifications:</strong> <?= $count_noti ?></span>

                                <?php if ($count_noti > 0) { ?>
                                    <form action="" method="post">
                                        <button type="submit" name="mAsR" class="small text-primary" style="border: none; background-color: white;">Mark all as read</button>
                                    </form>
                                <?php } ?>
                            </div>

                            <?php if ($count_noti == 0) { ?>
                                <div class="text-center text-muted py-3 small">No notifications</div>

                                <?php } else {
                                $notifications = getHeaderNotifications();

                                foreach ($notifications as $n):
                                    $color = Notifications::getTypeColor($n['type']);
                                    $icon = Notifications::getTypeIcon($n['type']);
                                    $isRead = $n['is_read'] ? 'opacity-75' : 'fw-bold';
                                ?>
                                    <a href="notification_view.php?id=<?= $n['id'] ?>"
                                        class="dropdown-item d-flex align-items-start border-bottom <?= $isRead ?>">
                                        <div class="me-2 text-<?= $color ?>">
                                            <i class="fas fa-<?= $icon ?> fa-lg"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="small text-dark"><?= htmlspecialchars($n['title']) ?></div>
                                            <div class="text-muted small">
                                                <?= htmlspecialchars(mb_strimwidth($n['message'], 0, 60, '...')) ?>
                                            </div>
                                            <div class="text-muted small">
                                                <i class="far fa-clock"></i>
                                                <?= date('M d, Y H:i', strtotime($n['created_at'])) ?>
                                            </div>
                                        </div>
                                    </a>
                                <?php
                                endforeach;
                                ?>
                                <div class="dropdown-footer text-center bg-light py-2">
                                    <a href="#" class="small text-primary">View all</a>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <div class="dropdown">
                        <button class="btn btn-outline d-flex align-items-center gap-2" data-toggle="dropdown">
                            <i class="fas fa-user-circle"></i>
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i> Profile
                            </a>
                            <a href="settings.php" class="dropdown-item">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="content-body">
            <div id="alert-container"></div>