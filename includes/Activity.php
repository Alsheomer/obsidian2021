<?php
/**
 * Activity Model Class
 * 
 * Handles emails, calls, meetings, DMs, and notes
 */

require_once __DIR__ . '/Database.php';

class Activity {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Log an activity
     * 
     * @param array $data Activity data
     * @return int|bool Activity ID or false
     */
    public function log($data) {
        $required = ['lead_id', 'activity_type'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return $this->db->insert('activities', $data);
    }
    
    /**
     * Get activities for a lead
     * 
     * @param int $leadId Lead ID
     * @param string $type Activity type filter (optional)
     * @return array Activities
     */
    public function getByLead($leadId, $type = null) {
        if ($type) {
            return $this->db->select(
                "SELECT * FROM activities WHERE lead_id = :lead_id AND activity_type = :type ORDER BY activity_date DESC",
                ['lead_id' => $leadId, 'type' => $type]
            );
        }
        
        return $this->db->select(
            "SELECT * FROM activities WHERE lead_id = :lead_id ORDER BY activity_date DESC",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Get activity by ID
     * 
     * @param int $id Activity ID
     * @return array|null Activity data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM activities WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Log email activity
     * 
     * @param int $leadId Lead ID
     * @param string $subject Email subject
     * @param string $content Email content
     * @return int|bool Activity ID or false
     */
    public function logEmail($leadId, $subject, $content) {
        return $this->log([
            'lead_id' => $leadId,
            'activity_type' => 'email',
            'subject' => $subject,
            'content' => $content
        ]);
    }
    
    /**
     * Log call activity
     * 
     * @param int $leadId Lead ID
     * @param string $notes Call notes
     * @param string $outcome Call outcome
     * @return int|bool Activity ID or false
     */
    public function logCall($leadId, $notes, $outcome = 'neutral') {
        return $this->log([
            'lead_id' => $leadId,
            'activity_type' => 'call',
            'content' => $notes,
            'outcome' => $outcome
        ]);
    }
    
    /**
     * Log meeting activity
     * 
     * @param int $leadId Lead ID
     * @param string $notes Meeting notes
     * @param string $outcome Meeting outcome
     * @return int|bool Activity ID or false
     */
    public function logMeeting($leadId, $notes, $outcome = 'positive') {
        return $this->log([
            'lead_id' => $leadId,
            'activity_type' => 'meeting',
            'content' => $notes,
            'outcome' => $outcome
        ]);
    }
    
    /**
     * Log LinkedIn DM activity
     * 
     * @param int $leadId Lead ID
     * @param string $message DM message
     * @return int|bool Activity ID or false
     */
    public function logDM($leadId, $message) {
        return $this->log([
            'lead_id' => $leadId,
            'activity_type' => 'dm',
            'content' => $message
        ]);
    }
    
    /**
     * Get activity timeline for a lead (with lead details)
     * 
     * @param int $leadId Lead ID
     * @return array Timeline entries
     */
    public function getTimeline($leadId) {
        $query = "
            SELECT a.*, l.venue_name, l.decision_maker
            FROM activities a
            JOIN leads l ON a.lead_id = l.id
            WHERE a.lead_id = :lead_id
            ORDER BY a.activity_date DESC
        ";
        
        return $this->db->select($query, ['lead_id' => $leadId]);
    }
    
    /**
     * Get recent activities across all leads
     * 
     * @param int $limit Number of activities
     * @return array Recent activities
     */
    public function getRecent($limit = 50) {
        $query = "
            SELECT a.*, l.venue_name, l.decision_maker
            FROM activities a
            JOIN leads l ON a.lead_id = l.id
            ORDER BY a.activity_date DESC
            LIMIT :limit
        ";
        
        $stmt = $this->db->getConnection()->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get activity count by type for date range
     * 
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return array Activity counts
     */
    public function getActivityStats($startDate, $endDate) {
        $query = "
            SELECT 
                activity_type,
                COUNT(*) as count,
                DATE(activity_date) as date
            FROM activities
            WHERE activity_date BETWEEN :start_date AND :end_date
            GROUP BY activity_type, DATE(activity_date)
            ORDER BY date DESC
        ";
        
        return $this->db->select($query, [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
    }
    
    /**
     * Get last activity for a lead
     * 
     * @param int $leadId Lead ID
     * @return array|null Last activity
     */
    public function getLastActivity($leadId) {
        return $this->db->selectOne(
            "SELECT * FROM activities WHERE lead_id = :lead_id ORDER BY activity_date DESC LIMIT 1",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Update activity
     * 
     * @param int $id Activity ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('activities', $data, 'id = :id', ['id' => $id]);
    }
    
    /**
     * Delete activity
     * 
     * @param int $id Activity ID
     * @return bool Success status
     */
    public function delete($id) {
        return $this->db->delete('activities', 'id = :id', ['id' => $id]);
    }
}
