<?php
/**
 * Documents API Endpoint
 * 
 * Handles document upload, storage, and retrieval
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Document.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$document = new Document();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single document
                $result = $document->getById($_GET['id']);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Document not found', 404);
                }
            } elseif (isset($_GET['lead_id'])) {
                // Get documents for a lead
                $type = $_GET['type'] ?? null;
                $result = $document->getByLead($_GET['lead_id'], $type);
                successResponse($result);
            } elseif (isset($_GET['templates'])) {
                // Get template documents
                $type = $_GET['type'] ?? null;
                $result = $document->getTemplates($type);
                successResponse($result);
            } elseif (isset($_GET['pilot_pack'])) {
                // Get pilot pack documents
                $leadId = $_GET['lead_id'] ?? null;
                $result = $document->getPilotPack($leadId);
                successResponse($result);
            } elseif (isset($_GET['download'])) {
                // Download document
                $document->download($_GET['download']);
                // download() exits, so this won't be reached
            } else {
                errorResponse('Invalid request parameters');
            }
            break;
            
        case 'POST':
            // Upload document
            if (isset($_POST['copy_template'])) {
                // Copy template for a lead
                if (empty($_POST['template_id']) || empty($_POST['lead_id'])) {
                    errorResponse('template_id and lead_id are required');
                }
                
                $docId = $document->copyTemplate($_POST['template_id'], $_POST['lead_id']);
                
                if ($docId) {
                    successResponse(['id' => $docId], 'Template copied successfully');
                } else {
                    errorResponse('Failed to copy template', 500);
                }
            } elseif (isset($_FILES['file'])) {
                // Upload new document
                if (empty($_POST['document_type'])) {
                    errorResponse('document_type is required');
                }
                
                $leadId = $_POST['lead_id'] ?? null;
                $documentName = $_POST['document_name'] ?? null;
                
                $docId = $document->upload(
                    $_FILES['file'],
                    $_POST['document_type'],
                    $leadId,
                    $documentName
                );
                
                if ($docId) {
                    successResponse(['id' => $docId], 'Document uploaded successfully');
                } else {
                    errorResponse('Failed to upload document', 500);
                }
            } else {
                errorResponse('No file provided');
            }
            break;
            
        case 'PUT':
            // Update document metadata
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Document ID is required');
            }
            
            $docId = $data['id'];
            unset($data['id']);
            
            if ($document->update($docId, $data)) {
                successResponse(null, 'Document updated successfully');
            } else {
                errorResponse('Failed to update document', 500);
            }
            break;
            
        case 'DELETE':
            // Delete document
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Document ID is required');
            }
            
            if ($document->delete($data['id'])) {
                successResponse(null, 'Document deleted successfully');
            } else {
                errorResponse('Failed to delete document', 500);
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
