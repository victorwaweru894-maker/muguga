<?php
/**
 * Enhanced Security Handler
 * Complete security implementation for the application
 */

class SecurityHandler {
    private $db;
    private $maxLoginAttempts = 5;
    private $lockoutDuration = 900; // 15 minutes
    private $sessionTimeout = 3600; // 1 hour

    public function __construct() {
        $this->maxLoginAttempts = defined('MAX_LOGIN_ATTEMPTS') ? MAX_LOGIN_ATTEMPTS : 5;
        $this->lockoutDuration = defined('LOGIN_ATTEMPT_LOCKOUT') ? LOGIN_ATTEMPT_LOCKOUT : 900;
        $this->sessionTimeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 3600;
        $this->db = new Database();
    }

    /**
     * Initialize security headers
     */
    public static function initSecurityHeaders() {
        // Prevent clickjacking
        header('X-Frame-Options: DENY');
        
        // Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // Enable XSS protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: https:;");
        
        // HSTS (only in production)
        if (!defined('DEBUG_MODE') || !DEBUG_MODE) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Disable browser caching for sensitive pages
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    /**
     * Verify CSRF token
     */
    public function verifyCsrfToken($token) {
        if (!isset($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }

        // Check token expiry
        if (isset($_SESSION['csrf_token_time'])) {
            $tokenAge = time() - $_SESSION['csrf_token_time'];
            if ($tokenAge > CSRF_TOKEN_EXPIRY) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Check admin authentication
     */
    public function isAdminAuthenticated() {
        if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_token'])) {
            return false;
        }

        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            $inactiveTime = time() - $_SESSION['last_activity'];
            if ($inactiveTime > $this->sessionTimeout) {
                session_destroy();
                return false;
            }
        }

        $_SESSION['last_activity'] = time();

        // Verify token
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                SELECT id FROM session_tokens 
                WHERE admin_id = :admin_id AND token_hash = :token_hash AND expires_at > NOW()
                LIMIT 1
            ");

            $tokenHash = hash('sha256', $_SESSION['admin_token']);
            $stmt->execute([
                ':admin_id' => $_SESSION['admin_id'],
                ':token_hash' => $tokenHash
            ]);

            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log('Session Verification Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate login attempt
     */
    public function validateLoginAttempt($username) {
        try {
            $pdo = $this->db->getConnection();
            
            // Check if account is locked
            $stmt = $pdo->prepare("
                SELECT id FROM users 
                WHERE username = :username AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([':username' => $username]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'error' => 'Invalid username or password'];
            }

            // Check login attempts
            $cacheKey = 'login_attempts_' . md5($username);
            $attempts = apcu_fetch($cacheKey);

            if ($attempts && $attempts['count'] >= $this->maxLoginAttempts) {
                $lockoutTime = $attempts['time'] + $this->lockoutDuration;
                if (time() < $lockoutTime) {
                    $remainingTime = $lockoutTime - time();
                    return [
                        'success' => false,
                        'error' => "Account locked. Try again in {$remainingTime} seconds"
                    ];
                } else {
                    apcu_delete($cacheKey);
                }
            }

            return ['success' => true];

        } catch (Exception $e) {
            error_log('Login Validation Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Record login attempt
     */
    public function recordLoginAttempt($username, $success) {
        $cacheKey = 'login_attempts_' . md5($username);
        $attempts = apcu_fetch($cacheKey);

        if (!$attempts) {
            $attempts = ['count' => 0, 'time' => time()];
        }

        if ($success) {
            apcu_delete($cacheKey);
        } else {
            $attempts['count']++;
            apcu_store($cacheKey, $attempts, $this->lockoutDuration);
        }
    }

    /**
     * Hash password
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Generate secure token
     */
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Sanitize input
     */
    public static function sanitizeInput($input) {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate phone number (Kenya format)
     */
    public static function validatePhoneNumber($phone) {
        $phone = preg_replace('/[^0-9\+]/', '', $phone);
        return preg_match('/^(\+?254|0)?\d{9}$/', $phone) === 1;
    }

    /**
     * Rate limiting check
     */
    public function checkRateLimit($identifier, $limit = 100, $window = 3600) {
        if (!RATE_LIMIT_ENABLED) {
            return true;
        }

        $key = 'rate_limit_' . md5($identifier);
        $requests = apcu_fetch($key);

        if (!$requests) {
            $requests = [];
        }

        $now = time();
        $requests = array_filter($requests, function($timestamp) use ($now, $window) {
            return $timestamp > ($now - $window);
        });

        if (count($requests) >= $limit) {
            return false;
        }

        $requests[] = $now;
        apcu_store($key, $requests, $window);

        return true;
    }

    /**
     * Log security event
     */
    public function logSecurityEvent($eventType, $details) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event_type' => $eventType,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'details' => $details
        ];

        $logPath = defined('LOG_PATH') ? LOG_PATH : __DIR__ . '/../logs/';
        if (!is_dir($logPath)) {
            mkdir($logPath, 0755, true);
        }

        file_put_contents(
            $logPath . 'security_' . date('Y-m-d') . '.log',
            json_encode($logEntry) . PHP_EOL,
            FILE_APPEND
        );
    }
}
?>
