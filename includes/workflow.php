<?php
/**
 * Workflow Management Functions
 * Workflow System for Tertiary Institution
 */

require_once __DIR__ . '/../config/config.php';

class Workflow {
    
    /**
     * Submit Travel Request
     */
    public static function submitTravelRequest($ltaData, $erfData, $userId) {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Insert LTA form
            $stmt = $db->prepare("
                INSERT INTO lta_forms (
                    issued_to, rank_position, department, grade_level, travel_from, travel_to,
                    date_of_travel, date_of_return, purpose_of_travel, contact_address,
                    mode_of_travel, touring_advance_required, vote_of_charge_head, sub_head
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $ltaData['issued_to'], $ltaData['rank_position'], $ltaData['department'],
                $ltaData['grade_level'], $ltaData['travel_from'], $ltaData['travel_to'],
                $ltaData['date_of_travel'], $ltaData['date_of_return'], $ltaData['purpose_of_travel'],
                $ltaData['contact_address'], $ltaData['mode_of_travel'], $ltaData['touring_advance_required'],
                $ltaData['vote_of_charge_head'], $ltaData['sub_head']
            ]);
            $ltaFormId = $db->lastInsertId();
            
            // Insert ERF form
            $stmt = $db->prepare("
                INSERT INTO erf_forms (
                    department, name_of_beneficiary, name_of_bank, account_number,
                    sort_code_number, telephone_number, email_address, purpose,
                    amount_in_naira, amount_in_word
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $erfData['department'], $erfData['name_of_beneficiary'], $erfData['name_of_bank'],
                $erfData['account_number'], $erfData['sort_code_number'], $erfData['telephone_number'],
                $erfData['email_address'], $erfData['purpose'], $erfData['amount_in_naira'],
                $erfData['amount_in_word']
            ]);
            $erfFormId = $db->lastInsertId();
            
            // Create travel request
            $stmt = $db->prepare("
                INSERT INTO travel_requests (user_id, lta_form_id, erf_form_id, status) 
                VALUES (?, ?, ?, 'pending_rector_approval')
            ");
            $stmt->execute([$userId, $ltaFormId, $erfFormId]);
            $requestId = $db->lastInsertId();
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, 'travel', ?, 'submitted', 'Travel request submitted')
            ");
            $stmt->execute([$requestId, $userId]);
            
            $db->commit();
            
            return ['success' => true, 'message' => 'Travel request submitted successfully', 'request_id' => $requestId];
            
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to submit travel request: ' . $e->getMessage()];
        }
    }
    
    /**
     * Submit Staff/Contractor Request
     */
    public static function submitStaffContractorRequest($erfData, $userId, $requestType) {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Insert ERF form
            $stmt = $db->prepare("
                INSERT INTO erf_forms (
                    department, name_of_beneficiary, name_of_bank, account_number,
                    sort_code_number, telephone_number, email_address, purpose,
                    amount_in_naira, amount_in_word
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $erfData['department'], $erfData['name_of_beneficiary'], $erfData['name_of_bank'],
                $erfData['account_number'], $erfData['sort_code_number'], $erfData['telephone_number'],
                $erfData['email_address'], $erfData['purpose'], $erfData['amount_in_naira'],
                $erfData['amount_in_word']
            ]);
            $erfFormId = $db->lastInsertId();
            
            // Create staff/contractor request
            $stmt = $db->prepare("
                INSERT INTO staff_contractor_requests (user_id, erf_form_id, request_type, status) 
                VALUES (?, ?, ?, 'pending_rector_approval')
            ");
            $stmt->execute([$userId, $erfFormId, $requestType]);
            $requestId = $db->lastInsertId();
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'submitted', ?)
            ");
            $stmt->execute([$requestId, $requestType, $userId, ucfirst($requestType) . ' request submitted']);
            
            $db->commit();
            
            return ['success' => true, 'message' => ucfirst($requestType) . ' request submitted successfully', 'request_id' => $requestId];
            
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to submit request: ' . $e->getMessage()];
        }
    }
    
    /**
     * Approve request at Rector level
     */
    public static function approveRectorLevel($requestId, $requestType, $userId, $comment = '') {
        $db = getDB();
        
        try {
            $table = ($requestType === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            
            $stmt = $db->prepare("
                UPDATE {$table} 
                SET status = 'pending_bursar_approval', rector_approved_at = NOW(), rector_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $requestId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'rector_approved', ?)
            ");
            $stmt->execute([$requestId, $requestType, $userId, $comment ?: 'Approved by Rector']);
            
            return ['success' => true, 'message' => 'Request approved successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to approve request: ' . $e->getMessage()];
        }
    }
    
    /**
     * Reject request at Rector level
     */
    public static function rejectRectorLevel($requestId, $requestType, $userId, $comment) {
        $db = getDB();
        
        try {
            $table = ($requestType === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            
            $stmt = $db->prepare("
                UPDATE {$table} 
                SET status = 'rejected', rector_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $requestId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'rector_rejected', ?)
            ");
            $stmt->execute([$requestId, $requestType, $userId, $comment]);
            
            return ['success' => true, 'message' => 'Request rejected successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to reject request: ' . $e->getMessage()];
        }
    }
    
    /**
     * Approve request at Bursar level
     */
    public static function approveBursarLevel($requestId, $requestType, $userId, $comment = '') {
        $db = getDB();
        
        try {
            $table = ($requestType === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            
            $stmt = $db->prepare("
                UPDATE {$table} 
                SET status = 'pending_payment_voucher', bursar_approved_at = NOW(), bursar_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $requestId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'bursar_approved', ?)
            ");
            $stmt->execute([$requestId, $requestType, $userId, $comment ?: 'Approved by Bursar']);
            
            return ['success' => true, 'message' => 'Request approved successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to approve request: ' . $e->getMessage()];
        }
    }
    
    /**
     * Send Payment Voucher to Auditor
     */
    public static function sendPaymentVoucher($requestId, $requestType, $amount, $userId) {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Generate voucher number
            $voucherNumber = 'PV' . date('Y') . str_pad($requestId, 6, '0', STR_PAD_LEFT);
            
            // Create payment voucher
            $stmt = $db->prepare("
                INSERT INTO payment_vouchers (request_id, request_type, voucher_number, amount, created_by) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$requestId, $requestType, $voucherNumber, $amount, $userId]);
            
            // Update request status
            $table = ($requestType === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            $stmt = $db->prepare("UPDATE {$table} SET status = 'pending_auditor_confirmation' WHERE id = ?");
            $stmt->execute([$requestId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'payment_voucher_sent', ?)
            ");
            $stmt->execute([$requestId, $requestType, $userId, "Payment voucher {$voucherNumber} sent to auditor"]);
            
            $db->commit();
            
            return ['success' => true, 'message' => 'Payment voucher sent to auditor successfully', 'voucher_number' => $voucherNumber];
            
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to send payment voucher: ' . $e->getMessage()];
        }
    }
    
    /**
     * Confirm Payment Voucher (Auditor)
     */
    public static function confirmPaymentVoucher($voucherId, $userId, $comment = '') {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Get voucher details
            $stmt = $db->prepare("SELECT * FROM payment_vouchers WHERE id = ?");
            $stmt->execute([$voucherId]);
            $voucher = $stmt->fetch();
            
            if (!$voucher) {
                return ['success' => false, 'message' => 'Payment voucher not found'];
            }
            
            // Update voucher status
            $stmt = $db->prepare("
                UPDATE payment_vouchers 
                SET status = 'confirmed', auditor_comment = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $voucherId]);
            
            // Update request status
            $table = ($voucher['request_type'] === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            $stmt = $db->prepare("
                UPDATE {$table} 
                SET status = 'payment_approved', auditor_confirmed_at = NOW(), auditor_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $voucher['request_id']]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'auditor_confirmed', ?)
            ");
            $stmt->execute([$voucher['request_id'], $voucher['request_type'], $userId, $comment ?: 'Payment voucher confirmed by auditor']);
            
            $db->commit();
            
            return ['success' => true, 'message' => 'Payment voucher confirmed successfully'];
            
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to confirm payment voucher: ' . $e->getMessage()];
        }
    }
    
    /**
     * Query Payment Voucher (Auditor)
     */
    public static function queryPaymentVoucher($voucherId, $userId, $comment) {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Get voucher details
            $stmt = $db->prepare("SELECT * FROM payment_vouchers WHERE id = ?");
            $stmt->execute([$voucherId]);
            $voucher = $stmt->fetch();
            
            if (!$voucher) {
                return ['success' => false, 'message' => 'Payment voucher not found'];
            }
            
            // Update voucher status
            $stmt = $db->prepare("
                UPDATE payment_vouchers 
                SET status = 'queried', auditor_comment = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $voucherId]);
            
            // Update request status
            $table = ($voucher['request_type'] === 'travel') ? 'travel_requests' : 'staff_contractor_requests';
            $stmt = $db->prepare("
                UPDATE {$table} 
                SET status = 'queried', auditor_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$comment, $voucher['request_id']]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (request_id, request_type, user_id, action, comment) 
                VALUES (?, ?, ?, 'auditor_queried', ?)
            ");
            $stmt->execute([$voucher['request_id'], $voucher['request_type'], $userId, $comment]);
            
            $db->commit();
            
            return ['success' => true, 'message' => 'Payment voucher queried successfully'];
            
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to query payment voucher: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get requests for specific user role
     */
    public static function getRequestsForRole($role, $userId = null) {
        $db = getDB();
        
        switch ($role) {
            case 'rector':
                // Get requests pending rector approval
                $stmt = $db->prepare("
                    (SELECT tr.id, tr.user_id, tr.status, tr.created_at, 'travel' as request_type,
                            u.full_name as requester_name, u.department,
                            lta.purpose_of_travel as purpose, erf.amount_in_naira as amount
                     FROM travel_requests tr
                     JOIN users u ON tr.user_id = u.id
                     JOIN lta_forms lta ON tr.lta_form_id = lta.id
                     JOIN erf_forms erf ON tr.erf_form_id = erf.id
                     WHERE tr.status = 'pending_rector_approval')
                    UNION ALL
                    (SELECT scr.id, scr.user_id, scr.status, scr.created_at, scr.request_type,
                            u.full_name as requester_name, u.department,
                            erf.purpose, erf.amount_in_naira as amount
                     FROM staff_contractor_requests scr
                     JOIN users u ON scr.user_id = u.id
                     JOIN erf_forms erf ON scr.erf_form_id = erf.id
                     WHERE scr.status = 'pending_rector_approval')
                    ORDER BY created_at DESC
                ");
                break;
                
            case 'bursar_admin':
            case 'bursar_staff':
                // Get requests pending bursar approval or payment voucher creation
                $stmt = $db->prepare("
                    (SELECT tr.id, tr.user_id, tr.status, tr.created_at, 'travel' as request_type,
                            u.full_name as requester_name, u.department,
                            lta.purpose_of_travel as purpose, erf.amount_in_naira as amount
                     FROM travel_requests tr
                     JOIN users u ON tr.user_id = u.id
                     JOIN lta_forms lta ON tr.lta_form_id = lta.id
                     JOIN erf_forms erf ON tr.erf_form_id = erf.id
                     WHERE tr.status IN ('pending_bursar_approval', 'pending_payment_voucher'))
                    UNION ALL
                    (SELECT scr.id, scr.user_id, scr.status, scr.created_at, scr.request_type,
                            u.full_name as requester_name, u.department,
                            erf.purpose, erf.amount_in_naira as amount
                     FROM staff_contractor_requests scr
                     JOIN users u ON scr.user_id = u.id
                     JOIN erf_forms erf ON scr.erf_form_id = erf.id
                     WHERE scr.status IN ('pending_bursar_approval', 'pending_payment_voucher'))
                    ORDER BY created_at DESC
                ");
                break;
                
            case 'auditor_admin':
            case 'auditor_staff':
                // Get payment vouchers pending confirmation
                $stmt = $db->prepare("
                    SELECT pv.id as voucher_id, pv.request_id, pv.request_type, pv.voucher_number,
                           pv.amount, pv.status, pv.created_at,
                           u.full_name as requester_name, u.department,
                           CASE 
                               WHEN pv.request_type = 'travel' THEN lta.purpose_of_travel
                               ELSE erf.purpose
                           END as purpose
                    FROM payment_vouchers pv
                    JOIN (
                        SELECT tr.id, tr.user_id, 'travel' as type FROM travel_requests tr
                        UNION ALL
                        SELECT scr.id, scr.user_id, scr.request_type as type FROM staff_contractor_requests scr
                    ) r ON pv.request_id = r.id AND pv.request_type = r.type
                    JOIN users u ON r.user_id = u.id
                    LEFT JOIN travel_requests tr ON pv.request_id = tr.id AND pv.request_type = 'travel'
                    LEFT JOIN lta_forms lta ON tr.lta_form_id = lta.id
                    LEFT JOIN staff_contractor_requests scr ON pv.request_id = scr.id AND pv.request_type != 'travel'
                    LEFT JOIN erf_forms erf ON (tr.erf_form_id = erf.id OR scr.erf_form_id = erf.id)
                    WHERE pv.status = 'pending_audit'
                    ORDER BY pv.created_at DESC
                ");
                break;
                
            case 'staff':
                // Get user's own requests
                $stmt = $db->prepare("
                    (SELECT tr.id, tr.user_id, tr.status, tr.created_at, 'travel' as request_type,
                            u.full_name as requester_name, u.department,
                            lta.purpose_of_travel as purpose, erf.amount_in_naira as amount
                     FROM travel_requests tr
                     JOIN users u ON tr.user_id = u.id
                     JOIN lta_forms lta ON tr.lta_form_id = lta.id
                     JOIN erf_forms erf ON tr.erf_form_id = erf.id
                     WHERE tr.user_id = ?)
                    UNION ALL
                    (SELECT scr.id, scr.user_id, scr.status, scr.created_at, scr.request_type,
                            u.full_name as requester_name, u.department,
                            erf.purpose, erf.amount_in_naira as amount
                     FROM staff_contractor_requests scr
                     JOIN users u ON scr.user_id = u.id
                     JOIN erf_forms erf ON scr.erf_form_id = erf.id
                     WHERE scr.user_id = ?)
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$userId, $userId]);
                return $stmt->fetchAll();
                
            default:
                return [];
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get request details
     */
    public static function getRequestDetails($requestId, $requestType) {
        $db = getDB();
        
        if ($requestType === 'travel') {
            $stmt = $db->prepare("
                SELECT tr.*, u.full_name as requester_name, u.department as requester_department,
                       lta.*, erf.*
                FROM travel_requests tr
                JOIN users u ON tr.user_id = u.id
                JOIN lta_forms lta ON tr.lta_form_id = lta.id
                JOIN erf_forms erf ON tr.erf_form_id = erf.id
                WHERE tr.id = ?
            ");
        } else {
            $stmt = $db->prepare("
                SELECT scr.*, u.full_name as requester_name, u.department as requester_department,
                       erf.*
                FROM staff_contractor_requests scr
                JOIN users u ON scr.user_id = u.id
                JOIN erf_forms erf ON scr.erf_form_id = erf.id
                WHERE scr.id = ?
            ");
        }
        
        $stmt->execute([$requestId]);
        return $stmt->fetch();
    }
}
?>

