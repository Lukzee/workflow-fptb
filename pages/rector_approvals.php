<?php
/**
 * Rector Approvals Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Rector Approvals';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has permission to approve requests
if (!hasPermission('approve_rector')) {
    redirect('../pages/dashboard.php');
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $request_id = intval($_POST['request_id'] ?? 0);
        $request_type = $_POST['request_type'] ?? '';
        $comment = sanitizeInput($_POST['comment'] ?? '');
        
        if ($request_id > 0 && in_array($action, ['approve', 'reject']) && in_array($request_type, ['travel', 'staff', 'contractor'])) {
            try {
                $db = getDB();
                $db->beginTransaction();
                
                $status = $action === 'approve' ? 'pending_bursar_approval' : 'rejected';
                $approved_at = $action === 'approve' ? 'NOW()' : 'NULL';
                
                if ($request_type === 'travel') {
                    $stmt = $db->prepare("
                        UPDATE travel_requests 
                        SET status = ?, rector_approved_at = $approved_at, rector_comment = ?, updated_at = NOW()
                        WHERE id = ? AND status = 'pending_rector_approval'
                    ");
                    $stmt->execute([$status, $comment, $request_id]);
                } else {
                    $stmt = $db->prepare("
                        UPDATE staff_contractor_requests 
                        SET status = ?, rector_approved_at = $approved_at, rector_comment = ?, updated_at = NOW()
                        WHERE id = ? AND status = 'pending_rector_approval'
                    ");
                    $stmt->execute([$status, $comment, $request_id]);
                }
                
                if ($stmt->rowCount() > 0) {
                    // Log the activity
                    $stmt = $db->prepare("
                        INSERT INTO audit_trail (request_id, request_type, user_id, action, comment, timestamp) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([$request_id, $request_type, $currentUser['id'], $action === 'approve' ? 'approved' : 'rejected', $comment]);
                    
                    $db->commit();
                    $success = 'Request ' . ($action === 'approve' ? 'approved' : 'rejected') . ' successfully!';
                } else {
                    $db->rollBack();
                    $error = 'Request not found or already processed.';
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Error processing request: ' . $e->getMessage();
            }
        } else {
            $error = 'Invalid request data.';
        }
    }
}

// Get pending requests
$db = getDB();

// Travel requests
$stmt = $db->prepare("
    SELECT tr.*, u.full_name, u.username, u.email, u.department,
           lta.purpose_of_travel, lta.travel_from, lta.travel_to, lta.date_of_travel,
           erf.amount_in_naira, erf.purpose as erf_purpose
    FROM travel_requests tr
    JOIN users u ON tr.user_id = u.id
    LEFT JOIN lta_forms lta ON tr.lta_form_id = lta.id
    LEFT JOIN erf_forms erf ON tr.erf_form_id = erf.id
    WHERE tr.status = 'pending_rector_approval'
    ORDER BY tr.created_at ASC
");
$stmt->execute();
$travel_requests = $stmt->fetchAll();

// Staff/Contractor requests
$stmt = $db->prepare("
    SELECT scr.*, u.full_name, u.username, u.email, u.department,
           erf.amount_in_naira, erf.purpose as erf_purpose, erf.name_of_beneficiary
    FROM staff_contractor_requests scr
    JOIN users u ON scr.user_id = u.id
    LEFT JOIN erf_forms erf ON scr.erf_form_id = erf.id
    WHERE scr.status = 'pending_rector_approval'
    ORDER BY scr.created_at ASC
");
$stmt->execute();
$staff_contractor_requests = $stmt->fetchAll();

// Get approval statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_pending,
        (SELECT COUNT(*) FROM travel_requests WHERE status = 'pending_rector_approval') as travel_pending,
        (SELECT COUNT(*) FROM staff_contractor_requests WHERE status = 'pending_rector_approval') as staff_contractor_pending,
        (SELECT COUNT(*) FROM audit_trail WHERE user_id = ? AND action IN ('approved', 'rejected') AND DATE(timestamp) = CURDATE()) as today_processed
    FROM (
        SELECT id FROM travel_requests WHERE status = 'pending_rector_approval'
        UNION ALL
        SELECT id FROM staff_contractor_requests WHERE status = 'pending_rector_approval'
    ) as all_pending
");
$stmt->execute([$currentUser['id']]);
$stats = $stmt->fetch();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Rector Approvals</h2>
                <p class="text-muted mb-0">Review and approve pending requests</p>
            </div>
            <div class="d-flex gap-3">
                <button type="button" class="btn btn-outline" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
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
                        <h3 class="text-warning mb-1"><?php echo $stats['total_pending'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Pending</p>
                    </div>
                    <div class="text-warning">
                        <i class="fas fa-clock fa-2x"></i>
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
                        <h3 class="text-primary mb-1"><?php echo $stats['travel_pending'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Travel Requests</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-plane fa-2x"></i>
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
                        <h3 class="text-info mb-1"><?php echo $stats['staff_contractor_pending'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Staff/Contractor</p>
                    </div>
                    <div class="text-info">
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
                        <h3 class="text-success mb-1"><?php echo $stats['today_processed'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Processed Today</p>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-check fa-2x"></i>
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

<!-- Travel Requests -->
<?php if (!empty($travel_requests)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-plane me-2"></i>Travel Requests Pending Approval
        </h5>
    </div>
    <div class="card-body">
        <?php foreach ($travel_requests as $request): ?>
        <div class="border rounded p-4 mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-3">
                        <strong>Request #<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                        <span class="badge badge-warning ms-2">Travel Request</span>
                    </h6>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Requester:</strong><br>
                            <?php echo htmlspecialchars($request['full_name']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($request['department'] ?: 'N/A'); ?></small>
                        </div>
                        <div class="col-sm-6">
                            <strong>Submitted:</strong><br>
                            <?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Travel Details:</strong><br>
                            From: <?php echo htmlspecialchars($request['travel_from'] ?: 'N/A'); ?><br>
                            To: <?php echo htmlspecialchars($request['travel_to'] ?: 'N/A'); ?><br>
                            Date: <?php echo $request['date_of_travel'] ? date('M d, Y', strtotime($request['date_of_travel'])) : 'N/A'; ?>
                        </div>
                        <div class="col-sm-6">
                            <strong>Amount:</strong><br>
                            <span class="h5 text-primary">₦<?php echo number_format($request['amount_in_naira'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($request['purpose_of_travel']): ?>
                    <div class="mb-3">
                        <strong>Purpose:</strong><br>
                        <div class="bg-light p-2 rounded">
                            <?php echo nl2br(htmlspecialchars($request['purpose_of_travel'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-success" 
                                onclick="showApprovalModal(<?php echo $request['id']; ?>, 'travel', 'approve', '<?php echo htmlspecialchars($request['full_name']); ?>')">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button type="button" class="btn btn-danger" 
                                onclick="showApprovalModal(<?php echo $request['id']; ?>, 'travel', 'reject', '<?php echo htmlspecialchars($request['full_name']); ?>')">
                            <i class="fas fa-times"></i> Reject
                        </button>
                        <a href="request_details.php?id=<?php echo $request['id']; ?>" class="btn btn-outline">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Staff/Contractor Requests -->
<?php if (!empty($staff_contractor_requests)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-users me-2"></i>Staff/Contractor Requests Pending Approval
        </h5>
    </div>
    <div class="card-body">
        <?php foreach ($staff_contractor_requests as $request): ?>
        <div class="border rounded p-4 mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-3">
                        <strong>Request #<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                        <span class="badge badge-<?php echo $request['request_type'] === 'staff' ? 'info' : 'secondary'; ?> ms-2">
                            <?php echo ucfirst($request['request_type']); ?> Request
                        </span>
                    </h6>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Requester:</strong><br>
                            <?php echo htmlspecialchars($request['full_name']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($request['department'] ?: 'N/A'); ?></small>
                        </div>
                        <div class="col-sm-6">
                            <strong>Submitted:</strong><br>
                            <?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Beneficiary:</strong><br>
                            <?php echo htmlspecialchars($request['name_of_beneficiary'] ?: 'N/A'); ?>
                        </div>
                        <div class="col-sm-6">
                            <strong>Amount:</strong><br>
                            <span class="h5 text-primary">₦<?php echo number_format($request['amount_in_naira'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($request['erf_purpose']): ?>
                    <div class="mb-3">
                        <strong>Purpose:</strong><br>
                        <div class="bg-light p-2 rounded">
                            <?php echo nl2br(htmlspecialchars($request['erf_purpose'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-success" 
                                onclick="showApprovalModal(<?php echo $request['id']; ?>, '<?php echo $request['request_type']; ?>', 'approve', '<?php echo htmlspecialchars($request['full_name']); ?>')">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button type="button" class="btn btn-danger" 
                                onclick="showApprovalModal(<?php echo $request['id']; ?>, '<?php echo $request['request_type']; ?>', 'reject', '<?php echo htmlspecialchars($request['full_name']); ?>')">
                            <i class="fas fa-times"></i> Reject
                        </button>
                        <a href="request_details.php?id=<?php echo $request['id']; ?>&type=<?php echo $request['request_type']; ?>" class="btn btn-outline">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- No Pending Requests -->
<?php if (empty($travel_requests) && empty($staff_contractor_requests)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="fas fa-check-circle fa-4x text-success mb-4"></i>
        <h4 class="text-muted">All Caught Up!</h4>
        <p class="text-muted">There are no pending requests requiring your approval at this time.</p>
    </div>
</div>
<?php endif; ?>

<!-- Approval Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="approvalForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="approvalModalTitle">Confirm Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="request_id" id="modalRequestId">
                    <input type="hidden" name="request_type" id="modalRequestType">
                    <input type="hidden" name="action" id="modalAction">
                    
                    <p id="approvalMessage"></p>
                    
                    <div class="form-group">
                        <label for="comment" class="form-label">Comment</label>
                        <textarea id="comment" name="comment" class="form-control" rows="3" 
                                  placeholder="Add a comment (optional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn" id="modalSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showApprovalModal(requestId, requestType, action, requesterName) {
    document.getElementById('modalRequestId').value = requestId;
    document.getElementById('modalRequestType').value = requestType;
    document.getElementById('modalAction').value = action;
    
    const title = action === 'approve' ? 'Approve Request' : 'Reject Request';
    const message = `Are you sure you want to ${action} the request from ${requesterName}?`;
    const btnClass = action === 'approve' ? 'btn-success' : 'btn-danger';
    const btnText = action === 'approve' ? 'Approve Request' : 'Reject Request';
    
    document.getElementById('approvalModalTitle').textContent = title;
    document.getElementById('approvalMessage').textContent = message;
    document.getElementById('modalSubmitBtn').className = `btn ${btnClass}`;
    document.getElementById('modalSubmitBtn').textContent = btnText;
    
    // Clear comment field
    document.getElementById('comment').value = '';
    
    const modal = document.getElementById('approvalModal');
    modal.style.display = "block";
}

function closeModal() {
    const modal = document.getElementById('approvalModal');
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

// Auto-refresh every 2 minutes
setInterval(function() {
    location.reload();
}, 120000);
</script>

<?php include '../includes/footer.php'; ?>
