<?php
/**
 * IGR (Internal Generated Revenue) Management Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'IGR Management';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Check if user has permission to view IGR
if (!hasPermission('view_igr')) {
    redirect('../pages/dashboard.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' && hasPermission('create_igr')) {
            $date_recorded = $_POST['date_recorded'] ?? '';
            $amount = floatval($_POST['amount'] ?? 0);
            $source = sanitizeInput($_POST['source'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            
            if (empty($date_recorded) || $amount <= 0) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("
                        INSERT INTO igr (bursar_admin_id, date_recorded, amount, source, description, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([$currentUser['id'], $date_recorded, $amount, $source, $description]);
                    $success = 'IGR record added successfully!';
                } catch (Exception $e) {
                    $error = 'Error adding IGR record: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete' && hasPermission('create_igr')) {
            $igr_id = intval($_POST['igr_id'] ?? 0);
            if ($igr_id > 0) {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("DELETE FROM igr WHERE id = ?");
                    $stmt->execute([$igr_id]);
                    $success = 'IGR record deleted successfully!';
                } catch (Exception $e) {
                    $error = 'Error deleting IGR record: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get IGR data
$db = getDB();
$stmt = $db->prepare("
    SELECT igr.*, u.full_name as created_by_name
    FROM igr
    LEFT JOIN users u ON igr.bursar_admin_id = u.id
    ORDER BY igr.date_recorded DESC, igr.created_at DESC
");
$stmt->execute();
$igr_records = $stmt->fetchAll();

// Calculate statistics
$total_records = count($igr_records);
$total_amount = array_sum(array_column($igr_records, 'amount'));
$current_year = date('Y');
$current_year_records = array_filter($igr_records, function($record) use ($current_year) {
    return date('Y', strtotime($record['date_recorded'])) == $current_year;
});
$current_year_amount = array_sum(array_column($current_year_records, 'amount'));

// Monthly data for current year
$monthly_data = [];
for ($i = 1; $i <= 12; $i++) {
    $month_records = array_filter($current_year_records, function($record) use ($i, $current_year) {
        return date('n', strtotime($record['date_recorded'])) == $i;
    });
    $monthly_data[date('M', mktime(0, 0, 0, $i, 1))] = array_sum(array_column($month_records, 'amount'));
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">IGR Management</h2>
                <p class="text-muted mb-0">Manage Internal Generated Revenue records</p>
            </div>
            <?php if (hasPermission('create_igr')): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addIgrModal" onclick="addIgr()">
                <i class="fas fa-plus"></i> Add New IGR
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
                        <h3 class="text-primary mb-1"><?php echo $total_records; ?></h3>
                        <p class="text-muted mb-0">Total Records</p>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-chart-bar fa-2x"></i>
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
                        <p class="text-muted mb-0">Total IGR</p>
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
                        <h3 class="text-info mb-1"><?php echo count($current_year_records); ?></h3>
                        <p class="text-muted mb-0"><?php echo $current_year; ?> Records</p>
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
                        <p class="text-muted mb-0"><?php echo $current_year; ?> IGR</p>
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

<!-- IGR Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">IGR Records</h5>
    </div>
    <div class="card-body">
        <?php if (empty($igr_records)): ?>
            <div class="text-center py-4">
                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No IGR records found</h5>
                <p class="text-muted">Start by adding your first IGR record.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Source</th>
                            <th>Description</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <?php if (hasPermission('create_igr')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($igr_records as $record): ?>
                        <tr>
                            <td>
                                <strong><?php echo date('M d, Y', strtotime($record['date_recorded'])); ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-success fs-6">
                                    ₦<?php echo number_format($record['amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($record['source']): ?>
                                    <?php echo htmlspecialchars($record['source']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Not specified</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($record['description']): ?>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px;" 
                                          title="<?php echo htmlspecialchars($record['description']); ?>">
                                        <?php echo htmlspecialchars($record['description']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">No description</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($record['created_by_name'] ?? 'Unknown'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($record['created_at'])); ?></td>
                            <?php if (hasPermission('create_igr')): ?>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteIgr(<?php echo $record['id']; ?>, '<?php echo date('M d, Y', strtotime($record['date_recorded'])); ?>')">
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

<!-- Add IGR Modal -->
<?php if (hasPermission('create_igr')): ?>
<div class="modal fade" id="addIgrModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Add New IGR Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group mb-3">
                        <label for="date_recorded" class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" id="date_recorded" name="date_recorded" class="form-control" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="amount" class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number" id="amount" name="amount" class="form-control" 
                               step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="source" class="form-label">Source</label>
                        <input type="text" id="source" name="source" class="form-control" 
                               placeholder="e.g., School fees, Consultancy, etc.">
                    </div>
                    
                    <div class="form-group mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('addIgrModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add IGR Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<?php if (hasPermission('create_igr')): ?>
<div class="modal fade" id="deleteIgrModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" id="deleteIgrForm">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="igr_id" id="deleteIgrId">
                    
                    <p>Are you sure you want to delete the IGR record for <strong id="deleteIgrDate"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('deleteIgrModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
<?php if (hasPermission('create_igr')): ?>
function deleteIgr(igrId, date) {
    document.getElementById('deleteIgrId').value = igrId;
    document.getElementById('deleteIgrDate').textContent = date;
    
    var deleteModal = document.getElementById('deleteIgrModal');
    deleteModal.style.display = 'block';
}

// Set max date to today for date_recorded
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('date_recorded').max = today;
});
<?php endif; ?>

function addIgr() {
    const modal = document.getElementById('addIgrModal');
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
