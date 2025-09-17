<?php
/**
 * Requests Page - View User's Requests
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/workflow.php';

$pageTitle = 'My Requests';

// Check permissions
if (!hasPermission('submit_travel_request') && !hasPermission('submit_staff_request') && !hasPermission('submit_contractor_request')) {
    redirect('dashboard.php');
}

$userId = getCurrentUser()['id'];
$requests = Workflow::getRequestsForRole('staff', $userId);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">My Requests</h2>
                <p class="text-muted mb-0">Track the status of your submitted requests.</p>
            </div>
            <div>
                <a href="new_request.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Request
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Requests Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Request History</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($requests)): ?>
                    <div class="table-responsive">
                        <table class="table table-sortable">
                            <thead>
                                <tr>
                                    <th data-sort="id">Request ID</th>
                                    <th data-sort="request_type">Type</th>
                                    <th data-sort="purpose">Purpose</th>
                                    <th data-sort="amount">Amount</th>
                                    <th data-sort="status">Status</th>
                                    <th data-sort="created_at">Date Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td data-sort="id">#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td data-sort="request_type">
                                            <span class="badge badge-secondary">
                                                <?php echo ucfirst(str_replace('_', ' ', $request['request_type'])); ?>
                                            </span>
                                        </td>
                                        <td data-sort="purpose">
                                            <?php echo htmlspecialchars(substr($request['purpose'], 0, 60)) . (strlen($request['purpose']) > 60 ? '...' : ''); ?>
                                        </td>
                                        <td data-sort="amount"><?php echo formatCurrency($request['amount']); ?></td>
                                        <td data-sort="status">
                                            <?php
                                            $statusClass = 'secondary';
                                            $statusText = ucfirst(str_replace('_', ' ', $request['status']));
                                            
                                            if (strpos($request['status'], 'pending') !== false) {
                                                $statusClass = 'warning';
                                            } elseif ($request['status'] === 'payment_approved') {
                                                $statusClass = 'success';
                                                $statusText = 'Approved';
                                            } elseif ($request['status'] === 'rejected') {
                                                $statusClass = 'danger';
                                            } elseif ($request['status'] === 'queried') {
                                                $statusClass = 'info';
                                            }
                                            ?>
                                            <span class="badge badge-<?php echo $statusClass; ?>">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                        <td data-sort="created_at"><?php echo formatDate($request['created_at']); ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="request_details.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" 
                                                   class="btn btn-sm btn-primary" data-tooltip="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if (in_array($request['status'], ['pending_rector_approval', 'queried'])): ?>
                                                    <a href="edit_request.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" 
                                                       class="btn btn-sm btn-warning" data-tooltip="Edit Request">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($request['status'] === 'payment_approved'): ?>
                                                    <a href="print_request.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" 
                                                       class="btn btn-sm btn-success" data-tooltip="Print" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center p-8">
                        <i class="fas fa-inbox fa-3x text-muted mb-4"></i>
                        <h4 class="text-muted">No Requests Found</h4>
                        <p class="text-muted mb-4">You haven't submitted any requests yet.</p>
                        <a href="new_request.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Submit Your First Request
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Request Status Legend -->
<div class="row mt-6">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Status Legend</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-warning">Pending Rector Approval</span>
                            <small class="text-muted">Waiting for Rector's approval</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-warning">Pending Bursar Approval</span>
                            <small class="text-muted">Waiting for Bursar's approval</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-warning">Pending Payment Voucher</span>
                            <small class="text-muted">Bursar preparing payment voucher</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-warning">Pending Auditor Confirmation</span>
                            <small class="text-muted">Auditor reviewing payment voucher</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-success">Approved</span>
                            <small class="text-muted">Payment approved and processed</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-danger">Rejected</span>
                            <small class="text-muted">Request was rejected</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge badge-info">Queried</span>
                            <small class="text-muted">Additional information required</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

