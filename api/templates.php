<?php
/**
 * Templates API Endpoint
 * 
 * Handles email, call script, and DM templates
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Template.php';
require_once __DIR__ . '/../includes/Lead.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$template = new Template();
$lead = new Lead();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single template
                $result = $template->getById($_GET['id']);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Template not found', 404);
                }
            } elseif (isset($_GET['type'])) {
                // Get templates by type
                $result = $template->getByType($_GET['type']);
                successResponse($result);
            } elseif (isset($_GET['render'])) {
                // Render template with lead data
                if (empty($_GET['template_id']) || empty($_GET['lead_id'])) {
                    errorResponse('template_id and lead_id are required');
                }
                
                $leadData = $lead->getById($_GET['lead_id']);
                if (!$leadData) {
                    errorResponse('Lead not found', 404);
                }
                
                $result = $template->render($_GET['template_id'], $leadData);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Template not found', 404);
                }
            } elseif (isset($_GET['stats'])) {
                // Get usage statistics
                $result = $template->getUsageStats();
                successResponse($result);
            } else {
                // Get all templates
                $result = $template->getAll();
                successResponse($result);
            }
            break;
            
        case 'POST':
            // Create new template
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['template_type']) || empty($data['template_name']) || empty($data['content'])) {
                errorResponse('Missing required fields: template_type, template_name, content');
            }
            
            $templateId = $template->create($data);
            
            if ($templateId) {
                successResponse(['id' => $templateId], 'Template created successfully');
            } else {
                errorResponse('Failed to create template', 500);
            }
            break;
            
        case 'PUT':
            // Update template
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Template ID is required');
            }
            
            $templateId = $data['id'];
            unset($data['id']);
            
            if ($template->update($templateId, $data)) {
                successResponse(null, 'Template updated successfully');
            } else {
                errorResponse('Failed to update template', 500);
            }
            break;
            
        case 'DELETE':
            // Delete template (soft delete)
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Template ID is required');
            }
            
            if ($template->delete($data['id'])) {
                successResponse(null, 'Template deleted successfully');
            } else {
                errorResponse('Failed to delete template', 500);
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
