<?php
/**
 * Helper Functions
 * 
 * Utility functions used throughout the application
 */

/**
 * Sanitize input data
 * 
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * 
 * @param string $email Email address
 * @return bool Valid email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Format phone number
 * 
 * @param string $phone Phone number
 * @return string Formatted phone
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 10) {
        return sprintf("(%s) %s-%s", 
            substr($phone, 0, 3),
            substr($phone, 3, 3),
            substr($phone, 6)
        );
    }
    return $phone;
}

/**
 * Format currency
 * 
 * @param float $amount Amount
 * @return string Formatted currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Format date for display
 * 
 * @param string $date Date string
 * @param string $format Format
 * @return string Formatted date
 */
function formatDate($date, $format = 'M j, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Get relative time (e.g., "2 days ago")
 * 
 * @param string $date Date string
 * @return string Relative time
 */
function getRelativeTime($date) {
    if (empty($date)) return '';
    
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    
    return formatDate($date);
}

/**
 * Get stage badge color
 * 
 * @param string $stage Lead stage
 * @return string CSS class
 */
function getStageBadgeClass($stage) {
    $classes = [
        'new' => 'badge-primary',
        'contacted' => 'badge-info',
        'meeting' => 'badge-warning',
        'pilot' => 'badge-success',
        'installed' => 'badge-dark',
        'lost' => 'badge-secondary'
    ];
    
    return $classes[$stage] ?? 'badge-secondary';
}

/**
 * Get stage display name
 * 
 * @param string $stage Stage code
 * @return string Display name
 */
function getStageDisplayName($stage) {
    $names = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'meeting' => 'Meeting',
        'pilot' => 'Pilot',
        'installed' => 'Installed',
        'lost' => 'Lost'
    ];
    
    return $names[$stage] ?? ucfirst($stage);
}

/**
 * Get venue type icon
 * 
 * @param string $type Venue type
 * @return string Icon class
 */
function getVenueTypeIcon($type) {
    $icons = [
        'mall' => 'fa-shopping-bag',
        'gym' => 'fa-dumbbell',
        'hotel' => 'fa-hotel',
        'restaurant' => 'fa-utensils',
        'airport' => 'fa-plane',
        'casino' => 'fa-dice',
        'spa' => 'fa-spa',
        'office' => 'fa-building',
        'other' => 'fa-store'
    ];
    
    return $icons[$type] ?? 'fa-store';
}

/**
 * Get priority badge class
 * 
 * @param string $priority Priority level
 * @return string CSS class
 */
function getPriorityBadgeClass($priority) {
    $classes = [
        'low' => 'badge-secondary',
        'medium' => 'badge-warning',
        'high' => 'badge-danger'
    ];
    
    return $classes[$priority] ?? 'badge-secondary';
}

/**
 * Send JSON response
 * 
 * @param array $data Response data
 * @param int $statusCode HTTP status code
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Send error response
 * 
 * @param string $message Error message
 * @param int $statusCode HTTP status code
 */
function errorResponse($message, $statusCode = 400) {
    jsonResponse(['error' => $message], $statusCode);
}

/**
 * Send success response
 * 
 * @param mixed $data Response data
 * @param string $message Success message
 */
function successResponse($data = null, $message = 'Success') {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Log activity and update stats
 * 
 * @param string $activityType Activity type
 * @param int $leadId Lead ID
 * @param string $content Activity content
 * @param string $outcome Activity outcome
 */
function logActivityAndStats($activityType, $leadId, $content, $outcome = 'neutral') {
    $activity = new Activity();
    $analytics = new Analytics();
    
    $activity->log([
        'lead_id' => $leadId,
        'activity_type' => $activityType,
        'content' => $content,
        'outcome' => $outcome
    ]);
    
    // Update daily stats
    $statMap = [
        'email' => 'emails_sent',
        'call' => 'calls_made',
        'meeting' => 'meetings_booked'
    ];
    
    if (isset($statMap[$activityType])) {
        $analytics->updateDailyStat($statMap[$activityType]);
    }
}

/**
 * Generate ROI display
 * 
 * @param array $roiData ROI calculation data
 * @return string HTML
 */
function displayROI($roiData) {
    if (!$roiData) return 'N/A';
    
    return sprintf(
        '<strong>%s</strong>/month to venue<br><small>Based on %s foot traffic @ %s conversion</small>',
        formatCurrency($roiData['venue_monthly_share']),
        number_format($roiData['foot_traffic']),
        $roiData['conversion_rate']
    );
}

/**
 * Create breadcrumb navigation
 * 
 * @param array $items Breadcrumb items [['text' => 'Home', 'url' => '/'], ...]
 * @return string HTML
 */
function breadcrumb($items) {
    $html = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
    
    $count = count($items);
    foreach ($items as $index => $item) {
        $isLast = ($index === $count - 1);
        $active = $isLast ? ' class="active" aria-current="page"' : '';
        
        $html .= '<li class="breadcrumb-item"' . $active . '>';
        
        if (!$isLast && isset($item['url'])) {
            $html .= '<a href="' . $item['url'] . '">' . $item['text'] . '</a>';
        } else {
            $html .= $item['text'];
        }
        
        $html .= '</li>';
    }
    
    $html .= '</ol></nav>';
    return $html;
}

/**
 * Paginate array
 * 
 * @param array $items Items to paginate
 * @param int $page Current page
 * @param int $perPage Items per page
 * @return array Paginated data
 */
function paginate($items, $page = 1, $perPage = 20) {
    $total = count($items);
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'items' => array_slice($items, $offset, $perPage),
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages
    ];
}

/**
 * Generate random string
 * 
 * @param int $length String length
 * @return string Random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Redirect to URL
 * 
 * @param string $url URL to redirect to
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}
