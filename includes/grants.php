<?php
/**
 * Grants and IGR Management Functions
 * Workflow System for Tertiary Institution
 */

require_once __DIR__ . '/../config/config.php';

class Grants {
    
    /**
     * Add Grant Received Record
     */
    public static function addGrantReceived($data, $userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO grant_received (bursar_admin_id, organization, amount, date_received, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $data['organization'],
                $data['amount'],
                $data['date_received'],
                $data['description'] ?? null
            ]);
            
            $grantId = $db->lastInsertId();
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'grant_added', ?)
            ");
            $stmt->execute([$userId, "Grant received from {$data['organization']} - " . formatCurrency($data['amount'])]);
            
            return ['success' => true, 'message' => 'Grant record added successfully', 'grant_id' => $grantId];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to add grant record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Add IGR Record
     */
    public static function addIGR($data, $userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                INSERT INTO igr (bursar_admin_id, date_recorded, amount, source, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $data['date_recorded'],
                $data['amount'],
                $data['source'] ?? null,
                $data['description'] ?? null
            ]);
            
            $igrId = $db->lastInsertId();
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'igr_added', ?)
            ");
            $stmt->execute([$userId, "IGR record added - " . formatCurrency($data['amount'])]);
            
            return ['success' => true, 'message' => 'IGR record added successfully', 'igr_id' => $igrId];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to add IGR record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get Grant Received Records
     */
    public static function getGrantRecords($limit = 50, $offset = 0) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT gr.*, u.full_name as added_by_name
            FROM grant_received gr
            JOIN users u ON gr.bursar_admin_id = u.id
            ORDER BY gr.date_received DESC, gr.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get IGR Records
     */
    public static function getIGRRecords($limit = 50, $offset = 0) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT igr.*, u.full_name as added_by_name
            FROM igr
            JOIN users u ON igr.bursar_admin_id = u.id
            ORDER BY igr.date_recorded DESC, igr.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get Grant Record by ID
     */
    public static function getGrantById($grantId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT gr.*, u.full_name as added_by_name
            FROM grant_received gr
            JOIN users u ON gr.bursar_admin_id = u.id
            WHERE gr.id = ?
        ");
        $stmt->execute([$grantId]);
        return $stmt->fetch();
    }
    
    /**
     * Get IGR Record by ID
     */
    public static function getIGRById($igrId) {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT igr.*, u.full_name as added_by_name
            FROM igr
            JOIN users u ON igr.bursar_admin_id = u.id
            WHERE igr.id = ?
        ");
        $stmt->execute([$igrId]);
        return $stmt->fetch();
    }
    
    /**
     * Update Grant Record
     */
    public static function updateGrant($grantId, $data, $userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                UPDATE grant_received 
                SET organization = ?, amount = ?, date_received = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $data['organization'],
                $data['amount'],
                $data['date_received'],
                $data['description'] ?? null,
                $grantId
            ]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'grant_updated', ?)
            ");
            $stmt->execute([$userId, "Grant record updated - ID: {$grantId}"]);
            
            return ['success' => true, 'message' => 'Grant record updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to update grant record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Update IGR Record
     */
    public static function updateIGR($igrId, $data, $userId) {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("
                UPDATE igr 
                SET date_recorded = ?, amount = ?, source = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $data['date_recorded'],
                $data['amount'],
                $data['source'] ?? null,
                $data['description'] ?? null,
                $igrId
            ]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'igr_updated', ?)
            ");
            $stmt->execute([$userId, "IGR record updated - ID: {$igrId}"]);
            
            return ['success' => true, 'message' => 'IGR record updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to update IGR record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Delete Grant Record
     */
    public static function deleteGrant($grantId, $userId) {
        $db = getDB();
        
        try {
            // Get grant details for logging
            $grant = self::getGrantById($grantId);
            if (!$grant) {
                return ['success' => false, 'message' => 'Grant record not found'];
            }
            
            $stmt = $db->prepare("DELETE FROM grant_received WHERE id = ?");
            $stmt->execute([$grantId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'grant_deleted', ?)
            ");
            $stmt->execute([$userId, "Grant record deleted - {$grant['organization']} - " . formatCurrency($grant['amount'])]);
            
            return ['success' => true, 'message' => 'Grant record deleted successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to delete grant record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Delete IGR Record
     */
    public static function deleteIGR($igrId, $userId) {
        $db = getDB();
        
        try {
            // Get IGR details for logging
            $igr = self::getIGRById($igrId);
            if (!$igr) {
                return ['success' => false, 'message' => 'IGR record not found'];
            }
            
            $stmt = $db->prepare("DELETE FROM igr WHERE id = ?");
            $stmt->execute([$igrId]);
            
            // Log activity
            $stmt = $db->prepare("
                INSERT INTO audit_trail (user_id, action, comment) 
                VALUES (?, 'igr_deleted', ?)
            ");
            $stmt->execute([$userId, "IGR record deleted - " . formatCurrency($igr['amount'])]);
            
            return ['success' => true, 'message' => 'IGR record deleted successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Failed to delete IGR record: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get Grant Statistics
     */
    public static function getGrantStatistics($year = null) {
        $db = getDB();
        
        $yearCondition = $year ? "WHERE YEAR(date_received) = ?" : "";
        $params = $year ? [$year] : [];
        
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_grants,
                SUM(amount) as total_amount,
                AVG(amount) as average_amount,
                MIN(amount) as min_amount,
                MAX(amount) as max_amount
            FROM grant_received 
            {$yearCondition}
        ");
        $stmt->execute($params);
        $stats = $stmt->fetch();
        
        // Get monthly breakdown
        $stmt = $db->prepare("
            SELECT 
                MONTH(date_received) as month,
                YEAR(date_received) as year,
                COUNT(*) as count,
                SUM(amount) as amount
            FROM grant_received 
            {$yearCondition}
            GROUP BY YEAR(date_received), MONTH(date_received)
            ORDER BY year DESC, month DESC
        ");
        $stmt->execute($params);
        $monthly = $stmt->fetchAll();
        
        return [
            'summary' => $stats,
            'monthly' => $monthly
        ];
    }
    
    /**
     * Get IGR Statistics
     */
    public static function getIGRStatistics($year = null) {
        $db = getDB();
        
        $yearCondition = $year ? "WHERE YEAR(date_recorded) = ?" : "";
        $params = $year ? [$year] : [];
        
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_records,
                SUM(amount) as total_amount,
                AVG(amount) as average_amount,
                MIN(amount) as min_amount,
                MAX(amount) as max_amount
            FROM igr 
            {$yearCondition}
        ");
        $stmt->execute($params);
        $stats = $stmt->fetch();
        
        // Get monthly breakdown
        $stmt = $db->prepare("
            SELECT 
                MONTH(date_recorded) as month,
                YEAR(date_recorded) as year,
                COUNT(*) as count,
                SUM(amount) as amount
            FROM igr 
            {$yearCondition}
            GROUP BY YEAR(date_recorded), MONTH(date_recorded)
            ORDER BY year DESC, month DESC
        ");
        $stmt->execute($params);
        $monthly = $stmt->fetchAll();
        
        return [
            'summary' => $stats,
            'monthly' => $monthly
        ];
    }
    
    /**
     * Check if user can view grants/IGR
     */
    public static function canViewFinancials($userRole) {
        return in_array($userRole, ['super_admin', 'bursar_admin', 'rector']);
    }
    
    /**
     * Check if user can create/edit grants/IGR
     */
    public static function canManageFinancials($userRole) {
        return in_array($userRole, ['super_admin', 'bursar_admin']);
    }
}
?>

