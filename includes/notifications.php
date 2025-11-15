<?php
/**
 * Notifications System
 * Workflow System for Tertiary Institution
 */

class Notifications {
    
    /**
     * Get notifications for a user
     */
    public static function getUserNotifications($userId, $limit = 10) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT n.*, u.full_name as sender_name
            FROM notifications n
            LEFT JOIN users u ON n.sender_id = u.id
            WHERE n.user_id = ?
            ORDER BY n.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get unread notification count
     */
    public static function getUnreadCount($userId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT COUNT(*) as unread_count
            FROM notifications
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        
        $result = $stmt->fetch();
        return $result['unread_count'] ?? 0;
    }
    
    /**
     * Mark notification as read
     */
    public static function markAsRead($notificationId, $userId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW()
            WHERE id = ? AND user_id = ?
        ");
        
        return $stmt->execute([$notificationId, $userId]);
    }
    
    /**
     * Mark all notifications as read
     */
    public static function markAllAsRead($userId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW()
            WHERE user_id = ? AND is_read = 0
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Create a new notification
     */
    public static function create($userId, $title, $message, $type = 'info', $senderId = null, $relatedId = null, $relatedType = null) {
        $db = getDB();
        
        $stmt = $db->prepare("
            INSERT INTO notifications (
                user_id, sender_id, title, message, type, 
                related_id, related_type, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([
            $userId, $senderId, $title, $message, $type,
            $relatedId, $relatedType
        ]);
    }
    
    /**
     * Notify request approval
     */
    public static function notifyRequestApproval($requestId, $approverId, $status, $comments = '') {
        $db = getDB();
        
        // Get request details
        $stmt = $db->prepare("
            SELECT tr.*, u.full_name as requester_name, approver.full_name as approver_name
            FROM travel_requests tr
            JOIN users u ON tr.user_id = u.id
            JOIN users approver ON approver.id = ?
            WHERE tr.id = ?
        ");
        $stmt->execute([$approverId, $requestId]);
        $request = $stmt->fetch();
        
        if (!$request) return false;
        
        $statusText = ucfirst($status);
        $title = "Request {$statusText}";
        $message = "Your {$request['request_type']} request #{$requestId} has been {$status} by {$request['approver_name']}.";
        
        if ($comments) {
            $message .= "\n\nComments: {$comments}";
        }
        
        $type = $status === 'approved' ? 'success' : ($status === 'rejected' ? 'error' : 'warning');
        
        return self::create(
            $request['user_id'],
            $title,
            $message,
            $type,
            $approverId,
            $requestId,
            'request'
        );
    }
    
    /**
     * Notify new request submission
     */
    public static function notifyNewRequest($requestId) {
        $db = getDB();
        
        // Get request details
        $stmt = $db->prepare("
            SELECT tr.*, u.full_name as requester_name
            FROM travel_requests tr
            JOIN users u ON tr.user_id = u.id
            WHERE tr.id = ?
        ");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        
        if (!$request) return false;
        
        // Notify all users who can approve requests
        $stmt = $db->prepare("
            SELECT DISTINCT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE r.name IN ('rector', 'admin', 'super_admin')
            AND u.is_active = 1
        ");
        $stmt->execute();
        $approvers = $stmt->fetchAll();
        
        $title = "New Request Submitted";
        $message = "A new {$request['request_type']} request #{$requestId} has been submitted by {$request['requester_name']} and requires your approval.";
        
        foreach ($approvers as $approver) {
            self::create(
                $approver['id'],
                $title,
                $message,
                'info',
                $request['user_id'],
                $requestId,
                'request'
            );
        }
        
        return true;
    }
    
    /**
     * Notify voucher creation
     */
    public static function notifyVoucherCreated($voucherId, $creatorId) {
        $db = getDB();
        
        // Get voucher details
        $stmt = $db->prepare("
            SELECT pv.*, tr.user_id, tr.request_type, u.full_name as requester_name, creator.full_name as creator_name
            FROM payment_vouchers pv
            JOIN travel_requests tr ON pv.request_id = tr.id
            JOIN users u ON tr.user_id = u.id
            JOIN users creator ON creator.id = ?
            WHERE pv.id = ?
        ");
        $stmt->execute([$creatorId, $voucherId]);
        $voucher = $stmt->fetch();
        
        if (!$voucher) return false;
        
        // Notify requester
        $title = "Payment Voucher Created";
        $message = "A payment voucher #{$voucher['voucher_number']} has been created for your {$voucher['request_type']} request by {$voucher['creator_name']}.";
        
        self::create(
            $voucher['user_id'],
            $title,
            $message,
            'success',
            $creatorId,
            $voucherId,
            'voucher'
        );
        
        // Notify auditors
        $stmt = $db->prepare("
            SELECT DISTINCT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE r.name IN ('auditor_admin', 'auditor_staff')
            AND u.is_active = 1
        ");
        $stmt->execute();
        $auditors = $stmt->fetchAll();
        
        $auditorTitle = "New Voucher for Audit";
        $auditorMessage = "A new payment voucher #{$voucher['voucher_number']} has been created and requires audit verification.";
        
        foreach ($auditors as $auditor) {
            self::create(
                $auditor['id'],
                $auditorTitle,
                $auditorMessage,
                'info',
                $creatorId,
                $voucherId,
                'voucher'
            );
        }
        
        return true;
    }
    
    /**
     * Delete old notifications
     */
    public static function cleanupOldNotifications($days = 30) {
        $db = getDB();
        
        $stmt = $db->prepare("
            DELETE FROM notifications 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        
        return $stmt->execute([$days]);
    }
    
    /**
     * Get notification types with colors
     */
    public static function getTypeColor($type) {
        $colors = [
            'success' => 'success',
            'error' => 'danger',
            'warning' => 'warning',
            'info' => 'info',
            'primary' => 'primary'
        ];
        
        return $colors[$type] ?? 'secondary';
    }
    
    /**
     * Get notification icon
     */
    public static function getTypeIcon($type) {
        $icons = [
            'success' => 'check-circle',
            'error' => 'times-circle',
            'warning' => 'exclamation-triangle',
            'info' => 'info-circle',
            'primary' => 'bell'
        ];
        
        return $icons[$type] ?? 'bell';
    }
}

/**
 * Helper function to get current user notifications for header
 */
function getHeaderNotifications() {
    if (!isLoggedIn()) {
        return [];
    }
    
    $currentUser = getCurrentUser();
    return Notifications::getUserNotifications($currentUser['id'], 5);
}

/**
 * Helper function to get unread count for header
 */
function getHeaderNotificationCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    
    $currentUser = getCurrentUser();
    return Notifications::getUnreadCount($currentUser['id']);
}
?>

