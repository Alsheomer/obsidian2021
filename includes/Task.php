<?php
/**
 * Task Model Class
 * 
 * Handles follow-up tasks and reminders
 */

require_once __DIR__ . '/Database.php';

class Task {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new task
     * 
     * @param array $data Task data
     * @return int|bool Task ID or false
     */
    public function create($data) {
        $required = ['lead_id', 'task_type', 'title', 'due_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return $this->db->insert('tasks', $data);
    }
    
    /**
     * Get task by ID
     * 
     * @param int $id Task ID
     * @return array|null Task data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM tasks WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Get tasks for a lead
     * 
     * @param int $leadId Lead ID
     * @param string $status Status filter (optional)
     * @return array Tasks
     */
    public function getByLead($leadId, $status = null) {
        if ($status) {
            return $this->db->select(
                "SELECT * FROM tasks WHERE lead_id = :lead_id AND status = :status ORDER BY due_date ASC",
                ['lead_id' => $leadId, 'status' => $status]
            );
        }
        
        return $this->db->select(
            "SELECT * FROM tasks WHERE lead_id = :lead_id ORDER BY due_date ASC",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Get today's tasks (Do List)
     * 
     * @return array Today's tasks with lead details
     */
    public function getTodaysTasks() {
        $query = "
            SELECT t.*, l.venue_name, l.decision_maker, l.phone, l.email
            FROM tasks t
            JOIN leads l ON t.lead_id = l.id
            WHERE t.status = 'pending' 
            AND t.due_date <= CURDATE()
            ORDER BY t.priority DESC, t.due_date ASC
        ";
        
        return $this->db->select($query);
    }
    
    /**
     * Get overdue tasks
     * 
     * @return array Overdue tasks
     */
    public function getOverdue() {
        $query = "
            SELECT t.*, l.venue_name, l.decision_maker
            FROM tasks t
            JOIN leads l ON t.lead_id = l.id
            WHERE t.status = 'pending' 
            AND t.due_date < CURDATE()
            ORDER BY t.due_date ASC
        ";
        
        return $this->db->select($query);
    }
    
    /**
     * Get upcoming tasks
     * 
     * @param int $days Number of days to look ahead
     * @return array Upcoming tasks
     */
    public function getUpcoming($days = 7) {
        $query = "
            SELECT t.*, l.venue_name, l.decision_maker
            FROM tasks t
            JOIN leads l ON t.lead_id = l.id
            WHERE t.status = 'pending' 
            AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
            ORDER BY t.due_date ASC
        ";
        
        return $this->db->select($query, ['days' => $days]);
    }
    
    /**
     * Mark task as completed
     * 
     * @param int $id Task ID
     * @return bool Success status
     */
    public function markCompleted($id) {
        return $this->db->update('tasks', [
            'status' => 'completed',
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = :id', ['id' => $id]);
    }
    
    /**
     * Update task
     * 
     * @param int $id Task ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('tasks', $data, 'id = :id', ['id' => $id]);
    }
    
    /**
     * Delete task
     * 
     * @param int $id Task ID
     * @return bool Success status
     */
    public function delete($id) {
        return $this->db->delete('tasks', 'id = :id', ['id' => $id]);
    }
    
    /**
     * Create auto follow-up task after activity
     * 
     * @param int $leadId Lead ID
     * @param string $activityType Type of activity that triggered this
     * @param int $daysUntilDue Days until task is due
     * @return int|bool Task ID or false
     */
    public function createAutoFollowUp($leadId, $activityType, $daysUntilDue = 2) {
        $titles = [
            'email' => 'Follow up on email',
            'call' => 'Follow up on call',
            'meeting' => 'Follow up on meeting',
            'dm' => 'Follow up on LinkedIn message'
        ];
        
        $title = $titles[$activityType] ?? 'Follow up';
        $dueDate = date('Y-m-d', strtotime("+{$daysUntilDue} days"));
        
        return $this->create([
            'lead_id' => $leadId,
            'task_type' => 'follow_up',
            'title' => $title,
            'due_date' => $dueDate,
            'priority' => 'medium'
        ]);
    }
    
    /**
     * Get task statistics
     * 
     * @return array Task stats
     */
    public function getStats() {
        $query = "
            SELECT 
                status,
                COUNT(*) as count
            FROM tasks
            GROUP BY status
        ";
        
        $results = $this->db->select($query);
        $stats = [];
        foreach ($results as $row) {
            $stats[$row['status']] = $row['count'];
        }
        return $stats;
    }
    
    /**
     * Snooze task to a new date
     * 
     * @param int $id Task ID
     * @param string $newDate New due date
     * @return bool Success status
     */
    public function snooze($id, $newDate) {
        return $this->update($id, ['due_date' => $newDate]);
    }
}
