<?php
/**
 * Lead Model Class
 * 
 * Handles all operations related to leads (venues)
 */

require_once __DIR__ . '/Database.php';

class Lead {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new lead
     * 
     * @param array $data Lead data
     * @return int|bool Lead ID or false
     */
    public function create($data) {
        $required = ['venue_name', 'venue_type', 'city'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return $this->db->insert('leads', $data);
    }
    
    /**
     * Get lead by ID
     * 
     * @param int $id Lead ID
     * @return array|null Lead data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM leads WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Get all leads with optional filters
     * 
     * @param array $filters Filters (stage, venue_type, etc.)
     * @param string $orderBy Order by column
     * @param string $order ASC or DESC
     * @return array Leads
     */
    public function getAll($filters = [], $orderBy = 'created_at', $order = 'DESC') {
        $where = [];
        $params = [];
        
        if (!empty($filters['stage'])) {
            $where[] = "stage = :stage";
            $params['stage'] = $filters['stage'];
        }
        
        if (!empty($filters['venue_type'])) {
            $where[] = "venue_type = :venue_type";
            $params['venue_type'] = $filters['venue_type'];
        }
        
        if (!empty($filters['score_min'])) {
            $where[] = "score >= :score_min";
            $params['score_min'] = $filters['score_min'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = "(venue_name LIKE :search OR city LIKE :search OR decision_maker LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $query = "SELECT * FROM leads {$whereClause} ORDER BY {$orderBy} {$order}";
        return $this->db->select($query, $params);
    }
    
    /**
     * Update lead
     * 
     * @param int $id Lead ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('leads', $data, 'id = :id', ['id' => $id]);
    }
    
    /**
     * Delete lead
     * 
     * @param int $id Lead ID
     * @return bool Success status
     */
    public function delete($id) {
        return $this->db->delete('leads', 'id = :id', ['id' => $id]);
    }
    
    /**
     * Update lead stage
     * 
     * @param int $id Lead ID
     * @param string $stage New stage
     * @return bool Success status
     */
    public function updateStage($id, $stage) {
        $validStages = ['new', 'contacted', 'meeting', 'pilot', 'installed', 'lost'];
        if (!in_array($stage, $validStages)) {
            return false;
        }
        
        return $this->update($id, ['stage' => $stage]);
    }
    
    /**
     * Get leads by stage
     * 
     * @param string $stage Stage name
     * @return array Leads
     */
    public function getByStage($stage) {
        return $this->getAll(['stage' => $stage]);
    }
    
    /**
     * Get leads for today's outreach (Today's 25)
     * Prioritizes by score, last contact date, and stage
     * 
     * @param int $limit Number of leads to return
     * @return array Leads
     */
    public function getTodaysOutreach($limit = 25) {
        $query = "
            SELECT l.*, 
                   MAX(a.activity_date) as last_contact,
                   DATEDIFF(NOW(), MAX(a.activity_date)) as days_since_contact
            FROM leads l
            LEFT JOIN activities a ON l.id = a.lead_id
            WHERE l.stage IN ('new', 'contacted')
            GROUP BY l.id
            ORDER BY 
                CASE 
                    WHEN MAX(a.activity_date) IS NULL THEN 0
                    ELSE DATEDIFF(NOW(), MAX(a.activity_date))
                END DESC,
                l.score DESC,
                l.created_at ASC
            LIMIT :limit
        ";
        
        $stmt = $this->db->getConnection()->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get lead statistics by stage
     * 
     * @return array Stage counts
     */
    public function getStageStats() {
        $query = "
            SELECT stage, COUNT(*) as count
            FROM leads
            GROUP BY stage
        ";
        
        $results = $this->db->select($query);
        $stats = [];
        foreach ($results as $row) {
            $stats[$row['stage']] = $row['count'];
        }
        return $stats;
    }
    
    /**
     * Get venue type conversion rates
     * 
     * @return array Conversion statistics by venue type
     */
    public function getConversionByVenueType() {
        $query = "
            SELECT 
                venue_type,
                COUNT(*) as total,
                SUM(CASE WHEN stage = 'installed' THEN 1 ELSE 0 END) as installed,
                SUM(CASE WHEN stage = 'pilot' THEN 1 ELSE 0 END) as pilot,
                ROUND((SUM(CASE WHEN stage = 'installed' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as conversion_rate
            FROM leads
            GROUP BY venue_type
            ORDER BY conversion_rate DESC
        ";
        
        return $this->db->select($query);
    }
    
    /**
     * Search leads
     * 
     * @param string $term Search term
     * @return array Matching leads
     */
    public function search($term) {
        return $this->getAll(['search' => $term]);
    }
    
    /**
     * Calculate ROI for a lead based on foot traffic
     * 
     * @param int $leadId Lead ID
     * @param float $conversionRate Conversion rate (default from settings)
     * @param float $avgSale Average sale amount
     * @return array ROI calculation
     */
    public function calculateROI($leadId, $conversionRate = null, $avgSale = null) {
        $lead = $this->getById($leadId);
        if (!$lead || !$lead['foot_traffic_estimate']) {
            return null;
        }
        
        $conversionRate = $conversionRate ?? DEFAULT_ROI_CONVERSION;
        $avgSale = $avgSale ?? DEFAULT_AVG_SALE;
        
        $dailyTransactions = $lead['foot_traffic_estimate'] * $conversionRate;
        $dailyRevenue = $dailyTransactions * $avgSale;
        $monthlyRevenue = $dailyRevenue * 30;
        
        // Assume 50% goes to venue
        $venueShare = $monthlyRevenue * 0.5;
        
        return [
            'foot_traffic' => $lead['foot_traffic_estimate'],
            'conversion_rate' => $conversionRate * 100 . '%',
            'daily_transactions' => round($dailyTransactions, 2),
            'daily_revenue' => round($dailyRevenue, 2),
            'monthly_revenue' => round($monthlyRevenue, 2),
            'venue_monthly_share' => round($venueShare, 2)
        ];
    }
}
