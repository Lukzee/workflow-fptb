<?php
/**
 * New Request Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/workflow.php';

$pageTitle = 'New Request';

// Check permissions
if (!hasPermission('submit_travel_request') && !hasPermission('submit_staff_request') && !hasPermission('submit_contractor_request')) {
    redirect('dashboard.php');
}

$requestType = $_GET['type'] ?? 'travel';
$validTypes = [];

if (hasPermission('submit_travel_request')) $validTypes[] = 'travel';
if (hasPermission('submit_staff_request')) $validTypes[] = 'staff';
if (hasPermission('submit_contractor_request')) $validTypes[] = 'contractor';

if (!in_array($requestType, $validTypes)) {
    $requestType = $validTypes[0] ?? 'travel';
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $userId = getCurrentUser()['id'];
        
        if ($requestType === 'travel') {
            // Handle travel request (LTA + ERF)
            $ltaData = [
                'issued_to' => sanitizeInput($_POST['issued_to'] ?? ''),
                'rank_position' => sanitizeInput($_POST['rank_position'] ?? ''),
                'department' => sanitizeInput($_POST['department'] ?? ''),
                'grade_level' => sanitizeInput($_POST['grade_level'] ?? ''),
                'travel_from' => sanitizeInput($_POST['travel_from'] ?? ''),
                'travel_to' => sanitizeInput($_POST['travel_to'] ?? ''),
                'date_of_travel' => $_POST['date_of_travel'] ?? '',
                'date_of_return' => $_POST['date_of_return'] ?? '',
                'purpose_of_travel' => sanitizeInput($_POST['purpose_of_travel'] ?? ''),
                'contact_address' => sanitizeInput($_POST['contact_address'] ?? ''),
                'mode_of_travel' => sanitizeInput($_POST['mode_of_travel'] ?? ''),
                'touring_advance_required' => floatval($_POST['touring_advance_required'] ?? 0),
                'vote_of_charge_head' => sanitizeInput($_POST['vote_of_charge_head'] ?? ''),
                'sub_head' => sanitizeInput($_POST['sub_head'] ?? '')
            ];
            
            $erfData = [
                'department' => sanitizeInput($_POST['erf_department'] ?? ''),
                'name_of_beneficiary' => sanitizeInput($_POST['name_of_beneficiary'] ?? ''),
                'name_of_bank' => sanitizeInput($_POST['name_of_bank'] ?? ''),
                'account_number' => sanitizeInput($_POST['account_number'] ?? ''),
                'sort_code_number' => sanitizeInput($_POST['sort_code_number'] ?? ''),
                'telephone_number' => sanitizeInput($_POST['telephone_number'] ?? ''),
                'email_address' => sanitizeInput($_POST['email_address'] ?? ''),
                'purpose' => sanitizeInput($_POST['erf_purpose'] ?? ''),
                'amount_in_naira' => floatval($_POST['amount_in_naira'] ?? 0),
                'amount_in_word' => sanitizeInput($_POST['amount_in_word'] ?? '')
            ];
            
            $result = Workflow::submitTravelRequest($ltaData, $erfData, $userId);
        } else {
            // Handle staff/contractor request (ERF only)
            $erfData = [
                'department' => sanitizeInput($_POST['department'] ?? ''),
                'name_of_beneficiary' => sanitizeInput($_POST['name_of_beneficiary'] ?? ''),
                'name_of_bank' => sanitizeInput($_POST['name_of_bank'] ?? ''),
                'account_number' => sanitizeInput($_POST['account_number'] ?? ''),
                'sort_code_number' => sanitizeInput($_POST['sort_code_number'] ?? ''),
                'telephone_number' => sanitizeInput($_POST['telephone_number'] ?? ''),
                'email_address' => sanitizeInput($_POST['email_address'] ?? ''),
                'purpose' => sanitizeInput($_POST['purpose'] ?? ''),
                'amount_in_naira' => floatval($_POST['amount_in_naira'] ?? 0),
                'amount_in_word' => sanitizeInput($_POST['amount_in_word'] ?? '')
            ];
            
            $result = Workflow::submitStaffContractorRequest($erfData, $userId, $requestType);
        }
        
        if ($result['success']) {
            $success = $result['message'];
            // Clear form data
            $_POST = [];
        } else {
            $error = $result['message'];
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">New <?php echo ucfirst($requestType); ?> Request</h2>
                <p class="text-muted mb-0">Fill out the form below to submit your request.</p>
            </div>
            <div>
                <a href="requests.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Requests
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Request Type Selector -->
<div class="row mb-6">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Request Type</h5>
                <div class="d-flex gap-3">
                    <?php if (hasPermission('submit_travel_request')): ?>
                        <a href="?type=travel" class="btn <?php echo $requestType === 'travel' ? 'btn-primary' : 'btn-outline'; ?>">
                            <i class="fas fa-plane"></i> Travel Request
                        </a>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('submit_staff_request')): ?>
                        <a href="?type=staff" class="btn <?php echo $requestType === 'staff' ? 'btn-primary' : 'btn-outline'; ?>">
                            <i class="fas fa-user-tie"></i> Staff Request
                        </a>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('submit_contractor_request')): ?>
                        <a href="?type=contractor" class="btn <?php echo $requestType === 'contractor' ? 'btn-primary' : 'btn-outline'; ?>">
                            <i class="fas fa-handshake"></i> Contractor Request
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Form -->
<div class="row">
    <div class="col-12">
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <div class="mt-3">
                    <a href="requests.php" class="btn btn-primary">View My Requests</a>
                    <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
                </div>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" data-ajax="false">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <?php if ($requestType === 'travel'): ?>
                <!-- LTA Form Section -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h5 class="card-title">Local Travel Authorization (LTA) Form</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="issued_to" class="form-label">Issued To</label>
                                    <input type="text" id="issued_to" name="issued_to" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['issued_to'] ?? $currentUser['full_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="rank_position" class="form-label">Rank/Position</label>
                                    <input type="text" id="rank_position" name="rank_position" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['rank_position'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="department" class="form-label">Department</label>
                                    <input type="text" id="department" name="department" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['department'] ?? $currentUser['department'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="grade_level" class="form-label">Grade Level</label>
                                    <input type="text" id="grade_level" name="grade_level" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['grade_level'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="travel_from" class="form-label">Travel From</label>
                                    <input type="text" id="travel_from" name="travel_from" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['travel_from'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="travel_to" class="form-label">Travel To</label>
                                    <input type="text" id="travel_to" name="travel_to" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['travel_to'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="date_of_travel" class="form-label">Date of Travel</label>
                                    <input type="date" id="date_of_travel" name="date_of_travel" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['date_of_travel'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="date_of_return" class="form-label">Date of Return</label>
                                    <input type="date" id="date_of_return" name="date_of_return" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['date_of_return'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="purpose_of_travel" class="form-label">Purpose of Travel</label>
                            <textarea id="purpose_of_travel" name="purpose_of_travel" class="form-control" rows="3" required><?php echo htmlspecialchars($_POST['purpose_of_travel'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_address" class="form-label">Contact Address (if known)</label>
                            <textarea id="contact_address" name="contact_address" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['contact_address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="mode_of_travel" class="form-label">Mode of Travel</label>
                                    <select id="mode_of_travel" name="mode_of_travel" class="form-control form-select" required>
                                        <option value="">Select Mode of Travel</option>
                                        <option value="Air" <?php echo ($_POST['mode_of_travel'] ?? '') === 'Air' ? 'selected' : ''; ?>>Air</option>
                                        <option value="Rail" <?php echo ($_POST['mode_of_travel'] ?? '') === 'Rail' ? 'selected' : ''; ?>>Rail</option>
                                        <option value="Sea" <?php echo ($_POST['mode_of_travel'] ?? '') === 'Sea' ? 'selected' : ''; ?>>Sea</option>
                                        <option value="Personal Vehicle" <?php echo ($_POST['mode_of_travel'] ?? '') === 'Personal Vehicle' ? 'selected' : ''; ?>>Personal Vehicle</option>
                                        <option value="College Transport" <?php echo ($_POST['mode_of_travel'] ?? '') === 'College Transport' ? 'selected' : ''; ?>>College Transport</option>
                                        <option value="Public Transport" <?php echo ($_POST['mode_of_travel'] ?? '') === 'Public Transport' ? 'selected' : ''; ?>>Public Transport</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="touring_advance_required" class="form-label">Touring Advance Required (₦)</label>
                                    <input type="number" id="touring_advance_required" name="touring_advance_required" 
                                           class="form-control" step="0.01" min="0" 
                                           value="<?php echo htmlspecialchars($_POST['touring_advance_required'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="vote_of_charge_head" class="form-label">Vote of Charge - Head</label>
                                    <input type="text" id="vote_of_charge_head" name="vote_of_charge_head" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['vote_of_charge_head'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="sub_head" class="form-label">Sub-head</label>
                                    <input type="text" id="sub_head" name="sub_head" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['sub_head'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- ERF Form Section for Travel -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h5 class="card-title">Expenditure Request Form (ERF)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="erf_department" class="form-label">Department</label>
                                    <input type="text" id="erf_department" name="erf_department" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['erf_department'] ?? $currentUser['department'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name_of_beneficiary" class="form-label">Name of Beneficiary</label>
                                    <input type="text" id="name_of_beneficiary" name="name_of_beneficiary" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['name_of_beneficiary'] ?? $currentUser['full_name']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name_of_bank" class="form-label">Name of Bank</label>
                                    <input type="text" id="name_of_bank" name="name_of_bank" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['name_of_bank'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="account_number" class="form-label">Account Number</label>
                                    <input type="text" id="account_number" name="account_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['account_number'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="sort_code_number" class="form-label">Sort Code Number</label>
                                    <input type="text" id="sort_code_number" name="sort_code_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['sort_code_number'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telephone_number" class="form-label">Telephone Number</label>
                                    <input type="tel" id="telephone_number" name="telephone_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['telephone_number'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email_address" class="form-label">E-Mail Address</label>
                            <input type="email" id="email_address" name="email_address" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['email_address'] ?? $currentUser['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="erf_purpose" class="form-label">Purpose</label>
                            <textarea id="erf_purpose" name="erf_purpose" class="form-control" rows="3" required><?php echo htmlspecialchars($_POST['erf_purpose'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="amount_in_naira" class="form-label">Amount in Naira (₦)</label>
                                    <input type="number" id="amount_in_naira" name="amount_in_naira" 
                                           class="form-control" step="0.01" min="0" 
                                           value="<?php echo htmlspecialchars($_POST['amount_in_naira'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="amount_in_word" class="form-label">Amount in Words</label>
                                    <input type="text" id="amount_in_word" name="amount_in_word" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['amount_in_word'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- ERF Form Section for Staff/Contractor -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h5 class="card-title">Expenditure Request Form (ERF)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="department" class="form-label">Department</label>
                                    <input type="text" id="department" name="department" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['department'] ?? $currentUser['department'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name_of_beneficiary" class="form-label">Name of Beneficiary</label>
                                    <input type="text" id="name_of_beneficiary" name="name_of_beneficiary" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['name_of_beneficiary'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name_of_bank" class="form-label">Name of Bank</label>
                                    <input type="text" id="name_of_bank" name="name_of_bank" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['name_of_bank'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="account_number" class="form-label">Account Number</label>
                                    <input type="text" id="account_number" name="account_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['account_number'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="sort_code_number" class="form-label">Sort Code Number</label>
                                    <input type="text" id="sort_code_number" name="sort_code_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['sort_code_number'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telephone_number" class="form-label">Telephone Number</label>
                                    <input type="tel" id="telephone_number" name="telephone_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['telephone_number'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email_address" class="form-label">E-Mail Address</label>
                            <input type="email" id="email_address" name="email_address" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['email_address'] ?? $currentUser['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="purpose" class="form-label">Purpose</label>
                            <textarea id="purpose" name="purpose" class="form-control" rows="4" required><?php echo htmlspecialchars($_POST['purpose'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="amount_in_naira" class="form-label">Amount in Naira (₦)</label>
                                    <input type="number" id="amount_in_naira" name="amount_in_naira" 
                                           class="form-control" step="0.01" min="0" 
                                           value="<?php echo htmlspecialchars($_POST['amount_in_naira'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="amount_in_word" class="form-label">Amount in Words</label>
                                    <input type="text" id="amount_in_word" name="amount_in_word" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['amount_in_word'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Submit Button -->
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-0">
                                By submitting this request, you confirm that all information provided is accurate and complete.
                            </p>
                        </div>
                        <div class="d-flex gap-3">
                            <a href="requests.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Auto-calculate amount in words
document.getElementById('amount_in_naira').addEventListener('input', function() {
    const amount = parseFloat(this.value);
    if (!isNaN(amount) && amount > 0) {
        // Simple number to words conversion (basic implementation)
        const amountInWords = convertNumberToWords(amount);
        document.getElementById('amount_in_word').value = amountInWords;
    }
});

function convertNumberToWords(amount) {
    // This is a simplified implementation
    // In a real application, you'd use a proper number-to-words library
    const formatter = new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN'
    });
    
    return formatter.format(amount).replace('NGN', 'Naira').trim();
}

// Validate dates for travel requests
const travelDate = document.getElementById('date_of_travel');
const returnDate = document.getElementById('date_of_return');

if (travelDate && returnDate) {
    travelDate.addEventListener('change', function() {
        returnDate.min = this.value;
        if (returnDate.value && returnDate.value < this.value) {
            returnDate.value = this.value;
        }
    });
    
    returnDate.addEventListener('change', function() {
        if (this.value < travelDate.value) {
            alert('Return date cannot be earlier than travel date');
            this.value = travelDate.value;
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>

