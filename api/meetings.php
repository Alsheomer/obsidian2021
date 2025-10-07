<?php
/**
 * Meetings API Endpoint
 * 
 * Handles meeting details, ROI calculations, and pilot agreements
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/MeetingDetail.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$meeting = new MeetingDetail();
$lead = new Lead();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single meeting detail
                $result = $meeting->getById($_GET['id']);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Meeting detail not found', 404);
                }
            } elseif (isset($_GET['lead_id'])) {
                // Get meetings for a lead
                $result = $meeting->getByLead($_GET['lead_id']);
                successResponse($result);
            } elseif (isset($_GET['latest']) && isset($_GET['lead_id'])) {
                // Get latest meeting for a lead
                $result = $meeting->getLatestByLead($_GET['lead_id']);
                successResponse($result);
            } elseif (isset($_GET['pending_pilots'])) {
                // Get meetings pending pilot send
                $result = $meeting->getPendingPilots();
                successResponse($result);
            } elseif (isset($_GET['discovery']) && isset($_GET['id'])) {
                // Get discovery answers
                $result = $meeting->getDiscoveryAnswers($_GET['id']);
                successResponse($result);
            } elseif (isset($_GET['roi']) && isset($_GET['id'])) {
                // Get ROI calculation
                $result = $meeting->getROICalculation($_GET['id']);
                successResponse($result);
            } elseif (isset($_GET['calculate_roi']) && isset($_GET['lead_id'])) {
                // Calculate ROI for a lead
                $conversionRate = isset($_GET['conversion_rate']) ? (float)$_GET['conversion_rate'] : null;
                $avgSale = isset($_GET['avg_sale']) ? (float)$_GET['avg_sale'] : null;
                
                $result = $lead->calculateROI($_GET['lead_id'], $conversionRate, $avgSale);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Unable to calculate ROI - missing foot traffic data', 400);
                }
            } else {
                errorResponse('Invalid request parameters');
            }
            break;
            
        case 'POST':
            // Create new meeting detail
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['lead_id'])) {
                errorResponse('lead_id is required');
            }
            
            // Handle photo upload separately if needed
            if (isset($_FILES['spot_photo'])) {
                $meetingId = $meeting->create(['lead_id' => $data['lead_id']]);
                if ($meetingId) {
                    $meeting->uploadSpotPhoto($meetingId, $_FILES['spot_photo']);
                }
            } else {
                $meetingId = $meeting->create($data);
            }
            
            if ($meetingId) {
                successResponse(['id' => $meetingId], 'Meeting detail created successfully');
            } else {
                errorResponse('Failed to create meeting detail', 500);
            }
            break;
            
        case 'PUT':
            // Update meeting detail
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Meeting detail ID is required');
            }
            
            $meetingId = $data['id'];
            unset($data['id']);
            
            if ($meeting->update($meetingId, $data)) {
                successResponse(null, 'Meeting detail updated successfully');
            } else {
                errorResponse('Failed to update meeting detail', 500);
            }
            break;
            
        case 'PATCH':
            // Quick actions
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id']) || empty($data['action'])) {
                errorResponse('Meeting detail ID and action are required');
            }
            
            $success = false;
            
            if ($data['action'] === 'mark_pilot_sent') {
                $success = $meeting->markPilotSent($data['id']);
                $message = 'Pilot marked as sent';
            } elseif ($data['action'] === 'save_discovery' && !empty($data['answers'])) {
                $success = $meeting->saveDiscoveryAnswers($data['id'], $data['answers']);
                $message = 'Discovery answers saved';
            } elseif ($data['action'] === 'save_roi' && !empty($data['roi_data'])) {
                $success = $meeting->saveROICalculation($data['id'], $data['roi_data']);
                $message = 'ROI calculation saved';
            } else {
                errorResponse('Invalid action or missing parameters');
            }
            
            if ($success) {
                successResponse(null, $message);
            } else {
                errorResponse('Failed to perform action', 500);
            }
            break;
            
        case 'DELETE':
            // Delete meeting detail
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Meeting detail ID is required');
            }
            
            if ($meeting->delete($data['id'])) {
                successResponse(null, 'Meeting detail deleted successfully');
            } else {
                errorResponse('Failed to delete meeting detail', 500);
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
