<?php
/**
 * Dashboard Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/workflow.php';
require_once '../includes/grants.php';

$pageTitle = 'Dashboard';

include '../includes/header.php';

// Get dashboard statistics based on user role
$stats = [];
$recentRequests = [];
$pendingActions = [];

$userRole = $currentUser['role_name'] ?? '';
$userId = $currentUser['id'] ?? 0;

switch ($userRole) {
    case 'staff':
        // Get user's requests
        $recentRequests = Workflow::getRequestsForRole('staff', $userId);
        $stats = [
            'total_requests' => count($recentRequests),
            'pending_requests' => count(array_filter($recentRequests, fn($r) => strpos($r['status'], 'pending') !== false)),
            'approved_requests' => count(array_filter($recentRequests, fn($r) => $r['status'] === 'payment_approved')),
            'rejected_requests' => count(array_filter($recentRequests, fn($r) => $r['status'] === 'rejected'))
        ];
        break;
        
    case 'rector':
        $pendingActions = Workflow::getRequestsForRole('rector');
        $stats = [
            'pending_approvals' => count($pendingActions),
            'total_processed' => 0, // Would need additional query
        ];
        break;
        
    case 'bursar_admin':
    case 'bursar_staff':
        $pendingActions = Workflow::getRequestsForRole($userRole);
        $stats = [
            'pending_approvals' => count(array_filter($pendingActions, fn($r) => $r['status'] === 'pending_bursar_approval')),
            'pending_vouchers' => count(array_filter($pendingActions, fn($r) => $r['status'] === 'pending_payment_voucher')),
        ];
        
        if ($userRole === 'bursar_admin') {
            $grantStats = Grants::getGrantStatistics(date('Y'));
            $igrStats = Grants::getIGRStatistics(date('Y'));
            $stats['total_grants'] = $grantStats['summary']['total_grants'] ?? 0;
            $stats['total_igr'] = $igrStats['summary']['total_records'] ?? 0;
        }
        break;
        
    case 'auditor_admin':
    case 'auditor_staff':
        $pendingActions = Workflow::getRequestsForRole($userRole);
        $stats = [
            'pending_confirmations' => count($pendingActions),
        ];
        break;
        
    default:
        // Admin and super admin get overview of everything
        $stats = [
            'total_users' => 0, // Would need query
            'total_requests' => 0, // Would need query
            'pending_actions' => 0, // Would need query
        ];
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h2>
                <p class="text-muted mb-0">Here's what's happening with your workflow system today.</p>
            </div>
            <div>
                <span class="badge badge-primary"><?php echo ucfirst(str_replace('_', ' ', $userRole)); ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-6">
    <?php if ($userRole === 'staff'): ?>
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-primary mb-1"><?php echo $stats['total_requests']; ?></h3>
                            <p class="text-muted mb-0">Total Requests</p>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-paper-plane fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-warning mb-1"><?php echo $stats['pending_requests']; ?></h3>
                            <p class="text-muted mb-0">Pending</p>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-success mb-1"><?php echo $stats['approved_requests']; ?></h3>
                            <p class="text-muted mb-0">Approved</p>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-danger mb-1"><?php echo $stats['rejected_requests']; ?></h3>
                            <p class="text-muted mb-0">Rejected</p>
                        </div>
                        <div class="text-danger">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif ($userRole === 'rector'): ?>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-warning mb-1"><?php echo $stats['pending_approvals']; ?></h3>
                            <p class="text-muted mb-0">Pending Approvals</p>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-clipboard-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-primary mb-1"><?php echo $stats['total_processed']; ?></h3>
                            <p class="text-muted mb-0">Total Processed</p>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-tasks fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (in_array($userRole, ['bursar_admin', 'bursar_staff'])): ?>
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-warning mb-1"><?php echo $stats['pending_approvals']; ?></h3>
                            <p class="text-muted mb-0">Pending Approvals</p>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-money-check-alt fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-info mb-1"><?php echo $stats['pending_vouchers']; ?></h3>
                            <p class="text-muted mb-0">Pending Vouchers</p>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-receipt fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($userRole === 'bursar_admin'): ?>
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="text-success mb-1"><?php echo $stats['total_grants']; ?></h3>
                                <p class="text-muted mb-0">Grants (<?php echo date('Y'); ?>)</p>
                            </div>
                            <div class="text-success">
                                <i class="fas fa-gift fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="text-primary mb-1"><?php echo $stats['total_igr']; ?></h3>
                                <p class="text-muted mb-0">IGR Records (<?php echo date('Y'); ?>)</p>
                            </div>
                            <div class="text-primary">
                                <i class="fas fa-chart-line fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php elseif (in_array($userRole, ['auditor_admin', 'auditor_staff'])): ?>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-warning mb-1"><?php echo $stats['pending_confirmations']; ?></h3>
                            <p class="text-muted mb-0">Pending Confirmations</p>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-search-dollar fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-primary mb-1">0</h3>
                            <p class="text-muted mb-0">Total Processed</p>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-check-double fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Recent Activity / Pending Actions -->
<div class="row">
    <?php if (!empty($recentRequests) || !empty($pendingActions)): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">
                        <?php echo !empty($pendingActions) ? 'Pending Actions' : 'Recent Requests'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($pendingActions)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Type</th>
                                        <th>Requester</th>
                                        <th>Purpose</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($pendingActions, 0, 10) as $request): ?>
                                        <tr>
                                            <td>#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo ucfirst(str_replace('_', ' ', $request['request_type'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($request['purpose'], 0, 50)) . (strlen($request['purpose']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo formatCurrency($request['amount']); ?></td>
                                            <td><?php echo formatDate($request['created_at']); ?></td>
                                            <td>
                                                <a href="request_details.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (!empty($recentRequests)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Type</th>
                                        <th>Purpose</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($recentRequests, 0, 10) as $request): ?>
                                        <tr>
                                            <td>#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo ucfirst(str_replace('_', ' ', $request['request_type'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars(substr($request['purpose'], 0, 50)) . (strlen($request['purpose']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo formatCurrency($request['amount']); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = 'secondary';
                                                if (strpos($request['status'], 'pending') !== false) $statusClass = 'warning';
                                                elseif ($request['status'] === 'payment_approved') $statusClass = 'success';
                                                elseif ($request['status'] === 'rejected') $statusClass = 'danger';
                                                ?>
                                                <span class="badge badge-<?php echo $statusClass; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatDate($request['created_at']); ?></td>
                                            <td>
                                                <a href="request_details.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center p-8">
                    <i class="fas fa-inbox fa-3x text-muted mb-4"></i>
                    <h4 class="text-muted">No Recent Activity</h4>
                    <p class="text-muted">
                        <?php if ($userRole === 'staff'): ?>
                            You haven't submitted any requests yet. <a href="new_request.php">Create your first request</a>.
                        <?php else: ?>
                            No pending actions at the moment.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="row mt-6">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php if (hasPermission('submit_travel_request')): ?>
                        <div class="col-md-3 col-sm-6 mb-4">
                            <a href="new_request.php?type=travel" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                                <i class="fas fa-plane fa-2x mb-3"></i>
                                <span>Travel Request</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('submit_staff_request')): ?>
                        <div class="col-md-3 col-sm-6 mb-4">
                            <a href="new_request.php?type=staff" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                                <i class="fas fa-user-tie fa-2x mb-3"></i>
                                <span>Staff Request</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('submit_contractor_request')): ?>
                        <div class="col-md-3 col-sm-6 mb-4">
                            <a href="new_request.php?type=contractor" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                                <i class="fas fa-handshake fa-2x mb-3"></i>
                                <span>Contractor Request</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('create_grant')): ?>
                        <div class="col-md-3 col-sm-6 mb-4">
                            <a href="grants.php?action=new" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                                <i class="fas fa-gift fa-2x mb-3"></i>
                                <span>Add Grant</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('create_igr')): ?>
                        <div class="col-md-3 col-sm-6 mb-4">
                            <a href="igr.php?action=new" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                                <i class="fas fa-chart-line fa-2x mb-3"></i>
                                <span>Add IGR</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="reports.php" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                            <i class="fas fa-chart-bar fa-2x mb-3"></i>
                            <span>View Reports</span>
                        </a>
                    </div>
                    
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="profile.php" class="btn btn-outline btn-lg d-flex flex-column align-items-center p-4 text-decoration-none">
                            <i class="fas fa-user-circle fa-2x mb-3"></i>
                            <span>My Profile</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

