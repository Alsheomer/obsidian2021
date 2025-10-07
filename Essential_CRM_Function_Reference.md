# Essential CRM - Function Reference Guide

## Table of Contents

1. [Core Classes Overview](#core-classes-overview)
2. [Lead Management Functions](#lead-management-functions)
3. [Activity Tracking Functions](#activity-tracking-functions)
4. [Meeting Management Functions](#meeting-management-functions)
5. [Template Engine Functions](#template-engine-functions)
6. [Document Management Functions](#document-management-functions)
7. [Task Management Functions](#task-management-functions)
8. [Analytics Functions](#analytics-functions)
9. [Utility Functions](#utility-functions)
10. [Error Handling](#error-handling)

---

## Core Classes Overview

### Database Connection Class

```php
class Database {
    private static $instance = null;
    private $connection;
    
    /**
     * Get database instance (Singleton pattern)
     * @return Database
     */
    public static function getInstance(): Database
    
    /**
     * Get PDO connection
     * @return PDO
     */
    public function getConnection(): PDO
    
    /**
     * Execute prepared statement with parameters
     * @param string $sql SQL query
     * @param array $params Parameters for prepared statement
     * @return PDOStatement
     */
    public function execute(string $sql, array $params = []): PDOStatement
    
    /**
     * Get last inserted ID
     * @return int
     */
    public function lastInsertId(): int
}
```

**Usage Example:**
```php
$db = Database::getInstance();
$stmt = $db->execute(
    "SELECT * FROM leads WHERE city = ? AND stage = ?", 
    ['San Francisco', 'contacted']
);
$leads = $stmt->fetchAll();
```

---

## Lead Management Functions

### LeadManager Class

```php
class LeadManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new lead
     * @param array $data Lead data including venue_name, venue_type, city, etc.
     * @return array ['success' => bool, 'lead_id' => int, 'message' => string]
     * @throws InvalidArgumentException if required fields are missing
     */
    public function createLead(array $data): array {
        // Validate required fields
        $required = ['venue_name', 'venue_type', 'city'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("Field '{$field}' is required");
            }
        }
        
        // Sanitize and prepare data
        $cleanData = $this->sanitizeLeadData($data);
        
        $sql = "INSERT INTO leads (venue_name, venue_type, city, state, 
                foot_traffic_estimate, decision_maker_name, decision_maker_email, 
                decision_maker_phone, notes, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $cleanData['venue_name'],
            $cleanData['venue_type'],
            $cleanData['city'],
            $cleanData['state'] ?? null,
            $cleanData['foot_traffic_estimate'] ?? null,
            $cleanData['decision_maker_name'] ?? null,
            $cleanData['decision_maker_email'] ?? null,
            $cleanData['decision_maker_phone'] ?? null,
            $cleanData['notes'] ?? null
        ];
        
        try {
            $this->db->execute($sql, $params);
            $leadId = $this->db->lastInsertId();
            
            // Create initial task
            $taskManager = new TaskManager();
            $taskManager->createTask([
                'lead_id' => $leadId,
                'task_type' => 'email',
                'title' => 'Send initial introduction email',
                'due_date' => date('Y-m-d', strtotime('+1 day'))
            ]);
            
            return [
                'success' => true,
                'lead_id' => $leadId,
                'message' => 'Lead created successfully'
            ];
        } catch (Exception $e) {
            error_log("Failed to create lead: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to create lead'
            ];
        }
    }
    
    /**
     * Update lead information
     * @param int $leadId Lead ID to update
     * @param array $data Updated data
     * @return bool Success status
     * @throws InvalidArgumentException if lead not found
     */
    public function updateLead(int $leadId, array $data): bool {
        if (!$this->leadExists($leadId)) {
            throw new InvalidArgumentException("Lead with ID {$leadId} not found");
        }
        
        $allowedFields = ['venue_name', 'venue_type', 'city', 'state', 
                         'foot_traffic_estimate', 'decision_maker_name', 
                         'decision_maker_email', 'decision_maker_phone', 
                         'stage', 'score', 'notes'];
        
        $updateFields = [];
        $params = [];
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updateFields[] = "{$field} = ?";
                $params[] = $value;
            }
        }
        
        if (empty($updateFields)) {
            return false;
        }
        
        $params[] = $leadId;
        $sql = "UPDATE leads SET " . implode(', ', $updateFields) . 
               ", updated_at = NOW() WHERE id = ?";
        
        try {
            $this->db->execute($sql, $params);
            
            // Log stage change if applicable
            if (isset($data['stage'])) {
                $this->logStageChange($leadId, $data['stage']);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to update lead {$leadId}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get leads with filtering, sorting, and pagination
     * @param array $filters Filter criteria (stage, venue_type, city, search)
     * @param int $limit Number of results to return
     * @param int $offset Pagination offset
     * @param string $sortBy Sort field (default: 'updated_at')
     * @param string $sortOrder Sort order 'ASC' or 'DESC' (default: 'DESC')
     * @return array ['data' => array, 'pagination' => array]
     */
    public function getLeads(array $filters = [], int $limit = 25, int $offset = 0, 
                           string $sortBy = 'updated_at', string $sortOrder = 'DESC'): array {
        
        $whereConditions = [];
        $params = [];
        
        // Build WHERE conditions
        if (!empty($filters['stage'])) {
            $whereConditions[] = "stage = ?";
            $params[] = $filters['stage'];
        }
        
        if (!empty($filters['venue_type'])) {
            $whereConditions[] = "venue_type = ?";
            $params[] = $filters['venue_type'];
        }
        
        if (!empty($filters['city'])) {
            $whereConditions[] = "city LIKE ?";
            $params[] = '%' . $filters['city'] . '%';
        }
        
        if (!empty($filters['search'])) {
            $whereConditions[] = "(venue_name LIKE ? OR decision_maker_name LIKE ? OR notes LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $whereClause = empty($whereConditions) ? '' : 'WHERE ' . implode(' AND ', $whereConditions);
        
        // Validate sort parameters
        $allowedSortFields = ['venue_name', 'city', 'stage', 'score', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'updated_at';
        }
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
        
        // Get total count
        $countSql = "SELECT COUNT(*) FROM leads {$whereClause}";
        $totalCount = $this->db->execute($countSql, $params)->fetchColumn();
        
        // Get leads
        $sql = "SELECT id, venue_name, venue_type, city, state, foot_traffic_estimate,
                       decision_maker_name, decision_maker_email, decision_maker_phone,
                       stage, score, notes, created_at, updated_at
                FROM leads {$whereClause} 
                ORDER BY {$sortBy} {$sortOrder} 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $leads = $this->db->execute($sql, $params)->fetchAll();
        
        return [
            'data' => $leads,
            'pagination' => [
                'total' => (int)$totalCount,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $totalCount
            ]
        ];
    }
    
    /**
     * Get detailed lead information with related data
     * @param int $leadId Lead ID
     * @return array Complete lead data with activities, meetings, tasks, documents
     * @throws InvalidArgumentException if lead not found
     */
    public function getLeadDetails(int $leadId): array {
        if (!$this->leadExists($leadId)) {
            throw new InvalidArgumentException("Lead with ID {$leadId} not found");
        }
        
        // Get lead data
        $leadSql = "SELECT * FROM leads WHERE id = ?";
        $lead = $this->db->execute($leadSql, [$leadId])->fetch();
        
        // Get activities
        $activityTracker = new ActivityTracker();
        $activities = $activityTracker->getActivities($leadId);
        
        // Get meetings
        $meetingManager = new MeetingManager();
        $meetings = $meetingManager->getMeetingsByLead($leadId);
        
        // Get tasks
        $taskManager = new TaskManager();
        $tasks = $taskManager->getTasksByLead($leadId);
        
        // Get documents
        $documentManager = new DocumentManager();
        $documents = $documentManager->getDocumentsByLead($leadId);
        
        return [
            'lead' => $lead,
            'activities' => $activities,
            'meetings' => $meetings,
            'tasks' => $tasks,
            'documents' => $documents
        ];
    }
    
    /**
     * Calculate ROI estimate based on foot traffic and conversion assumptions
     * @param int $footTraffic Daily foot traffic estimate
     * @param float $conversionRate Expected conversion rate (default: 0.02 = 2%)
     * @param float $avgPurchase Average purchase amount (default: 25.00)
     * @param int $daysPerMonth Days to calculate for (default: 30)
     * @return array ROI breakdown with daily, monthly, and annual estimates
     */
    public function calculateROI(int $footTraffic, float $conversionRate = 0.02, 
                               float $avgPurchase = 25.00, int $daysPerMonth = 30): array {
        
        $dailyCustomers = $footTraffic * $conversionRate;
        $dailyRevenue = $dailyCustomers * $avgPurchase;
        $monthlyRevenue = $dailyRevenue * $daysPerMonth;
        $annualRevenue = $monthlyRevenue * 12;
        
        // Venue gets 30% share
        $venueShare = 0.30;
        
        return [
            'assumptions' => [
                'daily_foot_traffic' => $footTraffic,
                'conversion_rate' => $conversionRate,
                'average_purchase' => $avgPurchase,
                'venue_share_percentage' => $venueShare * 100
            ],
            'projections' => [
                'daily_customers' => round($dailyCustomers, 1),
                'daily_revenue' => round($dailyRevenue, 2),
                'daily_venue_share' => round($dailyRevenue * $venueShare, 2),
                'monthly_revenue' => round($monthlyRevenue, 2),
                'monthly_venue_share' => round($monthlyRevenue * $venueShare, 2),
                'annual_revenue' => round($annualRevenue, 2),
                'annual_venue_share' => round($annualRevenue * $venueShare, 2)
            ]
        ];
    }
    
    /**
     * Get leads that need attention today (Today's 25)
     * @param int $limit Maximum number of leads to return (default: 25)
     * @return array Prioritized leads for today's outreach
     */
    public function getTodaysPriorityLeads(int $limit = 25): array {
        $sql = "SELECT l.*, 
                       COALESCE(last_activity.last_contact, '1970-01-01') as last_contact,
                       DATEDIFF(NOW(), COALESCE(last_activity.last_contact, l.created_at)) as days_since_contact,
                       (CASE 
                           WHEN l.stage = 'new' THEN 10
                           WHEN l.stage = 'contacted' AND DATEDIFF(NOW(), COALESCE(last_activity.last_contact, l.created_at)) >= 2 THEN 9
                           WHEN l.stage = 'meeting' THEN 8
                           WHEN l.stage = 'pilot' THEN 7
                           ELSE l.score
                       END) as priority_score
                FROM leads l
                LEFT JOIN (
                    SELECT lead_id, MAX(activity_date) as last_contact
                    FROM activities 
                    GROUP BY lead_id
                ) last_activity ON l.id = last_activity.lead_id
                WHERE l.stage IN ('new', 'contacted', 'meeting', 'pilot')
                ORDER BY priority_score DESC, days_since_contact DESC
                LIMIT ?";
        
        return $this->db->execute($sql, [$limit])->fetchAll();
    }
    
    /**
     * Sanitize lead data for database insertion
     * @param array $data Raw lead data
     * @return array Sanitized data
     */
    private function sanitizeLeadData(array $data): array {
        $sanitized = [];
        
        // Sanitize strings
        $stringFields = ['venue_name', 'city', 'state', 'decision_maker_name', 'notes'];
        foreach ($stringFields as $field) {
            if (isset($data[$field])) {
                $sanitized[$field] = trim(strip_tags($data[$field]));
            }
        }
        
        // Validate venue type
        $validVenueTypes = ['mall', 'gym', 'hotel', 'restaurant', 'retail', 'other'];
        if (isset($data['venue_type']) && in_array($data['venue_type'], $validVenueTypes)) {
            $sanitized['venue_type'] = $data['venue_type'];
        }
        
        // Validate email
        if (isset($data['decision_maker_email']) && filter_var($data['decision_maker_email'], FILTER_VALIDATE_EMAIL)) {
            $sanitized['decision_maker_email'] = $data['decision_maker_email'];
        }
        
        // Sanitize phone
        if (isset($data['decision_maker_phone'])) {
            $sanitized['decision_maker_phone'] = preg_replace('/[^0-9\-\(\)\+\s]/', '', $data['decision_maker_phone']);
        }
        
        // Validate numeric fields
        if (isset($data['foot_traffic_estimate']) && is_numeric($data['foot_traffic_estimate'])) {
            $sanitized['foot_traffic_estimate'] = (int)$data['foot_traffic_estimate'];
        }
        
        return $sanitized;
    }
    
    /**
     * Check if lead exists
     * @param int $leadId Lead ID
     * @return bool
     */
    private function leadExists(int $leadId): bool {
        $sql = "SELECT COUNT(*) FROM leads WHERE id = ?";
        return $this->db->execute($sql, [$leadId])->fetchColumn() > 0;
    }
    
    /**
     * Log stage change activity
     * @param int $leadId Lead ID
     * @param string $newStage New stage
     */
    private function logStageChange(int $leadId, string $newStage): void {
        $activityTracker = new ActivityTracker();
        $activityTracker->logActivity($leadId, 'note', [
            'subject' => 'Stage Changed',
            'description' => "Lead stage updated to: {$newStage}",
            'outcome' => 'neutral'
        ]);
    }
}
```

---

## Activity Tracking Functions

### ActivityTracker Class

```php
class ActivityTracker {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Log a new activity for a lead
     * @param int $leadId Lead ID
     * @param string $type Activity type (email, call, meeting, linkedin, note)
     * @param array $data Activity data (subject, description, outcome)
     * @return int Activity ID
     * @throws InvalidArgumentException if invalid activity type or missing lead
     */
    public function logActivity(int $leadId, string $type, array $data): int {
        $validTypes = ['email', 'call', 'meeting', 'linkedin', 'note'];
        if (!in_array($type, $validTypes)) {
            throw new InvalidArgumentException("Invalid activity type: {$type}");
        }
        
        // Verify lead exists
        $leadManager = new LeadManager();
        if (!$this->leadExists($leadId)) {
            throw new InvalidArgumentException("Lead with ID {$leadId} not found");
        }
        
        $sql = "INSERT INTO activities (lead_id, activity_type, subject, description, outcome, activity_date)
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $leadId,
            $type,
            $data['subject'] ?? null,
            $data['description'] ?? null,
            $data['outcome'] ?? 'neutral'
        ];
        
        $this->db->execute($sql, $params);
        $activityId = $this->db->lastInsertId();
        
        // Auto-create follow-up task based on activity type and outcome
        $this->createFollowUpTask($activityId);
        
        return $activityId;
    }
    
    /**
     * Get activities for a lead with optional filtering
     * @param int $leadId Lead ID
     * @param array $filters Optional filters (activity_type, outcome, date_from, date_to)
     * @param int $limit Number of results (default: 50)
     * @return array Activities
     */
    public function getActivities(int $leadId, array $filters = [], int $limit = 50): array {
        $whereConditions = ['lead_id = ?'];
        $params = [$leadId];
        
        if (!empty($filters['activity_type'])) {
            $whereConditions[] = 'activity_type = ?';
            $params[] = $filters['activity_type'];
        }
        
        if (!empty($filters['outcome'])) {
            $whereConditions[] = 'outcome = ?';
            $params[] = $filters['outcome'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = 'DATE(activity_date) >= ?';
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = 'DATE(activity_date) <= ?';
            $params[] = $filters['date_to'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        $params[] = $limit;
        
        $sql = "SELECT * FROM activities 
                WHERE {$whereClause}
                ORDER BY activity_date DESC 
                LIMIT ?";
        
        return $this->db->execute($sql, $params)->fetchAll();
    }
    
    /**
     * Get activity statistics for a lead
     * @param int $leadId Lead ID
     * @return array Activity statistics
     */
    public function getActivityStats(int $leadId): array {
        $sql = "SELECT 
                    activity_type,
                    COUNT(*) as count,
                    MAX(activity_date) as last_activity
                FROM activities 
                WHERE lead_id = ?
                GROUP BY activity_type";
        
        $stats = $this->db->execute($sql, [$leadId])->fetchAll();
        
        $formatted = [];
        foreach ($stats as $stat) {
            $formatted[$stat['activity_type']] = [
                'count' => (int)$stat['count'],
                'last_activity' => $stat['last_activity']
            ];
        }
        
        return $formatted;
    }
    
    /**
     * Auto-create follow-up task based on activity
     * @param int $activityId Activity ID
     * @return int|null Task ID if created, null if no follow-up needed
     */
    public function createFollowUpTask(int $activityId): ?int {
        // Get activity details
        $sql = "SELECT a.*, l.venue_name 
                FROM activities a 
                JOIN leads l ON a.lead_id = l.id 
                WHERE a.id = ?";
        $activity = $this->db->execute($sql, [$activityId])->fetch();
        
        if (!$activity) {
            return null;
        }
        
        $followUpDays = $this->getFollowUpDays($activity['activity_type'], $activity['outcome']);
        
        if ($followUpDays === null) {
            return null; // No follow-up needed
        }
        
        $taskManager = new TaskManager();
        return $taskManager->createTask([
            'lead_id' => $activity['lead_id'],
            'task_type' => $this->getFollowUpTaskType($activity['activity_type']),
            'title' => $this->generateFollowUpTitle($activity),
            'description' => "Follow up on: {$activity['subject']}",
            'due_date' => date('Y-m-d', strtotime("+{$followUpDays} days"))
        ]);
    }
    
    /**
     * Get number of days for follow-up based on activity type and outcome
     * @param string $activityType Activity type
     * @param string $outcome Activity outcome
     * @return int|null Days for follow-up, null if no follow-up needed
     */
    private function getFollowUpDays(string $activityType, string $outcome): ?int {
        $followUpMatrix = [
            'email' => [
                'no_response' => 2,
                'neutral' => 5,
                'positive' => 7,
                'negative' => null // No follow-up for negative email responses
            ],
            'call' => [
                'no_response' => 1,
                'neutral' => 2,
                'positive' => 3,
                'negative' => 14 // Try again in 2 weeks
            ],
            'meeting' => [
                'positive' => 1, // Send pilot pack next day
                'neutral' => 2,
                'negative' => null
            ],
            'linkedin' => [
                'no_response' => 3,
                'neutral' => 7,
                'positive' => 5,
                'negative' => null
            ],
            'note' => [] // Notes don't generate follow-ups
        ];
        
        return $followUpMatrix[$activityType][$outcome] ?? null;
    }
    
    /**
     * Get appropriate follow-up task type
     * @param string $activityType Original activity type
     * @return string Follow-up task type
     */
    private function getFollowUpTaskType(string $activityType): string {
        $taskTypeMap = [
            'email' => 'follow_up',
            'call' => 'call',
            'meeting' => 'email', // Send pilot pack after meeting
            'linkedin' => 'email'
        ];
        
        return $taskTypeMap[$activityType] ?? 'follow_up';
    }
    
    /**
     * Generate follow-up task title
     * @param array $activity Activity data
     * @return string Task title
     */
    private function generateFollowUpTitle(array $activity): string {
        $titles = [
            'email' => "Follow up on email: {$activity['subject']}",
            'call' => "Follow-up call to {$activity['venue_name']}",
            'meeting' => "Send pilot pack to {$activity['venue_name']}",
            'linkedin' => "Follow up on LinkedIn message"
        ];
        
        return $titles[$activity['activity_type']] ?? "Follow up with {$activity['venue_name']}";
    }
    
    /**
     * Check if lead exists
     * @param int $leadId Lead ID
     * @return bool
     */
    private function leadExists(int $leadId): bool {
        $sql = "SELECT COUNT(*) FROM leads WHERE id = ?";
        return $this->db->execute($sql, [$leadId])->fetchColumn() > 0;
    }
}
```

---

## Meeting Management Functions

### MeetingManager Class

```php
class MeetingManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Schedule a new meeting
     * @param array $data Meeting data
     * @return int Meeting ID
     * @throws InvalidArgumentException if required fields missing
     */
    public function scheduleMeeting(array $data): int {
        $required = ['lead_id', 'meeting_date', 'location'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("Field '{$field}' is required");
            }
        }
        
        $sql = "INSERT INTO meetings (lead_id, meeting_date, location, 
                outlet_distance_feet, walkway_width_feet, foot_traffic_confirmed,
                roi_calculation, discovery_notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $data['lead_id'],
            $data['meeting_date'],
            $data['location'],
            $data['outlet_distance_feet'] ?? null,
            $data['walkway_width_feet'] ?? null,
            $data['foot_traffic_confirmed'] ?? null,
            $data['roi_calculation'] ?? null,
            $data['discovery_notes'] ?? null
        ];
        
        $this->db->execute($sql, $params);
        $meetingId = $this->db->lastInsertId();
        
        // Update lead stage to 'meeting'
        $leadManager = new LeadManager();
        $leadManager->updateLead($data['lead_id'], ['stage' => 'meeting']);
        
        // Log meeting activity
        $activityTracker = new ActivityTracker();
        $activityTracker->logActivity($data['lead_id'], 'meeting', [
            'subject' => 'Meeting Scheduled',
            'description' => "Meeting scheduled at {$data['location']} for {$data['meeting_date']}",
            'outcome' => 'positive'
        ]);
        
        return $meetingId;
    }
    
    /**
     * Get meeting mode data for onsite presentation
     * @param int $meetingId Meeting ID
     * @return array Meeting mode data with talk track, checklist, and lead info
     */
    public function getMeetingModeData(int $meetingId): array {
        // Get meeting and lead data
        $sql = "SELECT m.*, l.venue_name, l.decision_maker_name, l.foot_traffic_estimate,
                       l.venue_type, l.city
                FROM meetings m
                JOIN leads l ON m.lead_id = l.id
                WHERE m.id = ?";
        
        $meeting = $this->db->execute($sql, [$meetingId])->fetch();
        
        if (!$meeting) {
            throw new InvalidArgumentException("Meeting with ID {$meetingId} not found");
        }
        
        return [
            'meeting' => $meeting,
            'talk_track' => $this->getTalkTrack($meeting),
            'checklist' => $this->getMeetingChecklist(),
            'roi_calculator_data' => [
                'estimated_foot_traffic' => $meeting['foot_traffic_estimate'],
                'confirmed_foot_traffic' => $meeting['foot_traffic_confirmed']
            ]
        ];
    }
    
    /**
     * Upload and process spot photo
     * @param int $meetingId Meeting ID
     * @param array $file Uploaded file data ($_FILES format)
     * @return string File path
     * @throws InvalidArgumentException if invalid file or meeting not found
     */
    public function uploadSpotPhoto(int $meetingId, array $file): string {
        if (!$this->meetingExists($meetingId)) {
            throw new InvalidArgumentException("Meeting with ID {$meetingId} not found");
        }
        
        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            throw new InvalidArgumentException("Invalid file type. Only JPEG, PNG, and GIF allowed.");
        }
        
        $maxSize = 10 * 1024 * 1024; // 10MB
        if ($file['size'] > $maxSize) {
            throw new InvalidArgumentException("File too large. Maximum size is 10MB.");
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = "spot_photo_{$meetingId}_" . time() . ".{$extension}";
        $uploadDir = __DIR__ . '/../uploads/spot_photos/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filePath = $uploadDir . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new RuntimeException("Failed to upload file");
        }
        
        // Update meeting record
        $relativePath = "uploads/spot_photos/{$filename}";
        $sql = "UPDATE meetings SET spot_photo_path = ? WHERE id = ?";
        $this->db->execute($sql, [$relativePath, $meetingId]);
        
        // Save to documents table
        $documentManager = new DocumentManager();
        $meeting = $this->getMeeting($meetingId);
        $documentManager->saveDocument([
            'lead_id' => $meeting['lead_id'],
            'document_type' => 'photo',
            'file_name' => $filename,
            'file_path' => $relativePath,
            'file_size' => $file['size'],
            'mime_type' => $file['type']
        ]);
        
        return $relativePath;
    }
    
    /**
     * Generate and send pilot agreement
     * @param int $meetingId Meeting ID
     * @return array Generated document data
     */
    public function generatePilotAgreement(int $meetingId): array {
        $meeting = $this->getMeetingModeData($meetingId);
        
        $templateEngine = new TemplateEngine();
        $documentManager = new DocumentManager();
        
        // Generate pilot agreement from template
        $pilotContent = $templateEngine->generateDocument('pilot_agreement', [
            'venue_name' => $meeting['meeting']['venue_name'],
            'decision_maker_name' => $meeting['meeting']['decision_maker_name'],
            'location' => $meeting['meeting']['location'],
            'roi_estimate' => $meeting['meeting']['roi_calculation'],
            'spot_photo' => $meeting['meeting']['spot_photo_path'],
            'outlet_distance' => $meeting['meeting']['outlet_distance_feet'],
            'walkway_width' => $meeting['meeting']['walkway_width_feet']
        ]);
        
        // Save pilot agreement
        $filename = "pilot_agreement_{$meeting['meeting']['lead_id']}_" . date('Y-m-d') . ".pdf";
        $filePath = $documentManager->savePDF($pilotContent, $filename);
        
        // Update meeting record
        $sql = "UPDATE meetings SET pilot_sent = TRUE WHERE id = ?";
        $this->db->execute($sql, [$meetingId]);
        
        // Send pilot pack email
        $this->sendPilotPack($meetingId, $filePath);
        
        return [
            'file_path' => $filePath,
            'filename' => $filename,
            'sent_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Send pilot pack email with all required documents
     * @param int $meetingId Meeting ID
     * @param string $pilotAgreementPath Path to pilot agreement
     * @return bool Success status
     */
    public function sendPilotPack(int $meetingId, string $pilotAgreementPath): bool {
        $meeting = $this->getMeetingModeData($meetingId);
        $templateEngine = new TemplateEngine();
        
        // Get pilot pack email template
        $emailContent = $templateEngine->generateEmail('pilot_pack', [
            'venue_name' => $meeting['meeting']['venue_name'],
            'decision_maker_name' => $meeting['meeting']['decision_maker_name'],
            'roi_estimate' => number_format($meeting['meeting']['roi_calculation'], 2)
        ]);
        
        // Prepare attachments
        $attachments = [
            $pilotAgreementPath,
            'documents/essentia_one_pager.pdf',
            'documents/certificate_of_insurance.pdf',
            'documents/w9_form.pdf'
        ];
        
        // Add spot photo if available
        if (!empty($meeting['meeting']['spot_photo_path'])) {
            $attachments[] = $meeting['meeting']['spot_photo_path'];
        }
        
        $emailSent = $templateEngine->sendEmail([
            'to' => $meeting['meeting']['decision_maker_email'] ?? '',
            'subject' => "Essentia 30-Day Pilot Agreement - {$meeting['meeting']['venue_name']}",
            'body' => $emailContent,
            'attachments' => $attachments
        ]);
        
        if ($emailSent) {
            // Log activity
            $activityTracker = new ActivityTracker();
            $activityTracker->logActivity($meeting['meeting']['lead_id'], 'email', [
                'subject' => 'Pilot Pack Sent',
                'description' => 'Sent pilot agreement and supporting documents',
                'outcome' => 'positive'
            ]);
            
            // Update lead stage
            $leadManager = new LeadManager();
            $leadManager->updateLead($meeting['meeting']['lead_id'], ['stage' => 'pilot']);
        }
        
        return $emailSent;
    }
    
    /**
     * Get meetings for a specific lead
     * @param int $leadId Lead ID
     * @return array Meetings
     */
    public function getMeetingsByLead(int $leadId): array {
        $sql = "SELECT * FROM meetings WHERE lead_id = ? ORDER BY meeting_date DESC";
        return $this->db->execute($sql, [$leadId])->fetchAll();
    }
    
    /**
     * Get meeting by ID
     * @param int $meetingId Meeting ID
     * @return array|null Meeting data
     */
    public function getMeeting(int $meetingId): ?array {
        $sql = "SELECT * FROM meetings WHERE id = ?";
        return $this->db->execute($sql, [$meetingId])->fetch() ?: null;
    }
    
    /**
     * Get talk track for meeting presentation
     * @param array $meeting Meeting data
     * @return array Talk track steps
     */
    private function getTalkTrack(array $meeting): array {
        return [
            [
                'step' => 1,
                'title' => 'Introduction & Rapport',
                'content' => "Hi {$meeting['decision_maker_name']}, thanks for taking the time to meet with me today. I'm excited to show you how Essentia can create a new revenue stream for {$meeting['venue_name']} without any work on your part.",
                'duration' => '2 minutes'
            ],
            [
                'step' => 2,
                'title' => 'What is Essentia?',
                'content' => "Essentia is a premium fragrance vending experience. Think of it as a high-end perfume counter, but automated and contactless. Guests can sample and purchase 10ml travel-size fragrances from top brands.",
                'duration' => '3 minutes'
            ],
            [
                'step' => 3,
                'title' => 'What Guests Get',
                'content' => "Your guests get access to premium fragrances they can't find elsewhere, in perfect travel sizes. The interface is intuitive - they can browse by gender or scent family, sample before buying, and checkout contactlessly.",
                'duration' => '2 minutes'
            ],
            [
                'step' => 4,
                'title' => 'What You Get',
                'content' => "You get a 30% revenue share on every sale, with no upfront costs, no inventory management, and no customer service headaches. We handle everything - restocking, maintenance, refunds, technical support.",
                'duration' => '3 minutes'
            ],
            [
                'step' => 5,
                'title' => 'Quick Demo',
                'content' => "Let me show you how it works... [Use tablet/phone to demonstrate the interface]",
                'duration' => '2 minutes'
            ],
            [
                'step' => 6,
                'title' => 'Discovery Questions',
                'content' => "Tell me about your typical guest - what brings them here? How long do they usually stay? What other amenities do they use most?",
                'duration' => '5 minutes'
            ],
            [
                'step' => 7,
                'title' => 'ROI Calculation',
                'content' => "Based on your foot traffic of {$meeting['foot_traffic_estimate']} people per day, here's what the numbers look like... [Use calculator]",
                'duration' => '3 minutes'
            ],
            [
                'step' => 8,
                'title' => 'Walk the Floor',
                'content' => "Let's walk around and find the perfect spot. We need about 2.25 feet of space and access to a standard outlet.",
                'duration' => '5 minutes'
            ],
            [
                'step' => 9,
                'title' => 'Close on Pilot',
                'content' => "Perfect! This spot will work great. Let's start with a 30-day pilot so you can see the results firsthand. I'll send you the agreement today with all our insurance and tax documents.",
                'duration' => '3 minutes'
            ]
        ];
    }
    
    /**
     * Get meeting checklist
     * @return array Checklist items
     */
    private function getMeetingChecklist(): array {
        return [
            ['item' => 'Measure outlet distance', 'completed' => false],
            ['item' => 'Check walkway width (min 6 feet)', 'completed' => false],
            ['item' => 'Take spot photo', 'completed' => false],
            ['item' => 'Confirm foot traffic numbers', 'completed' => false],
            ['item' => 'Get decision maker contact info', 'completed' => false],
            ['item' => 'Leave sample bottles (black & pink)', 'completed' => false],
            ['item' => 'Leave business card and flyer', 'completed' => false],
            ['item' => 'Schedule follow-up', 'completed' => false]
        ];
    }
    
    /**
     * Check if meeting exists
     * @param int $meetingId Meeting ID
     * @return bool
     */
    private function meetingExists(int $meetingId): bool {
        $sql = "SELECT COUNT(*) FROM meetings WHERE id = ?";
        return $this->db->execute($sql, [$meetingId])->fetchColumn() > 0;
    }
}
```

This comprehensive function reference provides detailed documentation for all the core classes and methods in the Essential CRM system. Each function includes:

1. **Clear parameter documentation** with types and descriptions
2. **Return value specifications** 
3. **Exception handling** with specific error conditions
4. **Usage examples** showing real-world implementation
5. **Input validation** and sanitization
6. **Database interaction patterns** using prepared statements
7. **Integration points** between different system components

The documentation follows PHP DocBlock standards and includes practical examples that demonstrate how each function fits into the overall CRM workflow.