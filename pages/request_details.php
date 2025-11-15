<?php
/**
 * Request Details Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Request Details';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Get request parameters
$request_id = intval($_GET['id'] ?? 0);
$request_type = $_GET['type'] ?? '';
$voucher_id = intval($_GET['voucher_id'] ?? 0);

if ($request_id <= 0 && $voucher_id <= 0) {
    redirect('../pages/dashboard.php');
}

$db = getDB();
$request_data = null;
$audit_trail = [];
$payment_vouchers = [];

try {
    if ($voucher_id > 0) {
        // Get voucher details
        $stmt = $db->prepare("
            SELECT pv.*, 
                   CASE 
                       WHEN pv.request_type = 'travel' THEN u_travel.full_name
                       ELSE u_staff.full_name
                   END as requester_name,
                   CASE 
                       WHEN pv.request_type = 'travel' THEN u_travel.email
                       ELSE u_staff.email
                   END as requester_email,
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
            WHERE pv.id = ?
        ");
        $stmt->execute([$voucher_id]);
        $voucher_data = $stmt->fetch();
        
        if (!$voucher_data) {
            $error = 'Voucher not found.';
        } else {
            $request_id = $voucher_data['request_id'];
            $request_type = $voucher_data['request_type'];
        }
    }
    
    if ($request_id > 0) {
        // Determine request type if not provided
        if (empty($request_type)) {
            $stmt = $db->prepare("SELECT 'travel' as type FROM travel_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            if ($stmt->fetch()) {
                $request_type = 'travel';
            } else {
                $stmt = $db->prepare("SELECT request_type FROM staff_contractor_requests WHERE id = ?");
                $stmt->execute([$request_id]);
                $result = $stmt->fetch();
                if ($result) {
                    $request_type = $result['request_type'];
                }
            }
        }
        
        // Get request details based on type
        if ($request_type === 'travel') {
            $stmt = $db->prepare("
                SELECT tr.*, u.full_name, u.username, u.email, u.department,
                       lta.issued_to, lta.rank_position, lta.grade_level, lta.purpose_of_travel,
                       lta.travel_from, lta.travel_to, lta.date_of_travel, lta.date_of_return,
                       lta.contact_address, lta.mode_of_travel, lta.touring_advance_required,
                       erf.name_of_beneficiary, erf.name_of_bank, erf.account_number,
                       erf.sort_code_number, erf.telephone_number, erf.email_address as erf_email,
                       erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_word,
                       erf.signature_of_hod_unit, erf.approved_not_approved, erf.rector_comment,
                       erf.rector_signature
                FROM travel_requests tr
                JOIN users u ON tr.user_id = u.id
                LEFT JOIN lta_forms lta ON tr.lta_form_id = lta.id
                LEFT JOIN erf_forms erf ON tr.erf_form_id = erf.id
                WHERE tr.id = ?
            ");
            $stmt->execute([$request_id]);
            $request_data = $stmt->fetch();
        } else {
            $stmt = $db->prepare("
                SELECT scr.*, u.full_name, u.username, u.email, u.department,
                       erf.name_of_beneficiary, erf.name_of_bank, erf.account_number,
                       erf.sort_code_number, erf.telephone_number, erf.email_address as erf_email,
                       erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_word,
                       erf.signature_of_hod_unit, erf.approved_not_approved, erf.rector_comment,
                       erf.rector_signature
                FROM staff_contractor_requests scr
                JOIN users u ON scr.user_id = u.id
                LEFT JOIN erf_forms erf ON scr.erf_form_id = erf.id
                WHERE scr.id = ?
            ");
            $stmt->execute([$request_id]);
            $request_data = $stmt->fetch();
        }
        
        if (!$request_data) {
            $error = 'Request not found.';
        } else {
            // Get audit trail
            $stmt = $db->prepare("
                SELECT at.*, u.full_name, u.username, r.role_name
                FROM audit_trail at
                LEFT JOIN users u ON at.user_id = u.id
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE at.request_id = ? AND at.request_type = ?
                ORDER BY at.timestamp ASC
            ");
            $stmt->execute([$request_id, $request_type]);
            $audit_trail = $stmt->fetchAll();
            
            // Get payment vouchers
            $stmt = $db->prepare("
                SELECT pv.*, u.full_name as created_by_name
                FROM payment_vouchers pv
                LEFT JOIN users u ON pv.created_by = u.id
                WHERE pv.request_id = ? AND pv.request_type = ?
                ORDER BY pv.created_at DESC
            ");
            $stmt->execute([$request_id, $request_type]);
            $payment_vouchers = $stmt->fetchAll();
        }
    }
} catch (Exception $e) {
    $error = 'Error loading request details: ' . $e->getMessage();
}

// Check if user can view this request
if ($request_data && !canViewRequest($currentUser, $request_data, $request_type)) {
    redirect('../pages/dashboard.php');
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Request Details</h2>
                <p class="text-muted mb-0">
                    <?php if ($voucher_id > 0): ?>
                        Payment Voucher #<?php echo htmlspecialchars($voucher_data['voucher_number'] ?? ''); ?>
                    <?php else: ?>
                        <?php echo ucfirst($request_type); ?> Request #<?php echo str_pad($request_id, 4, '0', STR_PAD_LEFT); ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="d-flex gap-3">
                <a href="javascript:history.back()" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <?php if ($request_data && canEditRequest($currentUser, $request_data, $request_type)): ?>
                <a href="edit_request.php?id=<?php echo $request_id; ?>&type=<?php echo $request_type; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Request
                </a>
                <?php endif; ?>
                <button type="button" class="btn btn-outline" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php else: ?>

<!-- Request Status -->
<div class="card mb-6">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h5 class="mb-2">
                    <?php echo ucfirst($request_type); ?> Request 
                    <span class="badge badge-<?php echo getStatusColor($request_data['status']); ?> ms-2">
                        <?php echo ucfirst(str_replace('_', ' ', $request_data['status'])); ?>
                    </span>
                </h5>
                <p class="text-muted mb-0">
                    Submitted on <?php echo date('M d, Y H:i', strtotime($request_data['created_at'])); ?>
                    by <?php echo htmlspecialchars($request_data['full_name']); ?>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <h4 class="text-primary mb-0">₦<?php echo number_format($request_data['amount_in_naira'] ?? 0, 2); ?></h4>
                <small class="text-muted">Requested Amount</small>
            </div>
        </div>
    </div>
</div>

<!-- Request Information -->
<div class="row mb-6">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Requester Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['full_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Username:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['username']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Department:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['department'] ?: 'N/A'); ?></td>
                    </tr>
                    <?php if ($request_type === 'travel' && $request_data['rank_position']): ?>
                    <tr>
                        <td><strong>Rank:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['rank_position']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($request_type === 'travel' && $request_data['grade_level']): ?>
                    <tr>
                        <td><strong>Grade Level:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['grade_level']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Payment Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Beneficiary:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['name_of_beneficiary'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Bank:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['name_of_bank'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Account Number:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['account_number'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Sort Code:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['sort_code_number'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Amount:</strong></td>
                        <td>
                            <strong>₦<?php echo number_format($request_data['amount_in_naira'] ?? 0, 2); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($request_data['amount_in_word'] ?: 'N/A'); ?></small>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Travel Specific Information -->
<?php if ($request_type === 'travel'): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">Travel Information</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>From:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['travel_from'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>To:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['travel_to'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Travel Date:</strong></td>
                        <td><?php echo $request_data['date_of_travel'] ? date('M d, Y', strtotime($request_data['date_of_travel'])) : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Return Date:</strong></td>
                        <td><?php echo $request_data['date_of_return'] ? date('M d, Y', strtotime($request_data['date_of_return'])) : 'N/A'; ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Mode of Travel:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['mode_of_travel'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Contact Address:</strong></td>
                        <td><?php echo htmlspecialchars($request_data['contact_address'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Touring Advance:</strong></td>
                        <td><?php echo $request_data['touring_advance_required'] ? 'Required' : 'Not Required'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php if ($request_data['purpose_of_travel']): ?>
        <div class="mt-3">
            <strong>Purpose of Travel:</strong>
            <div class="bg-light p-3 rounded mt-2">
                <?php echo nl2br(htmlspecialchars($request_data['purpose_of_travel'])); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Purpose -->
<?php if ($request_data['erf_purpose']): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">Purpose</h5>
    </div>
    <div class="card-body">
        <div class="bg-light p-3 rounded">
            <?php echo nl2br(htmlspecialchars($request_data['erf_purpose'])); ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Payment Vouchers -->
<?php if (!empty($payment_vouchers)): ?>
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title mb-0">Payment Vouchers</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Voucher Number</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Created</th>
                        <th>Comment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payment_vouchers as $voucher): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($voucher['voucher_number']); ?></strong></td>
                        <td>
                            <span class="badge badge-success">
                                ₦<?php echo number_format($voucher['amount'], 2); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo getVoucherStatusColor($voucher['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $voucher['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($voucher['created_by_name'] ?? 'Unknown'); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($voucher['created_at'])); ?></td>
                        <td>
                            <?php if ($voucher['auditor_comment']): ?>
                                <span class="text-truncate d-inline-block" style="max-width: 200px;" 
                                      title="<?php echo htmlspecialchars($voucher['auditor_comment']); ?>">
                                    <?php echo htmlspecialchars($voucher['auditor_comment']); ?>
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
    </div>
</div>
<?php endif; ?>

<!-- Audit Trail -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Request Timeline</h5>
    </div>
    <div class="card-body">
        <?php if (empty($audit_trail)): ?>
            <div class="text-center py-4">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No activity recorded</h5>
            </div>
        <?php else: ?>
            <div class="timeline">
                <?php foreach ($audit_trail as $activity): ?>
                <div class="timeline-item">
                    <div class="timeline-marker bg-<?php echo getActionColor($activity['action']); ?>">
                        <i class="fas fa-<?php echo getActionIcon($activity['action']); ?>"></i>
                    </div>
                    <div class="timeline-content">
                        <h6 class="mb-1">
                            <?php echo ucfirst($activity['action']); ?>
                            <small class="text-muted">
                                by <?php echo htmlspecialchars($activity['full_name'] ?? $activity['username'] ?? 'System'); ?>
                                (<?php echo ucfirst(str_replace('_', ' ', $activity['role_name'] ?? 'Unknown')); ?>)
                            </small>
                        </h6>
                        <p class="text-muted mb-1"><?php echo date('M d, Y H:i', strtotime($activity['timestamp'])); ?></p>
                        <?php if ($activity['comment']): ?>
                        <div class="bg-light p-2 rounded">
                            <?php echo nl2br(htmlspecialchars($activity['comment'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
    margin-bottom: 30px;
}

.timeline-marker {
    position: absolute;
    left: -22px;
    top: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
}

.timeline-content {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 3px solid #dee2e6;
}

@media print {
    .btn, .no-print { display: none !important; }
    .card { border: 1px solid #000 !important; }
    body { font-size: 12px; }
    h1, h2, h3, h4, h5, h6 { color: #000 !important; }
}
</style>

<?php
// Helper functions
function canViewRequest($user, $request, $type) {
    $role = $user['role_name'] ?? '';
    $userId = $user['id'] ?? 0;
    $requestUserId = $request['user_id'] ?? 0;
    
    // Super admin and admin can view all
    if (in_array($role, ['super_admin', 'admin'])) {
        return true;
    }
    
    // Users can view their own requests
    if ($userId === $requestUserId) {
        return true;
    }
    
    // Role-based permissions
    if (in_array($role, ['rector', 'bursar_admin', 'bursar_staff', 'auditor_admin', 'auditor_staff'])) {
        return true;
    }
    
    return false;
}

function canEditRequest($user, $request, $type) {
    $role = $user['role'] ?? '';
    $userId = $user['id'] ?? 0;
    $requestUserId = $request['user_id'] ?? 0;
    $status = $request['status'] ?? '';
    
    // Only the requester can edit their own pending requests
    if ($userId === $requestUserId && $status === 'pending_rector_approval') {
        return true;
    }
    
    return false;
}

function getStatusColor($status) {
    switch ($status) {
        case 'pending_rector_approval':
        case 'pending_bursar_approval':
        case 'pending_payment_voucher':
        case 'pending_audit':
            return 'warning';
        case 'payment_approved':
            return 'success';
        case 'rejected':
            return 'danger';
        default:
            return 'secondary';
    }
}

function getVoucherStatusColor($status) {
    switch ($status) {
        case 'pending_audit':
            return 'warning';
        case 'confirmed':
            return 'success';
        case 'queried':
            return 'info';
        default:
            return 'secondary';
    }
}

function getActionColor($action) {
    switch (strtolower($action)) {
        case 'submitted':
            return 'primary';
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'confirmed':
            return 'success';
        case 'queried':
            return 'warning';
        default:
            return 'info';
    }
}

function getActionIcon($action) {
    switch (strtolower($action)) {
        case 'submitted':
            return 'paper-plane';
        case 'approved':
            return 'check';
        case 'rejected':
            return 'times';
        case 'confirmed':
            return 'check-circle';
        case 'queried':
            return 'question-circle';
        default:
            return 'info-circle';
    }
}

include '../includes/footer.php';
?>
