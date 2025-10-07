<?php
/**
 * Leads API Endpoint
 * 
 * Handles CRUD operations for leads
 * 
 * Methods:
 * - GET: Fetch leads (all or by ID)
 * - POST: Create new lead
 * - PUT: Update lead
 * - DELETE: Delete lead
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/Analytics.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$lead = new Lead();
$analytics = new Analytics();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single lead
                $result = $lead->getById($_GET['id']);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Lead not found', 404);
                }
            } elseif (isset($_GET['stage'])) {
                // Get leads by stage
                $result = $lead->getByStage($_GET['stage']);
                successResponse($result);
            } elseif (isset($_GET['search'])) {
                // Search leads
                $result = $lead->search($_GET['search']);
                successResponse($result);
            } elseif (isset($_GET['todays_outreach'])) {
                // Get today's outreach leads
                $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 25;
                $result = $lead->getTodaysOutreach($limit);
                successResponse($result);
            } elseif (isset($_GET['stats'])) {
                // Get stage statistics
                $result = $lead->getStageStats();
                successResponse($result);
            } elseif (isset($_GET['conversion'])) {
                // Get conversion by venue type
                $result = $lead->getConversionByVenueType();
                successResponse($result);
            } else {
                // Get all leads with filters
                $filters = [];
                if (isset($_GET['venue_type'])) $filters['venue_type'] = $_GET['venue_type'];
                if (isset($_GET['score_min'])) $filters['score_min'] = $_GET['score_min'];
                
                $orderBy = $_GET['order_by'] ?? 'created_at';
                $order = $_GET['order'] ?? 'DESC';
                
                $result = $lead->getAll($filters, $orderBy, $order);
                successResponse($result);
            }
            break;
            
        case 'POST':
            // Create new lead
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['venue_name']) || empty($data['venue_type']) || empty($data['city'])) {
                errorResponse('Missing required fields: venue_name, venue_type, city');
            }
            
            $leadId = $lead->create($data);
            
            if ($leadId) {
                $analytics->updateDailyStat('leads_added');
                successResponse(['id' => $leadId], 'Lead created successfully');
            } else {
                errorResponse('Failed to create lead', 500);
            }
            break;
            
        case 'PUT':
            // Update lead
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Lead ID is required');
            }
            
            $leadId = $data['id'];
            unset($data['id']);
            
            if ($lead->update($leadId, $data)) {
                successResponse(null, 'Lead updated successfully');
            } else {
                errorResponse('Failed to update lead', 500);
            }
            break;
            
        case 'PATCH':
            // Update lead stage
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id']) || empty($data['stage'])) {
                errorResponse('Lead ID and stage are required');
            }
            
            if ($lead->updateStage($data['id'], $data['stage'])) {
                // Update stats based on stage
                if ($data['stage'] === 'pilot') {
                    $analytics->updateDailyStat('pilots_signed');
                } elseif ($data['stage'] === 'installed') {
                    $analytics->updateDailyStat('installs_completed');
                }
                
                successResponse(null, 'Lead stage updated successfully');
            } else {
                errorResponse('Failed to update lead stage', 500);
            }
            break;
            
        case 'DELETE':
            // Delete lead
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Lead ID is required');
            }
            
            if ($lead->delete($data['id'])) {
                successResponse(null, 'Lead deleted successfully');
            } else {
                errorResponse('Failed to delete lead', 500);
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
