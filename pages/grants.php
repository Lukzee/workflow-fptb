<?php
/**
 * Grants Management Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Grants Management';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has permission to view grants
if (!hasPermission('view_grant')) {
    redirect('../pages/dashboard.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' && hasPermission('create_grant')) {
            $organization = sanitizeInput($_POST['organization'] ?? '');
            $amount = floatval($_POST['amount'] ?? 0);
            $date_received = $_POST['date_received'] ?? '';
            $description = sanitizeInput($_POST['description'] ?? '');
            
            if (empty($organization) || $amount <= 0 || empty($date_received)) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("
                        INSERT INTO grant_received (bursar_admin_id, organization, amount, date_received, description, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([$currentUser['id'], $organization, $amount, $date_received, $description]);
                    $success = 'Grant record added successfully!';
                } catch (Exception $e) {
                    $error = 'Error adding grant record: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete' && hasPermission('create_grant')) {
            $grant_id = intval($_POST['grant_id'] ?? 0);
            if ($grant_id > 0) {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("DELETE FROM grant_received WHERE id = ?");
                    $stmt->execute([$grant_id]);
                    $success = 'Grant record deleted successfully!';
                } catch (Exception $e) {
                    $error = 'Error deleting grant record: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get grants data
$db = getDB();
$stmt = $db->prepare("
    SELECT gr.*, u.full_name as created_by_name
    FROM grant_received gr
    LEFT JOIN users u ON gr.bursar_admin_id = u.id
    ORDER BY gr.created_at DESC
");
$stmt->execute();
$grants = $stmt->fetchAll();

// Calculate statistics
$total_grants = count($grants);
$total_amount = array_sum(array_column($grants, 'amount'));
$current_year = date('Y');
$current_year_grants = array_filter($grants, function($grant) use ($current_year) {
    return date('Y', strtotime($grant['date_received'])) == $current_year;
});
$current_year_amount = array_sum(array_column($current_year_grants, 'amount'));

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Grants Management</h2>
                <p class="text-muted mb-0">Manage grant received records</p>
            </div>
            <?php if (hasPermission('create_grant')): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGrantModal" onclick="showGrantModal();">
                <i class="fas fa-plus"></i> Add New Grant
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
                        <h3 class="text-primary mb-1"><?php echo $total_grants; ?></h3>
                        <p class="text-muted mb-0">Total Grants</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-gift fa-2x"></i>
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
                        <h3 class="text-success mb-1">₦<?php echo number_format($total_amount, 2); ?></h3>
                        <p class="text-muted mb-0">Total Amount</p>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-money-bill-wave fa-2x"></i>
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
                        <h3 class="text-info mb-1"><?php echo count($current_year_grants); ?></h3>
                        <p class="text-muted mb-0"><?php echo $current_year; ?> Grants</p>
                    </div>
                    <div class="text-info">
                        <i class="fas fa-calendar-alt fa-2x"></i>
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
                        <h3 class="text-warning mb-1">₦<?php echo number_format($current_year_amount, 2); ?></h3>
                        <p class="text-muted mb-0"><?php echo $current_year; ?> Amount</p>
                    </div>
                    <div class="text-warning">
                        <i class="fas fa-chart-line fa-2x"></i>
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

<!-- Grants Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Grant Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($grants)): ?>
            <div class="text-center py-4">
                <i class="fas fa-gift fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No grant records found</h5>
                <p class="text-muted">Start by adding your first grant record.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Organization</th>
                            <th>Amount</th>
                            <th>Date Received</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <?php if (hasPermission('create_grant')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grants as $grant): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($grant['organization']); ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-success fs-6">
                                    ₦<?php echo number_format($grant['amount'], 2); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($grant['date_received'])); ?></td>
                            <td>
                                <?php if ($grant['description']): ?>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px;" 
                                          title="<?php echo htmlspecialchars($grant['description']); ?>">
                                        <?php echo htmlspecialchars($grant['description']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">No description</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($grant['created_by_name'] ?? 'Unknown'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($grant['created_at'])); ?></td>
                            <?php if (hasPermission('create_grant')): ?>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteGrant(<?php echo $grant['id']; ?>, '<?php echo htmlspecialchars($grant['organization']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Grant Modal -->
<?php if (hasPermission('create_grant')): ?>
<div class="modal fade" id="addGrantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Grant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group mb-3">
                        <label for="organization" class="form-label">Organization <span class="text-danger">*</span></label>
                        <input type="text" id="organization" name="organization" class="form-control" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="amount" class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number" id="amount" name="amount" class="form-control" 
                               step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="date_received" class="form-label">Date Received <span class="text-danger">*</span></label>
                        <input type="date" id="date_received" name="date_received" class="form-control" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('addGrantModal');">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Grant</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<?php if (hasPermission('create_grant')): ?>
<div class="modal fade" id="deleteGrantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="deleteGrantForm">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="grant_id" id="deleteGrantId">
                    
                    <p>Are you sure you want to delete the grant from <strong id="deleteGrantOrg"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('deleteGrantModal');">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Grant</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
<?php if (hasPermission('create_grant')): ?>
function deleteGrant(grantId, organization) {
    document.getElementById('deleteGrantId').value = grantId;
    document.getElementById('deleteGrantOrg').textContent = organization;
    
    var deleteModal = document.getElementById('deleteGrantModal');
    deleteModal.style.display = "block";
}

// Set max date to today for date_received
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('date_received').max = today;
});
<?php endif; ?>

function showGrantModal() {
    const modal = document.getElementById('addGrantModal');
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
