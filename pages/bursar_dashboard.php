<?php
/**
 * Bursar Dashboard Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Bursar Dashboard';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has bursar permissions
if (!hasPermission('approve_bursar')) {
    redirect('../pages/dashboard.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'approve_request') {
            $request_id = intval($_POST['request_id'] ?? 0);
            $request_type = $_POST['request_type'] ?? '';
            $comment = sanitizeInput($_POST['comment'] ?? '');
            
            if ($request_id > 0 && in_array($request_type, ['travel', 'staff', 'contractor'])) {
                try {
                    $db = getDB();
                    $db->beginTransaction();
                    
                    if ($request_type === 'travel') {
                        $stmt = $db->prepare("
                            UPDATE travel_requests 
                            SET status = 'pending_payment_voucher', bursar_approved_at = NOW(), bursar_comment = ?, updated_at = NOW()
                            WHERE id = ? AND status = 'pending_bursar_approval'
                        ");
                    } else {
                        $stmt = $db->prepare("
                            UPDATE staff_contractor_requests 
                            SET status = 'pending_payment_voucher', bursar_approved_at = NOW(), bursar_comment = ?, updated_at = NOW()
                            WHERE id = ? AND status = 'pending_bursar_approval'
                        ");
                    }
                    
                    $stmt->execute([$comment, $request_id]);
                    
                    if ($stmt->rowCount() > 0) {
                        // Log the activity
                        $stmt = $db->prepare("
                            INSERT INTO audit_trail (request_id, request_type, user_id, action, comment, timestamp) 
                            VALUES (?, ?, ?, 'approved', ?, NOW())
                        ");
                        $stmt->execute([$request_id, $request_type, $currentUser['id'], $comment]);
                        
                        $db->commit();
                        $success = 'Request approved successfully!';
                    } else {
                        $db->rollBack();
                        $error = 'Request not found or already processed.';
                    }
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Error approving request: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'create_voucher') {
            $request_id = intval($_POST['request_id'] ?? 0);
            $request_type = $_POST['request_type'] ?? '';
            $amount = floatval($_POST['amount'] ?? 0);
            
            if ($request_id > 0 && $amount > 0) {
                try {
                    $db = getDB();
                    $db->beginTransaction();
                    
                    // Generate voucher number
                    $voucher_number = 'PV' . date('Ymdhis') . str_pad($request_id, 4, '0', STR_PAD_LEFT);
                    
                    // Create payment voucher
                    $stmt = $db->prepare("
                        INSERT INTO payment_vouchers (request_id, request_type, voucher_number, amount, created_by, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, 'pending_audit', NOW())
                    ");
                    $stmt->execute([$request_id, $request_type, $voucher_number, $amount, $currentUser['id']]);
                    
                    // Update request status
                    if ($request_type === 'travel') {
                        $stmt = $db->prepare("
                            UPDATE travel_requests 
                            SET status = 'pending_audit', updated_at = NOW()
                            WHERE id = ?
                        ");
                    } else {
                        $stmt = $db->prepare("
                            UPDATE staff_contractor_requests 
                            SET status = 'pending_audit', updated_at = NOW()
                            WHERE id = ?
                        ");
                    }
                    $stmt->execute([$request_id]);
                    
                    // Log the activity
                    $stmt = $db->prepare("
                        INSERT INTO audit_trail (request_id, request_type, user_id, action, comment, timestamp) 
                        VALUES (?, ?, ?, 'voucher_created', ?, NOW())
                    ");
                    $stmt->execute([$request_id, $request_type, $currentUser['id'], "Payment voucher $voucher_number created"]);
                    
                    $db->commit();
                    $success = "Payment voucher $voucher_number created successfully!";
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Error creating voucher: ' . $e->getMessage();
                }
            }
        }
    }
}

$db = getDB();

// Get pending requests for bursar approval
$stmt = $db->prepare("
    SELECT tr.*, u.full_name, u.username, u.department,
           lta.purpose_of_travel, lta.travel_from, lta.travel_to,
           erf.amount_in_naira, erf.purpose as erf_purpose, erf.name_of_beneficiary,
           'travel' as request_type
    FROM travel_requests tr
    JOIN users u ON tr.user_id = u.id
    LEFT JOIN lta_forms lta ON tr.lta_form_id = lta.id
    LEFT JOIN erf_forms erf ON tr.erf_form_id = erf.id
    WHERE tr.status = 'pending_bursar_approval'
    
    UNION ALL
    
    SELECT scr.id, scr.user_id, NULL as lta_form_id, scr.erf_form_id, scr.status,
           scr.rector_approved_at, scr.rector_comment, scr.bursar_approved_at, scr.bursar_comment,
           scr.auditor_confirmed_at, scr.auditor_comment, scr.payment_approved_at,
           scr.created_at, scr.updated_at,
           u.full_name, u.username, u.department,
           NULL as purpose_of_travel, NULL as travel_from, NULL as travel_to,
           erf.amount_in_naira, erf.purpose as erf_purpose, erf.name_of_beneficiary,
           scr.request_type
    FROM staff_contractor_requests scr
    JOIN users u ON scr.user_id = u.id
    LEFT JOIN erf_forms erf ON scr.erf_form_id = erf.id
    WHERE scr.status = 'pending_bursar_approval'
    
    ORDER BY created_at ASC
");
$stmt->execute();
$pending_requests = $stmt->fetchAll();

// Get requests ready for payment voucher
$stmt = $db->prepare("
    SELECT tr.*, u.full_name, u.username, u.department,
           erf.amount_in_naira, erf.purpose as erf_purpose, erf.name_of_beneficiary,
           'travel' as request_type
    FROM travel_requests tr
    JOIN users u ON tr.user_id = u.id
    LEFT JOIN erf_forms erf ON tr.erf_form_id = erf.id
    WHERE tr.status = 'pending_payment_voucher'
    
    UNION ALL
    
    SELECT scr.id, scr.user_id, NULL as lta_form_id, scr.erf_form_id, scr.status,
           scr.rector_approved_at, scr.rector_comment, scr.bursar_approved_at, scr.bursar_comment,
           scr.auditor_confirmed_at, scr.auditor_comment, scr.payment_approved_at,
           scr.created_at, scr.updated_at,
           u.full_name, u.username, u.department,
           erf.amount_in_naira, erf.purpose as erf_purpose, erf.name_of_beneficiary,
           scr.request_type
    FROM staff_contractor_requests scr
    JOIN users u ON scr.user_id = u.id
    LEFT JOIN erf_forms erf ON scr.erf_form_id = erf.id
    WHERE scr.status = 'pending_payment_voucher'
    
    ORDER BY created_at ASC
");
$stmt->execute();
$voucher_ready = $stmt->fetchAll();

// Get statistics
$stmt = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM travel_requests WHERE status = 'pending_bursar_approval') +
        (SELECT COUNT(*) FROM staff_contractor_requests WHERE status = 'pending_bursar_approval') as pending_approval,
        
        (SELECT COUNT(*) FROM travel_requests WHERE status = 'pending_payment_voucher') +
        (SELECT COUNT(*) FROM staff_contractor_requests WHERE status = 'pending_payment_voucher') as pending_voucher,
        
        (SELECT COUNT(*) FROM payment_vouchers WHERE status = 'pending_audit') as pending_audit,
        
        (SELECT SUM(amount) FROM payment_vouchers WHERE DATE(created_at) = CURDATE()) as today_amount
");
$stmt->execute();
$stats = $stmt->fetch();

// Get recent vouchers
$stmt = $db->prepare("
    SELECT pv.*, u.full_name as requester_name
    FROM payment_vouchers pv
    LEFT JOIN travel_requests tr ON pv.request_id = tr.id AND pv.request_type = 'travel'
    LEFT JOIN staff_contractor_requests scr ON pv.request_id = scr.id AND pv.request_type IN ('staff', 'contractor')
    LEFT JOIN users u ON COALESCE(tr.user_id, scr.user_id) = u.id
    ORDER BY pv.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_vouchers = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Bursar Dashboard</h2>
                <p class="text-muted mb-0">Financial oversight and payment management</p>
            </div>
            <div class="d-flex gap-3">
                <?php if (hasPermission('view_grant')): ?>
                <a href="grants.php" class="btn btn-outline">
                    <i class="fas fa-gift"></i> Grants
                </a>
                <?php endif; ?>
                <?php if (hasPermission('view_igr')): ?>
                <a href="igr.php" class="btn btn-outline">
                    <i class="fas fa-chart-bar"></i> IGR
                </a>
                <?php endif; ?>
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
                        <h3 class="text-warning mb-1"><?php echo $stats['pending_approval'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Pending Approval</p>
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
                        <h3 class="text-info mb-1"><?php echo $stats['pending_voucher'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Ready for Voucher</p>
                    </div>
                    <div class="text-info">
                        <i class="fas fa-file-invoice fa-2x"></i>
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
                        <h3 class="text-primary mb-1"><?php echo $stats['pending_audit'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Pending Audit</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-search fa-2x"></i>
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
                        <h3 class="text-success mb-1">₦<?php echo number_format($stats['today_amount'] ?? 0, 2); ?></h3>
                        <p class="text-muted mb-0">Today's Amount</p>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-money-bill-wave fa-2x"></i>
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

<!-- Pending Requests for Approval -->
<?php if (!empty($pending_requests)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-clock me-2"></i>Requests Pending Bursar Approval
        </h5>
    </div>
    <div class="card-body">
        <?php foreach ($pending_requests as $request): ?>
        <div class="border rounded p-4 mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-3">
                        <strong>Request #<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                        <span class="badge badge-<?php echo $request['request_type'] === 'travel' ? 'primary' : 'info'; ?> ms-2">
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
                            <strong>Amount:</strong><br>
                            <span class="h5 text-primary">₦<?php echo number_format($request['amount_in_naira'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Purpose:</strong><br>
                        <div class="bg-light p-2 rounded">
                            <?php echo nl2br(htmlspecialchars($request['erf_purpose'] ?: 'N/A')); ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-success" 
                                onclick="approveRequest(<?php echo $request['id']; ?>, '<?php echo $request['request_type']; ?>', '<?php echo htmlspecialchars($request['full_name']); ?>')">
                            <i class="fas fa-check"></i> Approve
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

<!-- Ready for Payment Voucher -->
<?php if (!empty($voucher_ready)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-file-invoice me-2"></i>Ready for Payment Voucher
        </h5>
    </div>
    <div class="card-body">
        <?php foreach ($voucher_ready as $request): ?>
        <div class="border rounded p-4 mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-3">
                        <strong>Request #<?php echo str_pad($request['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                        <span class="badge badge-success ms-2">Approved by Bursar</span>
                    </h6>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Beneficiary:</strong><br>
                            <?php echo htmlspecialchars($request['name_of_beneficiary'] ?: $request['full_name']); ?>
                        </div>
                        <div class="col-sm-6">
                            <strong>Amount:</strong><br>
                            <span class="h5 text-success">₦<?php echo number_format($request['amount_in_naira'] ?? 0, 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-primary" 
                                onclick="createVoucher(<?php echo $request['id']; ?>, '<?php echo $request['request_type']; ?>', <?php echo $request['amount_in_naira'] ?? 0; ?>)">
                            <i class="fas fa-plus"></i> Create Voucher
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Recent Payment Vouchers -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-history me-2"></i>Recent Payment Vouchers
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_vouchers)): ?>
            <div class="text-center py-4">
                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No vouchers created yet</h5>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Voucher Number</th>
                            <th>Requester</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_vouchers as $voucher): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($voucher['voucher_number']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($voucher['requester_name'] ?? 'Unknown'); ?></td>
                            <td>
                                <span class="badge badge-success">
                                    ₦<?php echo number_format($voucher['amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $voucher['status'] === 'pending_audit' ? 'warning' : 'success'; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $voucher['status'])); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($voucher['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Approval Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="approvalForm">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="approve_request">
                    <input type="hidden" name="request_id" id="approvalRequestId">
                    <input type="hidden" name="request_type" id="approvalRequestType">
                    
                    <p id="approvalMessage"></p>
                    
                    <div class="form-group">
                        <label for="approvalComment" class="form-label">Comment</label>
                        <textarea id="approvalComment" name="comment" class="form-control" rows="3" 
                                  placeholder="Add a comment (optional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('approvalModal');">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Voucher Creation Modal -->
<div class="modal fade" id="voucherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="voucherForm">
                <div class="modal-header">
                    <h5 class="modal-title">Create Payment Voucher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="create_voucher">
                    <input type="hidden" name="request_id" id="voucherRequestId">
                    <input type="hidden" name="request_type" id="voucherRequestType">
                    
                    <p id="voucherMessage"></p>
                    
                    <div class="form-group">
                        <label for="voucherAmount" class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number" id="voucherAmount" name="amount" class="form-control" 
                               step="0.01" min="0" required readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('voucherModal');">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Voucher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveRequest(requestId, requestType, requesterName) {
    document.getElementById('approvalRequestId').value = requestId;
    document.getElementById('approvalRequestType').value = requestType;
    document.getElementById('approvalMessage').textContent = 
        `Are you sure you want to approve the ${requestType} request from ${requesterName}?`;
    document.getElementById('approvalComment').value = '';
    
    const modal = document.getElementById('approvalModal');
    modal.style.display = "block";
}

function createVoucher(requestId, requestType, amount) {
    document.getElementById('voucherRequestId').value = requestId;
    document.getElementById('voucherRequestType').value = requestType;
    document.getElementById('voucherAmount').value = amount;
    document.getElementById('voucherMessage').textContent = 
        `Create payment voucher for request #${String(requestId).padStart(4, '0')}?`;
    
    const modal = document.getElementById('voucherModal');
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

<?php include '../includes/footer.php'; ?>
