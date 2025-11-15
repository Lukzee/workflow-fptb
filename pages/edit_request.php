<?php
/**
 * Edit Request Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Edit Request';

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

if ($request_id <= 0) {
    redirect('../pages/dashboard.php');
}

$db = getDB();
$request_data = null;

try {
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
                   lta.issued_to, lta.rank, lta.grade_level, lta.purpose_of_travel,
                   lta.travel_from, lta.travel_to, lta.date_of_travel, lta.date_of_return,
                   lta.contact_address, lta.mode_of_travel, lta.touring_advance_required,
                   erf.name_of_beneficiary, erf.name_of_bank, erf.account_number,
                   erf.sort_code_number, erf.telephone_number, erf.email_address as erf_email,
                   erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_words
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
                   erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_words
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
    } elseif ($request_data['user_id'] !== $currentUser['id']) {
        $error = 'You can only edit your own requests.';
    } elseif ($request_data['status'] !== 'pending_rector_approval') {
        $error = 'You can only edit requests that are pending rector approval.';
    }
} catch (Exception $e) {
    $error = 'Error loading request: ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        try {
            $db->beginTransaction();
            
            // Update ERF form
            $erf_data = [
                'name_of_beneficiary' => sanitizeInput($_POST['name_of_beneficiary'] ?? ''),
                'name_of_bank' => sanitizeInput($_POST['name_of_bank'] ?? ''),
                'account_number' => sanitizeInput($_POST['account_number'] ?? ''),
                'sort_code_number' => sanitizeInput($_POST['sort_code_number'] ?? ''),
                'telephone_number' => sanitizeInput($_POST['telephone_number'] ?? ''),
                'email_address' => sanitizeInput($_POST['email_address'] ?? ''),
                'purpose' => sanitizeInput($_POST['purpose'] ?? ''),
                'amount_in_naira' => floatval($_POST['amount_in_naira'] ?? 0),
                'amount_in_words' => sanitizeInput($_POST['amount_in_words'] ?? '')
            ];
            
            $stmt = $db->prepare("
                UPDATE erf_forms 
                SET name_of_beneficiary = ?, name_of_bank = ?, account_number = ?, 
                    sort_code_number = ?, telephone_number = ?, email_address = ?, 
                    purpose = ?, amount_in_naira = ?, amount_in_words = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $erf_data['name_of_beneficiary'], $erf_data['name_of_bank'], $erf_data['account_number'],
                $erf_data['sort_code_number'], $erf_data['telephone_number'], $erf_data['email_address'],
                $erf_data['purpose'], $erf_data['amount_in_naira'], $erf_data['amount_in_words'],
                $request_data['erf_form_id']
            ]);
            
            // Update LTA form if travel request
            if ($request_type === 'travel') {
                $lta_data = [
                    'issued_to' => sanitizeInput($_POST['issued_to'] ?? ''),
                    'rank' => sanitizeInput($_POST['rank'] ?? ''),
                    'grade_level' => sanitizeInput($_POST['grade_level'] ?? ''),
                    'purpose_of_travel' => sanitizeInput($_POST['purpose_of_travel'] ?? ''),
                    'travel_from' => sanitizeInput($_POST['travel_from'] ?? ''),
                    'travel_to' => sanitizeInput($_POST['travel_to'] ?? ''),
                    'date_of_travel' => $_POST['date_of_travel'] ?? null,
                    'date_of_return' => $_POST['date_of_return'] ?? null,
                    'contact_address' => sanitizeInput($_POST['contact_address'] ?? ''),
                    'mode_of_travel' => sanitizeInput($_POST['mode_of_travel'] ?? ''),
                    'touring_advance_required' => isset($_POST['touring_advance_required']) ? 1 : 0
                ];
                
                $stmt = $db->prepare("
                    UPDATE lta_forms 
                    SET issued_to = ?, rank = ?, grade_level = ?, purpose_of_travel = ?, 
                        travel_from = ?, travel_to = ?, date_of_travel = ?, date_of_return = ?, 
                        contact_address = ?, mode_of_travel = ?, touring_advance_required = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $lta_data['issued_to'], $lta_data['rank'], $lta_data['grade_level'], $lta_data['purpose_of_travel'],
                    $lta_data['travel_from'], $lta_data['travel_to'], $lta_data['date_of_travel'], $lta_data['date_of_return'],
                    $lta_data['contact_address'], $lta_data['mode_of_travel'], $lta_data['touring_advance_required'],
                    $request_data['lta_form_id']
                ]);
                
                // Update travel request
                $stmt = $db->prepare("UPDATE travel_requests SET updated_at = NOW() WHERE id = ?");
                $stmt->execute([$request_id]);
            } else {
                // Update staff/contractor request
                $stmt = $db->prepare("UPDATE staff_contractor_requests SET updated_at = NOW() WHERE id = ?");
                $stmt->execute([$request_id]);
            }
            
            // Log the activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment, timestamp) 
                VALUES (?, ?, ?, 'updated', 'Request updated by user', NOW())
            ");
            $stmt->execute([$request_id, $request_type, $currentUser['id']]);
            
            $db->commit();
            $success = 'Request updated successfully!';
            
            // Refresh request data
            if ($request_type === 'travel') {
                $stmt = $db->prepare("
                    SELECT tr.*, u.full_name, u.username, u.email, u.department,
                           lta.issued_to, lta.rank, lta.grade_level, lta.purpose_of_travel,
                           lta.travel_from, lta.travel_to, lta.date_of_travel, lta.date_of_return,
                           lta.contact_address, lta.mode_of_travel, lta.touring_advance_required,
                           erf.name_of_beneficiary, erf.name_of_bank, erf.account_number,
                           erf.sort_code_number, erf.telephone_number, erf.email_address as erf_email,
                           erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_words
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
                           erf.purpose as erf_purpose, erf.amount_in_naira, erf.amount_in_words
                    FROM staff_contractor_requests scr
                    JOIN users u ON scr.user_id = u.id
                    LEFT JOIN erf_forms erf ON scr.erf_form_id = erf.id
                    WHERE scr.id = ?
                ");
                $stmt->execute([$request_id]);
                $request_data = $stmt->fetch();
            }
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Error updating request: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Edit Request</h2>
                <p class="text-muted mb-0">
                    <?php echo ucfirst($request_type); ?> Request #<?php echo str_pad($request_id, 4, '0', STR_PAD_LEFT); ?>
                </p>
            </div>
            <div class="d-flex gap-3">
                <a href="request_details.php?id=<?php echo $request_id; ?>&type=<?php echo $request_type; ?>" class="btn btn-outline">
                    <i class="fas fa-eye"></i> View Details
                </a>
                <a href="requests.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Requests
                </a>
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

<?php if ($request_data && !$error): ?>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <!-- Travel Information (Travel Requests Only) -->
    <?php if ($request_type === 'travel'): ?>
    <div class="card mb-6">
        <div class="card-header">
            <h5 class="card-title mb-0">Travel Authorization Information (LTA)</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="issued_to" class="form-label">Issued To</label>
                        <input type="text" id="issued_to" name="issued_to" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['issued_to'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3">
                        <label for="rank" class="form-label">Rank</label>
                        <input type="text" id="rank" name="rank" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['rank'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3">
                        <label for="grade_level" class="form-label">Grade Level</label>
                        <input type="text" id="grade_level" name="grade_level" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['grade_level'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="travel_from" class="form-label">Travel From</label>
                        <input type="text" id="travel_from" name="travel_from" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['travel_from'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="travel_to" class="form-label">Travel To</label>
                        <input type="text" id="travel_to" name="travel_to" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['travel_to'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="date_of_travel" class="form-label">Date of Travel</label>
                        <input type="date" id="date_of_travel" name="date_of_travel" class="form-control" 
                               value="<?php echo $request_data['date_of_travel'] ?? ''; ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="date_of_return" class="form-label">Date of Return</label>
                        <input type="date" id="date_of_return" name="date_of_return" class="form-control" 
                               value="<?php echo $request_data['date_of_return'] ?? ''; ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label for="purpose_of_travel" class="form-label">Purpose of Travel</label>
                <textarea id="purpose_of_travel" name="purpose_of_travel" class="form-control" rows="3"><?php echo htmlspecialchars($request_data['purpose_of_travel'] ?? ''); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="contact_address" class="form-label">Contact Address</label>
                        <textarea id="contact_address" name="contact_address" class="form-control" rows="2"><?php echo htmlspecialchars($request_data['contact_address'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="mode_of_travel" class="form-label">Mode of Travel</label>
                        <select id="mode_of_travel" name="mode_of_travel" class="form-control">
                            <option value="">Select Mode</option>
                            <option value="Air" <?php echo ($request_data['mode_of_travel'] ?? '') === 'Air' ? 'selected' : ''; ?>>Air</option>
                            <option value="Rail" <?php echo ($request_data['mode_of_travel'] ?? '') === 'Rail' ? 'selected' : ''; ?>>Rail</option>
                            <option value="Sea" <?php echo ($request_data['mode_of_travel'] ?? '') === 'Sea' ? 'selected' : ''; ?>>Sea</option>
                            <option value="Personal Vehicle" <?php echo ($request_data['mode_of_travel'] ?? '') === 'Personal Vehicle' ? 'selected' : ''; ?>>Personal Vehicle</option>
                            <option value="College Transport" <?php echo ($request_data['mode_of_travel'] ?? '') === 'College Transport' ? 'selected' : ''; ?>>College Transport</option>
                            <option value="Public Transport" <?php echo ($request_data['mode_of_travel'] ?? '') === 'Public Transport' ? 'selected' : ''; ?>>Public Transport</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-check">
                <input type="checkbox" id="touring_advance_required" name="touring_advance_required" class="form-check-input" 
                       <?php echo ($request_data['touring_advance_required'] ?? 0) ? 'checked' : ''; ?>>
                <label for="touring_advance_required" class="form-check-label">
                    Touring Advance Required
                </label>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Payment Information (ERF) -->
    <div class="card mb-6">
        <div class="card-header">
            <h5 class="card-title mb-0">Expenditure Request Form (ERF)</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="name_of_beneficiary" class="form-label">Name of Beneficiary <span class="text-danger">*</span></label>
                        <input type="text" id="name_of_beneficiary" name="name_of_beneficiary" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['name_of_beneficiary'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="name_of_bank" class="form-label">Name of Bank</label>
                        <input type="text" id="name_of_bank" name="name_of_bank" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['name_of_bank'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="account_number" class="form-label">Account Number</label>
                        <input type="text" id="account_number" name="account_number" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['account_number'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="sort_code_number" class="form-label">Sort Code Number</label>
                        <input type="text" id="sort_code_number" name="sort_code_number" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['sort_code_number'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="telephone_number" class="form-label">Telephone Number</label>
                        <input type="tel" id="telephone_number" name="telephone_number" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['telephone_number'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="email_address" class="form-label">Email Address</label>
                        <input type="email" id="email_address" name="email_address" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['erf_email'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-group mb-3">
                <label for="purpose" class="form-label">Purpose <span class="text-danger">*</span></label>
                <textarea id="purpose" name="purpose" class="form-control" rows="4" required><?php echo htmlspecialchars($request_data['erf_purpose'] ?? ''); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="amount_in_naira" class="form-label">Amount in Naira (₦) <span class="text-danger">*</span></label>
                        <input type="number" id="amount_in_naira" name="amount_in_naira" class="form-control" 
                               step="0.01" min="0" value="<?php echo $request_data['amount_in_naira'] ?? ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="amount_in_words" class="form-label">Amount in Words</label>
                        <input type="text" id="amount_in_words" name="amount_in_words" class="form-control" 
                               value="<?php echo htmlspecialchars($request_data['amount_in_words'] ?? ''); ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Submit Button -->
    <div class="card">
        <div class="card-body text-center">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Update Request
            </button>
            <a href="request_details.php?id=<?php echo $request_id; ?>&type=<?php echo $request_type; ?>" class="btn btn-secondary btn-lg ms-3">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </div>
</form>

<?php endif; ?>

<script>
// Auto-hide alerts after 5 seconds
setTimeout(function() {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        var bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);

// Set minimum date for travel dates
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const travelDate = document.getElementById('date_of_travel');
    const returnDate = document.getElementById('date_of_return');
    
    if (travelDate) {
        travelDate.min = today;
        travelDate.addEventListener('change', function() {
            if (returnDate) {
                returnDate.min = this.value;
            }
        });
    }
    
    if (returnDate) {
        returnDate.min = today;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
