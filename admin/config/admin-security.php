<?php
/**
 * Admin Security Functions
 * Advanced security measures for admin operations
 */

session_start();

class AdminSecurity {
    
    /**
     * Verify admin session
     */
    public static function verifySession() {
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_email'])) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                session_destroy();
                return false;
            }
        }
        
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    /**
     * Redirect to login if not authenticated
     */
    public static function requireLogin() {
        if (!self::verifySession()) {
            header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            return false;
        }
        return true;
    }
    
    /**
     * Sanitize input for database
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate email
     */
    public static function validateEmail($email) {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return $email;
    }
    
    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Log admin action
     */
    public static function logAction($action, $details = '') {
        $log_file = __DIR__ . '/../logs/admin-actions.log';
        if (!is_dir(dirname($log_file))) {
            mkdir(dirname($log_file), 0755, true);
        }
        
        $log_entry = date('Y-m-d H:i:s') . ' | Admin ID: ' . $_SESSION['admin_id'] . 
                     ' | Action: ' . $action . ' | Details: ' . $details . PHP_EOL;
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Rate limiting for login attempts
     */
    public static function checkRateLimit($email) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $lock_file = __DIR__ . '/../logs/locks/' . md5($email . $ip) . '.lock';
        
        if (!is_dir(dirname($lock_file))) {
            mkdir(dirname($lock_file), 0755, true);
        }
        
        if (file_exists($lock_file)) {
            $lock_time = file_get_contents($lock_file);
            if (time() - $lock_time < LOCKOUT_TIME) {
                return false;
            }
            unlink($lock_file);
        }
        
        return true;
    }
    
    /**
     * Increment failed login attempts
     */
    public static function recordFailedLogin($email) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $lock_file = __DIR__ . '/../logs/locks/' . md5($email . $ip) . '.lock';
        
        if (!is_dir(dirname($lock_file))) {
            mkdir(dirname($lock_file), 0755, true);
        }
        
        if (!file_exists($lock_file)) {
            file_put_contents($lock_file, time());
        }
    }
}
?>
