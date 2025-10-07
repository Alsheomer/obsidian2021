<?php
/**
 * Activities API Endpoint
 * 
 * Handles activity logging (emails, calls, meetings, DMs)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Activity.php';
require_once __DIR__ . '/../includes/Task.php';
require_once __DIR__ . '/../includes/Analytics.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$activity = new Activity();
$task = new Task();
$analytics = new Analytics();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['lead_id'])) {
                // Get activities for a lead
                $type = $_GET['type'] ?? null;
                $result = $activity->getByLead($_GET['lead_id'], $type);
                successResponse($result);
            } elseif (isset($_GET['timeline'])) {
                // Get timeline for a lead
                $result = $activity->getTimeline($_GET['timeline']);
                successResponse($result);
            } elseif (isset($_GET['recent'])) {
                // Get recent activities
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
                $result = $activity->getRecent($limit);
                successResponse($result);
            } elseif (isset($_GET['stats'])) {
                // Get activity statistics
                $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                $endDate = $_GET['end_date'] ?? date('Y-m-d');
                $result = $activity->getActivityStats($startDate, $endDate);
                successResponse($result);
            } else {
                errorResponse('Invalid request parameters');
            }
            break;
            
        case 'POST':
            // Log new activity
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['lead_id']) || empty($data['activity_type'])) {
                errorResponse('Missing required fields: lead_id, activity_type');
            }
            
            $activityId = $activity->log($data);
            
            if ($activityId) {
                // Update daily stats
                $statMap = [
                    'email' => 'emails_sent',
                    'call' => 'calls_made',
                    'meeting' => 'meetings_booked'
                ];
                
                if (isset($statMap[$data['activity_type']])) {
                    $analytics->updateDailyStat($statMap[$data['activity_type']]);
                }
                
                // Create auto follow-up task if enabled
                if (isset($data['create_followup']) && $data['create_followup']) {
                    $daysUntilDue = $data['followup_days'] ?? 2;
                    $task->createAutoFollowUp(
                        $data['lead_id'], 
                        $data['activity_type'], 
                        $daysUntilDue
                    );
                }
                
                successResponse(['id' => $activityId], 'Activity logged successfully');
            } else {
                errorResponse('Failed to log activity', 500);
            }
            break;
            
        case 'PUT':
            // Update activity
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Activity ID is required');
            }
            
            $activityId = $data['id'];
            unset($data['id']);
            
            if ($activity->update($activityId, $data)) {
                successResponse(null, 'Activity updated successfully');
            } else {
                errorResponse('Failed to update activity', 500);
            }
            break;
            
        case 'DELETE':
            // Delete activity
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Activity ID is required');
            }
            
            if ($activity->delete($data['id'])) {
                successResponse(null, 'Activity deleted successfully');
            } else {
                errorResponse('Failed to delete activity', 500);
            }
            break;
            
        default:
            errorResponse('Method not allowed', 405);
    }
    
} catch (Exception $e) {
    if (DEBUG_MODE) {
        errorResponse($e->getMessage(), 500);
    } else {
        errorResponse('Internal server error', 500);
    }
}
