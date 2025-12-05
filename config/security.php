<?php
/**
 * Security Configuration and Functions
 * CSRF tokens, rate limiting, input validation
 */

// Start secure session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    // Security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token for forms
 */
function getCSRFTokenInput() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Rate limiting function (prevent brute force/spam)
 * Returns true if request is allowed, false if rate limit exceeded
 */
function checkRateLimit($identifier, $maxRequests = 10, $timeWindow = 60) {
    $key = 'rate_limit_' . md5($identifier);
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [];
    }
    
    $now = time();
    // Remove old requests outside time window
    $_SESSION[$key] = array_filter($_SESSION[$key], function($time) use ($now, $timeWindow) {
        return ($now - $time) < $timeWindow;
    });
    
    // Check if limit exceeded
    if (count($_SESSION[$key]) >= $maxRequests) {
        return false;
    }
    
    // Log this request
    $_SESSION[$key][] = $now;
    return true;
}

/**
 * Sanitize URL for redirects
 */
function sanitizeRedirect($url, $default = '/index.php') {
    // Check if URL is internal (starts with / or is relative)
    if (strpos($url, 'http') === 0) {
        // Check if domain matches
        $parsed = parse_url($url);
        if ($parsed['host'] !== $_SERVER['HTTP_HOST']) {
            return $default;
        }
    }
    return $url;
}

/**
 * Hash password using bcrypt
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password against hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Log security events
 */
function logSecurityEvent($event, $details = []) {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];
    
    // Log to file
    error_log(json_encode($logEntry));
}
?>
