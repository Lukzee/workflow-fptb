<?php
/**
 * Reports Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$pageTitle = 'Reports';

// Check authentication
if (!isLoggedIn()) {
    redirect('../index.php');
}

$currentUser = getCurrentUser();
$error = '';
$success = '';

// Get date range from request
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month

$db = getDB();

// Travel Requests Statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending_rector_approval' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status LIKE '%approved%' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM travel_requests 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$travel_stats = $stmt->fetch();

// Staff/Contractor Requests Statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending_rector_approval' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status LIKE '%approved%' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        request_type
    FROM staff_contractor_requests 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY request_type
");
$stmt->execute([$start_date, $end_date]);
$staff_contractor_stats = $stmt->fetchAll();

// Payment Vouchers Statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending_audit' THEN 1 ELSE 0 END) as pending_audit,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'queried' THEN 1 ELSE 0 END) as queried,
        SUM(amount) as total_amount
    FROM payment_vouchers 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$voucher_stats = $stmt->fetch();

// Financial Statistics (if user has permission)
$grant_stats = null;
$igr_stats = null;

if (hasPermission('view_grant')) {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(amount) as total_amount
        FROM grant_received 
        WHERE DATE(date_received) BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $grant_stats = $stmt->fetch();
}

if (hasPermission('view_igr')) {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(amount) as total_amount
        FROM igr 
        WHERE DATE(date_recorded) BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $igr_stats = $stmt->fetch();
}

// Recent Activities
$stmt = $db->prepare("
    SELECT at.*, u.full_name, u.username
    FROM audit_trail at
    LEFT JOIN users u ON at.user_id = u.id
    WHERE DATE(at.timestamp) BETWEEN ? AND ?
    ORDER BY at.timestamp DESC
    LIMIT 20
");
$stmt->execute([$start_date, $end_date]);
$recent_activities = $stmt->fetchAll();

// Monthly trends for current year
$current_year = date('Y');
$monthly_requests = [];
for ($i = 1; $i <= 12; $i++) {
    $month_start = $current_year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT) . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    
    $stmt = $db->prepare("
        SELECT 
            (SELECT COUNT(*) FROM travel_requests WHERE DATE(created_at) BETWEEN ? AND ?) as travel,
            (SELECT COUNT(*) FROM staff_contractor_requests WHERE DATE(created_at) BETWEEN ? AND ?) as staff_contractor
    ");
    $stmt->execute([$month_start, $month_end, $month_start, $month_end]);
    $month_data = $stmt->fetch();
    
    $monthly_requests[date('M', mktime(0, 0, 0, $i, 1))] = [
        'travel' => $month_data['travel'] ?? 0,
        'staff_contractor' => $month_data['staff_contractor'] ?? 0
    ];
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2 class="mb-2">Reports & Analytics</h2>
                <p class="text-muted mb-0">System reports and statistics</p>
            </div>
            <div class="d-flex gap-3">
                <button type="button" class="btn btn-outline" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button type="button" class="btn btn-primary" onclick="exportReport()">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" id="start_date" name="start_date" class="form-control" 
                       value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" id="end_date" name="end_date" class="form-control" 
                       value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                <a href="reports.php" class="btn btn-outline ms-2">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Report Period -->
<div class="alert alert-info">
    <i class="fas fa-info-circle"></i>
    <strong>Report Period:</strong> <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
</div>

<!-- Request Statistics -->
<div class="row mb-6">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Travel Requests</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-primary"><?php echo $travel_stats['total'] ?? 0; ?></h3>
                        <p class="mb-0">Total</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-warning"><?php echo $travel_stats['pending'] ?? 0; ?></h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-success"><?php echo $travel_stats['approved'] ?? 0; ?></h3>
                        <p class="mb-0">Approved</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-danger"><?php echo $travel_stats['rejected'] ?? 0; ?></h3>
                        <p class="mb-0">Rejected</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Staff/Contractor Requests</h5>
            </div>
            <div class="card-body">
                <?php 
                $staff_total = 0;
                $staff_pending = 0;
                $staff_approved = 0;
                $staff_rejected = 0;
                
                foreach ($staff_contractor_stats as $stat) {
                    $staff_total += $stat['total'];
                    $staff_pending += $stat['pending'];
                    $staff_approved += $stat['approved'];
                    $staff_rejected += $stat['rejected'];
                }
                ?>
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-primary"><?php echo $staff_total; ?></h3>
                        <p class="mb-0">Total</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-warning"><?php echo $staff_pending; ?></h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-success"><?php echo $staff_approved; ?></h3>
                        <p class="mb-0">Approved</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-danger"><?php echo $staff_rejected; ?></h3>
                        <p class="mb-0">Rejected</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Payment Vouchers</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-primary"><?php echo $voucher_stats['total'] ?? 0; ?></h3>
                        <p class="mb-0">Total</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-warning"><?php echo $voucher_stats['pending_audit'] ?? 0; ?></h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-success"><?php echo $voucher_stats['confirmed'] ?? 0; ?></h3>
                        <p class="mb-0">Confirmed</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-info"><?php echo $voucher_stats['queried'] ?? 0; ?></h3>
                        <p class="mb-0">Queried</p>
                    </div>
                </div>
                <div class="mt-3 text-center">
                    <h4 class="text-success">₦<?php echo number_format($voucher_stats['total_amount'] ?? 0, 2); ?></h4>
                    <p class="mb-0">Total Amount</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Financial Statistics (if permitted) -->
<?php if ($grant_stats || $igr_stats): ?>
<div class="row mb-6">
    <?php if ($grant_stats): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Grants Received</h5>
            </div>
            <div class="card-body text-center">
                <h2 class="text-success"><?php echo $grant_stats['total'] ?? 0; ?></h2>
                <p class="mb-2">Total Grants</p>
                <h3 class="text-primary">₦<?php echo number_format($grant_stats['total_amount'] ?? 0, 2); ?></h3>
                <p class="mb-0">Total Amount</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($igr_stats): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Internal Generated Revenue</h5>
            </div>
            <div class="card-body text-center">
                <h2 class="text-info"><?php echo $igr_stats['total'] ?? 0; ?></h2>
                <p class="mb-2">Total Records</p>
                <h3 class="text-primary">₦<?php echo number_format($igr_stats['total_amount'] ?? 0, 2); ?></h3>
                <p class="mb-0">Total Amount</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Monthly Trends Chart -->
<div class="card mb-6">
    <div class="card-header">
        <h5 class="card-title">Monthly Request Trends (<?php echo $current_year; ?>)</h5>
    </div>
    <div class="card-body">
        <canvas id="monthlyTrendsChart" height="100"></canvas>
    </div>
</div>

<!-- Recent Activities -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title">Recent Activities</h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_activities)): ?>
            <div class="text-center py-4">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No activities found</h5>
                <p class="text-muted">No activities recorded for the selected period.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Request</th>
                            <th>Comment</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($activity['full_name'] ?? $activity['username'] ?? 'Unknown'); ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo getActionColor($activity['action']); ?>">
                                    <?php echo ucfirst($activity['action']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($activity['request_id']): ?>
                                    <span class="badge badge-secondary">
                                        <?php echo ucfirst($activity['request_type'] ?? 'Request'); ?> #<?php echo $activity['request_id']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($activity['comment']): ?>
                                    <span class="text-truncate d-inline-block" style="max-width: 200px;" 
                                          title="<?php echo htmlspecialchars($activity['comment']); ?>">
                                        <?php echo htmlspecialchars($activity['comment']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($activity['timestamp'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Monthly Trends Chart
const ctx = document.getElementById('monthlyTrendsChart').getContext('2d');
const monthlyData = <?php echo json_encode($monthly_requests); ?>;

const months = Object.keys(monthlyData);
const travelData = months.map(month => monthlyData[month].travel);
const staffContractorData = months.map(month => monthlyData[month].staff_contractor);

new Chart(ctx, {
    type: 'line',
    data: {
        labels: months,
        datasets: [{
            label: 'Travel Requests',
            data: travelData,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }, {
            label: 'Staff/Contractor Requests',
            data: staffContractorData,
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            title: {
                display: true,
                text: 'Monthly Request Trends'
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Export function
function exportReport() {
    // Simple CSV export
    const startDate = '<?php echo $start_date; ?>';
    const endDate = '<?php echo $end_date; ?>';
    
    let csvContent = "data:text/csv;charset=utf-8,";
    csvContent += "Workflow System Report\n";
    csvContent += "Period: " + startDate + " to " + endDate + "\n\n";
    
    csvContent += "Request Type,Total,Pending,Approved,Rejected\n";
    csvContent += "Travel Requests,<?php echo $travel_stats['total'] ?? 0; ?>,<?php echo $travel_stats['pending'] ?? 0; ?>,<?php echo $travel_stats['approved'] ?? 0; ?>,<?php echo $travel_stats['rejected'] ?? 0; ?>\n";
    csvContent += "Staff/Contractor Requests,<?php echo $staff_total; ?>,<?php echo $staff_pending; ?>,<?php echo $staff_approved; ?>,<?php echo $staff_rejected; ?>\n";
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "workflow_report_" + startDate + "_to_" + endDate + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Print styles
const printStyles = `
    @media print {
        .btn, .no-print { display: none !important; }
        .card { border: 1px solid #000 !important; }
        body { font-size: 12px; }
        h1, h2, h3, h4, h5, h6 { color: #000 !important; }
    }
`;

const styleSheet = document.createElement("style");
styleSheet.type = "text/css";
styleSheet.innerText = printStyles;
document.head.appendChild(styleSheet);
</script>

<?php
// Helper function for activity action colors
function getActionColor($action) {
    switch (strtolower($action)) {
        case 'login':
            return 'success';
        case 'logout':
            return 'secondary';
        case 'submitted':
            return 'primary';
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'queried':
            return 'warning';
        default:
            return 'info';
    }
}

include '../includes/footer.php';
?>
