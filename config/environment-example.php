<?php
/**
 * Environment Configuration Template
 * Copy this file to .env and fill in your actual values
 * NEVER commit the real .env file to version control
 */

// ==================== DATABASE CONFIGURATION ====================
define('DB_HOST', 'localhost');
define('DB_USER', 'muguga_user');
define('DB_PASSWORD', 'your_secure_password_here');
define('DB_NAME', 'muguga_impact_db');
define('DB_PORT', 3306);

// ==================== SECURITY ====================
define('ENCRYPTION_KEY', 'your_32_character_encryption_key_here'); // Must be exactly 32 chars
define('CSRF_TOKEN_EXPIRY', 3600); // 1 hour
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_LOCKOUT', 900); // 15 minutes in seconds

// ==================== M-PESA CONFIGURATION ====================
define('MPESA_ENVIRONMENT', 'sandbox'); // 'sandbox' or 'production'
define('MPESA_CONSUMER_KEY', 'your_consumer_key_here');
define('MPESA_CONSUMER_SECRET', 'your_consumer_secret_here');
define('MPESA_BUSINESS_SHORT_CODE', 'your_business_short_code');
define('MPESA_PASSKEY', 'your_lipa_na_mpesa_passkey');
define('MPESA_CALLBACK_URL', 'https://yourdomain.com/api/mpesa/mpesa-callback.php');

// ==================== SMS CONFIGURATION ====================
define('SMS_PROVIDER', 'africas_talking'); // 'africas_talking' or 'twilio'
define('SMS_API_KEY', 'your_sms_api_key_here');
define('SMS_API_USER', 'your_sms_api_user_here');
define('SMS_SENDER_ID', 'MUGUGA');

// Twilio specific (if using Twilio)
define('TWILIO_PHONE_NUMBER', '+1234567890');

// ==================== EMAIL CONFIGURATION ====================
define('MAIL_HOST', 'smtp.mailtrap.io');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your_email_username');
define('MAIL_PASSWORD', 'your_email_password');
define('MAIL_FROM_EMAIL', 'noreply@mugugatimpact.org');
define('MAIL_FROM_NAME', 'Muguga Impact');

// ==================== APPLICATION SETTINGS ====================
define('APP_NAME', 'Muguga Impact');
define('APP_URL', 'https://yourdomain.com');
define('APP_TIMEZONE', 'Africa/Nairobi');
define('DEBUG_MODE', false); // Set to false in production

// ==================== LOGGING ====================
define('LOG_PATH', __DIR__ . '/../logs/');
define('LOG_LEVEL', 'info'); // 'debug', 'info', 'warning', 'error'

// ==================== PAYMENT ====================
define('CURRENCY', 'KES');
define('MINIMUM_DONATION', 1);
define('MAXIMUM_DONATION', 999999);

// ==================== API RATE LIMITING ====================
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 3600); // 1 hour in seconds
?>
