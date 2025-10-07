<?php
/**
 * Analytics Model Class
 * 
 * Handles statistics and reporting
 */

require_once __DIR__ . '/Database.php';

class Analytics {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Update daily stats
     * 
     * @param string $statType Type of stat to increment
     * @param int $count Count to add (default 1)
     * @return bool Success status
     */
    public function updateDailyStat($statType, $count = 1) {
        $today = date('Y-m-d');
        
        // Check if stat exists for today
        $existing = $this->db->selectOne(
            "SELECT * FROM stats WHERE stat_date = :date",
            ['date' => $today]
        );
        
        if ($existing) {
            // Update existing
            $query = "UPDATE stats SET {$statType} = {$statType} + :count WHERE stat_date = :date";
            return $this->db->execute($query, ['count' => $count, 'date' => $today]);
        } else {
            // Insert new
            return $this->db->insert('stats', [
                'stat_date' => $today,
                $statType => $count
            ]);
        }
    }
    
    /**
     * Get stats for a date range
     * 
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return array Stats
     */
    public function getStatsForRange($startDate, $endDate) {
        return $this->db->select(
            "SELECT * FROM stats WHERE stat_date BETWEEN :start AND :end ORDER BY stat_date DESC",
            ['start' => $startDate, 'end' => $endDate]
        );
    }
    
    /**
     * Get today's stats
     * 
     * @return array Today's stats
     */
    public function getTodaysStats() {
        $today = date('Y-m-d');
        $stats = $this->db->selectOne(
            "SELECT * FROM stats WHERE stat_date = :date",
            ['date' => $today]
        );
        
        if (!$stats) {
            return [
                'meetings_booked' => 0,
                'pilots_signed' => 0,
                'installs_completed' => 0,
                'leads_added' => 0,
                'emails_sent' => 0,
                'calls_made' => 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Get this week's stats
     * 
     * @return array Week's aggregated stats
     */
    public function getWeekStats() {
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));
        
        $query = "
            SELECT 
                SUM(meetings_booked) as meetings_booked,
                SUM(pilots_signed) as pilots_signed,
                SUM(installs_completed) as installs_completed,
                SUM(leads_added) as leads_added,
                SUM(emails_sent) as emails_sent,
                SUM(calls_made) as calls_made
            FROM stats
            WHERE stat_date BETWEEN :start AND :end
        ";
        
        return $this->db->selectOne($query, ['start' => $weekStart, 'end' => $weekEnd]);
    }
    
    /**
     * Get this month's stats
     * 
     * @return array Month's aggregated stats
     */
    public function getMonthStats() {
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        
        $query = "
            SELECT 
                SUM(meetings_booked) as meetings_booked,
                SUM(pilots_signed) as pilots_signed,
                SUM(installs_completed) as installs_completed,
                SUM(leads_added) as leads_added,
                SUM(emails_sent) as emails_sent,
                SUM(calls_made) as calls_made
            FROM stats
            WHERE stat_date BETWEEN :start AND :end
        ";
        
        return $this->db->selectOne($query, ['start' => $monthStart, 'end' => $monthEnd]);
    }
    
    /**
     * Get conversion funnel stats
     * 
     * @return array Funnel statistics
     */
    public function getConversionFunnel() {
        $query = "
            SELECT 
                COUNT(*) as total_leads,
                SUM(CASE WHEN stage = 'contacted' THEN 1 ELSE 0 END) as contacted,
                SUM(CASE WHEN stage = 'meeting' THEN 1 ELSE 0 END) as meeting,
                SUM(CASE WHEN stage = 'pilot' THEN 1 ELSE 0 END) as pilot,
                SUM(CASE WHEN stage = 'installed' THEN 1 ELSE 0 END) as installed
            FROM leads
            WHERE stage != 'lost'
        ";
        
        $result = $this->db->selectOne($query);
        
        // Calculate conversion rates
        if ($result['total_leads'] > 0) {
            $result['contact_rate'] = round(($result['contacted'] / $result['total_leads']) * 100, 2);
            $result['meeting_rate'] = round(($result['meeting'] / $result['total_leads']) * 100, 2);
            $result['pilot_rate'] = round(($result['pilot'] / $result['total_leads']) * 100, 2);
            $result['install_rate'] = round(($result['installed'] / $result['total_leads']) * 100, 2);
        }
        
        return $result;
    }
    
    /**
     * Get venue type performance
     * 
     * @return array Performance by venue type
     */
    public function getVenueTypePerformance() {
        $query = "
            SELECT 
                venue_type,
                COUNT(*) as total,
                SUM(CASE WHEN stage = 'installed' THEN 1 ELSE 0 END) as installed,
                SUM(CASE WHEN stage = 'pilot' THEN 1 ELSE 0 END) as pilot,
                AVG(score) as avg_score,
                ROUND((SUM(CASE WHEN stage = 'installed' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as conversion_rate
            FROM leads
            GROUP BY venue_type
            ORDER BY conversion_rate DESC
        ";
        
        return $this->db->select($query);
    }
    
    /**
     * Get activity summary for date range
     * 
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return array Activity summary
     */
    public function getActivitySummary($startDate, $endDate) {
        $query = "
            SELECT 
                activity_type,
                COUNT(*) as count,
                SUM(CASE WHEN outcome = 'positive' THEN 1 ELSE 0 END) as positive_outcomes
            FROM activities
            WHERE activity_date BETWEEN :start AND :end
            GROUP BY activity_type
        ";
        
        return $this->db->select($query, ['start' => $startDate, 'end' => $endDate]);
    }
    
    /**
     * Get top performing leads by score
     * 
     * @param int $limit Number of leads
     * @return array Top leads
     */
    public function getTopLeads($limit = 10) {
        $query = "
            SELECT l.*, 
                   COUNT(a.id) as activity_count,
                   MAX(a.activity_date) as last_activity
            FROM leads l
            LEFT JOIN activities a ON l.id = a.lead_id
            WHERE l.stage NOT IN ('lost', 'installed')
            GROUP BY l.id
            ORDER BY l.score DESC, activity_count DESC
            LIMIT :limit
        ";
        
        $stmt = $this->db->getConnection()->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get dashboard summary
     * 
     * @return array Complete dashboard data
     */
    public function getDashboardSummary() {
        return [
            'today' => $this->getTodaysStats(),
            'week' => $this->getWeekStats(),
            'month' => $this->getMonthStats(),
            'funnel' => $this->getConversionFunnel(),
            'venue_performance' => $this->getVenueTypePerformance(),
            'top_leads' => $this->getTopLeads(5)
        ];
    }
    
    /**
     * Export stats to CSV
     * 
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return string CSV content
     */
    public function exportToCSV($startDate, $endDate) {
        $stats = $this->getStatsForRange($startDate, $endDate);
        
        $csv = "Date,Meetings Booked,Pilots Signed,Installs Completed,Leads Added,Emails Sent,Calls Made\n";
        
        foreach ($stats as $row) {
            $csv .= "{$row['stat_date']},{$row['meetings_booked']},{$row['pilots_signed']},";
            $csv .= "{$row['installs_completed']},{$row['leads_added']},{$row['emails_sent']},{$row['calls_made']}\n";
        }
        
        return $csv;
    }
}
