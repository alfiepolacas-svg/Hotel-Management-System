<?php
/**
 * Common Functions
 * 
 * Utility functions used throughout the application
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

/**
 * Sanitize input data
 * 
 * @param string $data The input data to sanitize
 * @return string Sanitized data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 * 
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate CSRF token
 * 
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * 
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set flash message
 * 
 * @param string $message
 * @param string $type 'success' or 'error'
 */
function setFlashMessage($message, $type = 'success') {
    $_SESSION[$type . '_message'] = $message;
}

/**
 * Format date for display
 * 
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = DATE_FORMAT) {
    return date($format, strtotime($date));
}

/**
 * Format currency
 * 
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

/**
 * Get room status badge class
 * 
 * @param string $status
 * @return string
 */
function getRoomStatusClass($status) {
    switch ($status) {
        case ROOM_AVAILABLE:
            return 'available';
        case ROOM_OCCUPIED:
            return 'occupied';
        case ROOM_RESERVED:
            return 'reserved';
        case ROOM_MAINTENANCE:
            return 'maintenance';
        default:
            return '';
    }
}

/**
 * Get reservation status badge class
 * 
 * @param string $status
 * @return string
 */
function getReservationStatusClass($status) {
    $status = str_replace('-', '', strtolower($status));
    return 'status-' . $status;
}

/**
 * Calculate number of nights between dates
 * 
 * @param string $checkIn
 * @param string $checkOut
 * @return int
 */
function calculateNights($checkIn, $checkOut) {
    $start = new DateTime($checkIn);
    $end = new DateTime($checkOut);
    $interval = $start->diff($end);
    return $interval->days;
}

/**
 * Generate unique filename for uploads
 * 
 * @param string $originalName
 * @param string $prefix
 * @return string
 */
function generateUniqueFilename($originalName, $prefix = '') {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    return $prefix . uniqid() . '_' . time() . '.' . $extension;
}

/**
 * Redirect with message
 * 
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirectWithMessage($url, $message, $type = 'success') {
    setFlashMessage($message, $type);
    header("Location: $url");
    exit();
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Send JSON response
 * 
 * @param array $data
 * @param int $statusCode
 */
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Log error to file
 * 
 * @param string $error
 * @param string $file
 */
function logError($error, $file = 'error.log') {
    $logPath = ROOT_PATH . 'logs/';
    if (!file_exists($logPath)) {
        mkdir($logPath, 0777, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $error" . PHP_EOL;
    
    error_log($logEntry, 3, $logPath . $file);
}

/**
 * Get pagination limit and offset
 * 
 * @param int $page
 * @param int $perPage
 * @return array
 */
function getPaginationParams($page = 1, $perPage = RECORDS_PER_PAGE) {
    $page = max(1, intval($page));
    $offset = ($page - 1) * $perPage;
    
    return [
        'limit' => $perPage,
        'offset' => $offset,
        'page' => $page
    ];
}

/**
 * Generate pagination HTML
 * 
 * @param int $totalRecords
 * @param int $currentPage
 * @param int $perPage
 * @param string $baseUrl
 * @return string
 */
function generatePagination($totalRecords, $currentPage, $perPage, $baseUrl) {
    $totalPages = ceil($totalRecords / $perPage);
    
    if ($totalPages <= 1) {
        return '';
    }
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage - 1) . '" class="page-link">Previous</a>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $totalPages; $i++) {
        $activeClass = ($i == $currentPage) ? 'active' : '';
        $html .= '<a href="' . $baseUrl . '?page=' . $i . '" class="page-link ' . $activeClass . '">' . $i . '</a>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage + 1) . '" class="page-link">Next</a>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?>