<?php
/**
 * Tasks API Endpoint
 * 
 * Handles task management and follow-ups
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Task.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json');

$task = new Task();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Get single task
                $result = $task->getById($_GET['id']);
                if ($result) {
                    successResponse($result);
                } else {
                    errorResponse('Task not found', 404);
                }
            } elseif (isset($_GET['lead_id'])) {
                // Get tasks for a lead
                $status = $_GET['status'] ?? null;
                $result = $task->getByLead($_GET['lead_id'], $status);
                successResponse($result);
            } elseif (isset($_GET['today'])) {
                // Get today's tasks (Do List)
                $result = $task->getTodaysTasks();
                successResponse($result);
            } elseif (isset($_GET['overdue'])) {
                // Get overdue tasks
                $result = $task->getOverdue();
                successResponse($result);
            } elseif (isset($_GET['upcoming'])) {
                // Get upcoming tasks
                $days = isset($_GET['days']) ? (int)$_GET['days'] : 7;
                $result = $task->getUpcoming($days);
                successResponse($result);
            } elseif (isset($_GET['stats'])) {
                // Get task statistics
                $result = $task->getStats();
                successResponse($result);
            } else {
                errorResponse('Invalid request parameters');
            }
            break;
            
        case 'POST':
            // Create new task
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['lead_id']) || empty($data['task_type']) || 
                empty($data['title']) || empty($data['due_date'])) {
                errorResponse('Missing required fields: lead_id, task_type, title, due_date');
            }
            
            $taskId = $task->create($data);
            
            if ($taskId) {
                successResponse(['id' => $taskId], 'Task created successfully');
            } else {
                errorResponse('Failed to create task', 500);
            }
            break;
            
        case 'PUT':
            // Update task
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Task ID is required');
            }
            
            $taskId = $data['id'];
            unset($data['id']);
            
            if ($task->update($taskId, $data)) {
                successResponse(null, 'Task updated successfully');
            } else {
                errorResponse('Failed to update task', 500);
            }
            break;
            
        case 'PATCH':
            // Quick actions (complete, snooze)
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id']) || empty($data['action'])) {
                errorResponse('Task ID and action are required');
            }
            
            $success = false;
            
            if ($data['action'] === 'complete') {
                $success = $task->markCompleted($data['id']);
                $message = 'Task marked as completed';
            } elseif ($data['action'] === 'snooze' && !empty($data['new_date'])) {
                $success = $task->snooze($data['id'], $data['new_date']);
                $message = 'Task snoozed successfully';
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
            // Delete task
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (empty($data['id'])) {
                errorResponse('Task ID is required');
            }
            
            if ($task->delete($data['id'])) {
                successResponse(null, 'Task deleted successfully');
            } else {
                errorResponse('Failed to delete task', 500);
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
