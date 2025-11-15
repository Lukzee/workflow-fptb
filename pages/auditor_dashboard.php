<?php
/**
 * Auditor Dashboard Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Auditor Dashboard';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has auditor permissions
if (!hasPermission('confirm_audit')) {
    redirect('../pages/dashboard.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $voucher_id = intval($_POST['voucher_id'] ?? 0);
        $comment = sanitizeInput($_POST['comment'] ?? '');
        
        if ($voucher_id > 0 && in_array($action, ['confirm', 'query'])) {
            try {
                $db = getDB();
                $db->beginTransaction();
                
                $status = $action === 'confirm' ? 'confirmed' : 'queried';
                
                // Update payment voucher
                $stmt = $db->prepare("
                    UPDATE payment_vouchers 
                    SET status = ?, auditor_comment = ?, updated_at = NOW()
                    WHERE id = ? AND status = 'pending_audit'
                ");
                $stmt->execute([$status, $comment, $voucher_id]);
                
                if ($stmt->rowCount() > 0) {
                    // Get voucher details for request update
                    $stmt = $db->prepare("SELECT request_id, request_type FROM payment_vouchers WHERE id = ?");
                    $stmt->execute([$voucher_id]);
                    $voucher = $stmt->fetch();
                    
                    if ($voucher && $action === 'confirm') {
                        // Update request status to payment approved
                        if ($voucher['request_type'] === 'travel') {
                            $stmt = $db->prepare("
                                UPDATE travel_requests 
                                SET status = 'payment_approved', auditor_confirmed_at = NOW(), auditor_comment = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                        } else {
                            $stmt = $db->prepare("
                                UPDATE staff_contractor_requests 
                                SET status = 'payment_approved', auditor_confirmed_at = NOW(), auditor_comment = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                        }
                        $stmt->execute([$comment, $voucher['request_id']]);
                    }
                    
                    // Log the activity
                    $stmt = $db->prepare("
                        INSERT INTO audit_trail (request_id, request_type, user_id, action, comment, timestamp) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $voucher['request_id'] ?? null, 
                        $voucher['request_type'] ?? 'voucher', 
                        $currentUser['id'], 
                        $action === 'confirm' ? 'confirmed' : 'queried', 
                        $comment
                    ]);
                    
                    $db->commit();
                    $success = 'Payment voucher ' . ($action === 'confirm' ? 'confirmed' : 'queried') . ' successfully!';
                } else {
                    $db->rollBack();
                    $error = 'Voucher not found or already processed.';
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Error processing voucher: ' . $e->getMessage();
            }
        } else {
            $error = 'Invalid request data.';
        }
    }
}

$db = getDB();

// Get pending payment vouchers
$stmt = $db->prepare("
    SELECT pv.*, 
           CASE 
               WHEN pv.request_type = 'travel' THEN u_travel.full_name
               ELSE u_staff.full_name
           END as requester_name,
           CASE 
               WHEN pv.request_type = 'travel' THEN u_travel.department
               ELSE u_staff.department
           END as requester_department,
           CASE 
               WHEN pv.request_type = 'travel' THEN erf_travel.name_of_beneficiary
               ELSE erf_staff.name_of_beneficiary
           END as beneficiary_name,
           CASE 
               WHEN pv.request_type = 'travel' THEN erf_travel.purpose
               ELSE erf_staff.purpose
           END as purpose,
           creator.full_name as created_by_name
    FROM payment_vouchers pv
    LEFT JOIN travel_requests tr ON pv.request_id = tr.id AND pv.request_type = 'travel'
    LEFT JOIN staff_contractor_requests scr ON pv.request_id = scr.id AND pv.request_type IN ('staff', 'contractor')
    LEFT JOIN users u_travel ON tr.user_id = u_travel.id
    LEFT JOIN users u_staff ON scr.user_id = u_staff.id
    LEFT JOIN erf_forms erf_travel ON tr.erf_form_id = erf_travel.id
    LEFT JOIN erf_forms erf_staff ON scr.erf_form_id = erf_staff.id
    LEFT JOIN users creator ON pv.created_by = creator.id
    WHERE pv.status = 'pending_audit'
    ORDER BY pv.created_at ASC
");
$stmt->execute();
$pending_vouchers = $stmt->fetchAll();

// Get audit statistics
$stmt = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM payment_vouchers WHERE status = 'pending_audit') as pending_audit,
        (SELECT COUNT(*) FROM payment_vouchers WHERE status = 'confirmed') as total_confirmed,
        (SELECT COUNT(*) FROM payment_vouchers WHERE status = 'queried') as total_queried,
        (SELECT COUNT(*) FROM audit_trail WHERE user_id = ? AND action IN ('confirmed', 'queried') AND DATE(timestamp) = CURDATE()) as today_processed,
        (SELECT SUM(amount) FROM payment_vouchers WHERE status = 'confirmed' AND DATE(updated_at) = CURDATE()) as today_confirmed_amount
    FROM dual
");
$stmt->execute([$currentUser['id']]);
$stats = $stmt->fetch();

// Get recent audit activities
$stmt = $db->prepare("
    SELECT pv.*, 
           CASE 
               WHEN pv.request_type = 'travel' THEN u_travel.full_name
               ELSE u_staff.full_name
           END as requester_name,
           creator.full_name as created_by_name
    FROM payment_vouchers pv
    LEFT JOIN travel_requests tr ON pv.request_id = tr.id AND pv.request_type = 'travel'
    LEFT JOIN staff_contractor_requests scr ON pv.request_id = scr.id AND pv.request_type IN ('staff', 'contractor')
    LEFT JOIN users u_travel ON tr.user_id = u_travel.id
    LEFT JOIN users u_staff ON scr.user_id = u_staff.id
    LEFT JOIN users creator ON pv.created_by = creator.id
    WHERE pv.status IN ('confirmed', 'queried')
    ORDER BY pv.updated_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_activities = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Auditor Dashboard</h2>
                <p class="text-muted mb-0">Payment voucher audit and verification</p>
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
                        <h3 class="text-warning mb-1"><?php echo $stats['pending_audit'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Pending Audit</p>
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
                        <h3 class="text-success mb-1"><?php echo $stats['total_confirmed'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Confirmed</p>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-check fa-2x"></i>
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
                        <h3 class="text-info mb-1"><?php echo $stats['total_queried'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Total Queried</p>
                    </div>
                    <div class="text-info">
                        <i class="fas fa-question fa-2x"></i>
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
                        <h3 class="text-primary mb-1"><?php echo $stats['today_processed'] ?? 0; ?></h3>
                        <p class="text-muted mb-0">Today Processed</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-tasks fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Confirmed Amount -->
<?php if (($stats['today_confirmed_amount'] ?? 0) > 0): ?>
<div class="alert alert-success">
    <i class="fas fa-money-bill-wave"></i>
    <strong>Today's Confirmed Amount:</strong> ₦<?php echo number_format($stats['today_confirmed_amount'], 2); ?>
</div>
<?php endif; ?>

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

<!-- Pending Payment Vouchers -->
<?php if (!empty($pending_vouchers)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-search me-2"></i>Payment Vouchers Pending Audit
        </h5>
    </div>
    <div class="card-body">
        <?php foreach ($pending_vouchers as $voucher): ?>
        <div class="border rounded p-4 mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="mb-3">
                        <strong>Voucher #<?php echo htmlspecialchars($voucher['voucher_number']); ?></strong>
                        <span class="badge badge-warning ms-2">Pending Audit</span>
                    </h6>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Requester:</strong><br>
                            <?php echo htmlspecialchars($voucher['requester_name'] ?? 'Unknown'); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($voucher['requester_department'] ?? 'N/A'); ?></small>
                        </div>
                        <div class="col-sm-6">
                            <strong>Amount:</strong><br>
                            <span class="h5 text-primary">₦<?php echo number_format($voucher['amount'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <strong>Beneficiary:</strong><br>
                            <?php echo htmlspecialchars($voucher['beneficiary_name'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-sm-6">
                            <strong>Created By:</strong><br>
                            <?php echo htmlspecialchars($voucher['created_by_name'] ?? 'Unknown'); ?><br>
                            <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($voucher['created_at'])); ?></small>
                        </div>
                    </div>
                    
                    <?php if ($voucher['purpose']): ?>
                    <div class="mb-3">
                        <strong>Purpose:</strong><br>
                        <div class="bg-light p-2 rounded">
                            <?php echo nl2br(htmlspecialchars($voucher['purpose'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-success" 
                                onclick="auditVoucher(<?php echo $voucher['id']; ?>, 'confirm', '<?php echo htmlspecialchars($voucher['voucher_number']); ?>')">
                            <i class="fas fa-check"></i> Confirm
                        </button>
                        <button type="button" class="btn btn-warning" 
                                onclick="auditVoucher(<?php echo $voucher['id']; ?>, 'query', '<?php echo htmlspecialchars($voucher['voucher_number']); ?>')">
                            <i class="fas fa-question"></i> Query
                        </button>
                        <a href="request_details.php?voucher_id=<?php echo $voucher['id']; ?>" class="btn btn-outline">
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

<!-- No Pending Vouchers -->
<?php if (empty($pending_vouchers)): ?>
<div class="card mb-6">
    <div class="card-body text-center py-5">
        <i class="fas fa-check-circle fa-4x text-success mb-4"></i>
        <h4 class="text-muted">All Caught Up!</h4>
        <p class="text-muted">There are no payment vouchers pending audit at this time.</p>
    </div>
</div>
<?php endif; ?>

<!-- Recent Audit Activities -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-history me-2"></i>Recent Audit Activities
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_activities)): ?>
            <div class="text-center py-4">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No recent activities</h5>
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
                            <th>Processed</th>
                            <th>Comment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($activity['voucher_number']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($activity['requester_name'] ?? 'Unknown'); ?></td>
                            <td>
                                <span class="badge badge-success">
                                    ₦<?php echo number_format($activity['amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $activity['status'] === 'confirmed' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($activity['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($activity['updated_at'])); ?></td>
                            <td>
                                <?php if ($activity['auditor_comment']): ?>
                                    <span class="text-truncate d-inline-block" style="max-width: 150px;" 
                                          title="<?php echo htmlspecialchars($activity['auditor_comment']); ?>">
                                        <?php echo htmlspecialchars($activity['auditor_comment']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Audit Modal -->
<div class="modal fade" id="auditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="auditForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="auditModalTitle">Audit Voucher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="voucher_id" id="auditVoucherId">
                    <input type="hidden" name="action" id="auditAction">
                    
                    <p id="auditMessage"></p>
                    
                    <div class="form-group">
                        <label for="auditComment" class="form-label">Comment</label>
                        <textarea id="auditComment" name="comment" class="form-control" rows="3" 
                                  placeholder="Add audit comment (optional for confirmation, required for query)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal();">Cancel</button>
                    <button type="submit" class="btn" id="auditSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function auditVoucher(voucherId, action, voucherNumber) {
    document.getElementById('auditVoucherId').value = voucherId;
    document.getElementById('auditAction').value = action;
    
    const title = action === 'confirm' ? 'Confirm Voucher' : 'Query Voucher';
    const message = `Are you sure you want to ${action} voucher ${voucherNumber}?`;
    const btnClass = action === 'confirm' ? 'btn-success' : 'btn-warning';
    const btnText = action === 'confirm' ? 'Confirm Voucher' : 'Query Voucher';
    
    document.getElementById('auditModalTitle').textContent = title;
    document.getElementById('auditMessage').textContent = message;
    document.getElementById('auditSubmitBtn').className = `btn ${btnClass}`;
    document.getElementById('auditSubmitBtn').textContent = btnText;
    
    // Clear comment field
    document.getElementById('auditComment').value = '';
    
    // Make comment required for queries
    document.getElementById('auditComment').required = action === 'query';
    
    const modal = document.getElementById('auditModal');
    modal.style.display = "block";
}

function closeModal() {
    const modal = document.getElementById('auditModal');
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
