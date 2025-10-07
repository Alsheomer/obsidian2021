<?php
/**
 * Analytics API Endpoint
 * 
 * Handles statistics, reporting, and data export
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Analytics.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$analytics = new Analytics();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        if (isset($_GET['today'])) {
            // Get today's stats
            $result = $analytics->getTodaysStats();
            successResponse($result);
            
        } elseif (isset($_GET['week'])) {
            // Get this week's stats
            $result = $analytics->getWeekStats();
            successResponse($result);
            
        } elseif (isset($_GET['month'])) {
            // Get this month's stats
            $result = $analytics->getMonthStats();
            successResponse($result);
            
        } elseif (isset($_GET['range'])) {
            // Get stats for date range
            if (empty($_GET['start_date']) || empty($_GET['end_date'])) {
                errorResponse('start_date and end_date are required');
            }
            $result = $analytics->getStatsForRange($_GET['start_date'], $_GET['end_date']);
            successResponse($result);
            
        } elseif (isset($_GET['funnel'])) {
            // Get conversion funnel
            $result = $analytics->getConversionFunnel();
            successResponse($result);
            
        } elseif (isset($_GET['venue_performance'])) {
            // Get venue type performance
            $result = $analytics->getVenueTypePerformance();
            successResponse($result);
            
        } elseif (isset($_GET['activity_summary'])) {
            // Get activity summary
            $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $_GET['end_date'] ?? date('Y-m-d');
            $result = $analytics->getActivitySummary($startDate, $endDate);
            successResponse($result);
            
        } elseif (isset($_GET['top_leads'])) {
            // Get top performing leads
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $result = $analytics->getTopLeads($limit);
            successResponse($result);
            
        } elseif (isset($_GET['dashboard'])) {
            // Get complete dashboard summary
            $result = $analytics->getDashboardSummary();
            successResponse($result);
            
        } elseif (isset($_GET['export'])) {
            // Export to CSV
            if (empty($_GET['start_date']) || empty($_GET['end_date'])) {
                errorResponse('start_date and end_date are required');
            }
            
            $csv = $analytics->exportToCSV($_GET['start_date'], $_GET['end_date']);
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="essential-crm-export-' . date('Y-m-d') . '.csv"');
            echo $csv;
            exit;
            
        } else {
            errorResponse('Invalid request parameters');
        }
        
    } elseif ($method === 'POST') {
        // Update daily stat
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['stat_type'])) {
            errorResponse('stat_type is required');
        }
        
        $count = $data['count'] ?? 1;
        
        if ($analytics->updateDailyStat($data['stat_type'], $count)) {
            successResponse(null, 'Stat updated successfully');
        } else {
            errorResponse('Failed to update stat', 500);
        }
        
    } else {
        errorResponse('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    if (DEBUG_MODE) {
        errorResponse($e->getMessage(), 500);
    } else {
        errorResponse('Internal server error', 500);
    }
}
