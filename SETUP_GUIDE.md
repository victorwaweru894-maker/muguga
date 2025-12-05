# Muguga Impact - Complete Setup Guide

## System Requirements

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer (optional)
- OpenSSL enabled
- cURL enabled
- APCu for caching

## Installation Steps

### 1. Database Setup

\`\`\`bash
# Create database and user
mysql -u root -p

# In MySQL CLI:
CREATE DATABASE muguga_impact_db;
CREATE USER 'muguga_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON muguga_impact_db.* TO 'muguga_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
\`\`\`

### 2. Environment Configuration

\`\`\`bash
# Copy environment template
cp config/environment-example.php config/.env.php

# Edit with your actual credentials
nano config/.env.php
\`\`\`

### 3. Database Migration

\`\`\`bash
# Run SQL script to create tables
mysql -u muguga_user -p muguga_impact_db < scripts/01-create-tables.sql
\`\`\`

### 4. Create Admin User

\`\`\`php
<?php
require_once 'config/database.php';
require_once 'config/security-enhanced.php';

$security = new SecurityHandler();
$db = new Database();
$pdo = $db->getConnection();

$password = 'initial_password_123'; // Change this after first login
$hashedPassword = $security->hashPassword($password);

$stmt = $pdo->prepare("
    INSERT INTO users (username, email, password_hash, full_name, role, is_active)
    VALUES (:username, :email, :password, :name, 'super_admin', 1)
");

$stmt->execute([
    ':username' => 'admin',
    ':email' => 'admin@mugugatimpact.org',
    ':password' => $hashedPassword,
    ':name' => 'Admin User'
]);

echo "Admin user created successfully!";
?>
\`\`\`

### 5. Configure M-Pesa Integration

1. Register for Daraja API at https://developer.safaricom.co.ke/
2. Get your credentials (Consumer Key, Consumer Secret)
3. Update `config/.env.php` with M-Pesa credentials

\`\`\`php
define('MPESA_CONSUMER_KEY', 'your_consumer_key');
define('MPESA_CONSUMER_SECRET', 'your_consumer_secret');
define('MPESA_BUSINESS_SHORT_CODE', 'your_business_code');
define('MPESA_PASSKEY', 'your_passkey');
\`\`\`

### 6. Configure SMS Gateway

**Option A: Africa's Talking**
1. Register at https://africastalking.com/
2. Get API key and username
3. Update environment config

\`\`\`php
define('SMS_PROVIDER', 'africas_talking');
define('SMS_API_KEY', 'your_api_key');
define('SMS_API_USER', 'your_username');
\`\`\`

**Option B: Twilio**
1. Register at https://www.twilio.com/
2. Get API credentials
3. Update environment config

\`\`\`php
define('SMS_PROVIDER', 'twilio');
define('SMS_API_KEY', 'your_auth_token');
define('SMS_API_USER', 'your_account_sid');
define('TWILIO_PHONE_NUMBER', 'your_phone_number');
\`\`\`

### 7. File Permissions

\`\`\`bash
# Create necessary directories
mkdir -p logs
mkdir -p uploads
mkdir -p cache

# Set permissions
chmod 755 logs
chmod 755 uploads
chmod 755 cache
chmod 644 config/.env.php
\`\`\`

### 8. SSL Configuration

For production, ensure your domain has SSL certificate:

\`\`\`bash
# Let's Encrypt (free)
certbot certonly --webroot -w /var/www/html -d yourdomain.com
\`\`\`

## Directory Structure

\`\`\`
muguga-impact/
├── admin/                    # Admin panel
│   ├── api/                 # Admin API handlers
│   ├── login.php
│   ├── dashboard.php
│   ├── payments-dashboard.php
│   └── pages-management.php
├── api/                     # Public API endpoints
│   ├── donations/
│   ├── mpesa/
│   └── sms/
├── config/                  # Configuration files
│   ├── database.php
│   ├── security-enhanced.php
│   └── .env.php (DO NOT COMMIT)
├── scripts/                 # Database migrations
│   └── 01-create-tables.sql
├── logs/                    # Application logs
├── css/                     # Stylesheets
├── js/                      # JavaScript files
└── public pages (*.php)
\`\`\`

## Security Checklist

- [ ] Change default admin password
- [ ] Update all API keys and secrets
- [ ] Enable HTTPS/SSL
- [ ] Set up firewall rules
- [ ] Configure database backups
- [ ] Set up monitoring and alerts
- [ ] Enable security headers
- [ ] Test CSRF protection
- [ ] Verify rate limiting works
- [ ] Review audit logs regularly
- [ ] Keep PHP and dependencies updated
- [ ] Implement Web Application Firewall (WAF)

## API Endpoints

### Donations

**POST /api/donations/process-donation.php**
\`\`\`json
{
  "donor_name": "John Doe",
  "donor_email": "john@example.com",
  "donor_phone": "254712345678",
  "amount": "1000",
  "donation_type": "one_time",
  "message": "Optional message"
}
\`\`\`

### M-Pesa Callback

**POST /api/mpesa/mpesa-callback.php**
- Receives M-Pesa transaction notifications

## Database Backup

\`\`\`bash
# Daily backup script
mysqldump -u muguga_user -p muguga_impact_db > backup_$(date +%Y%m%d).sql

# Automated backup (cron)
0 2 * * * mysqldump -u muguga_user -p'password' muguga_impact_db > /backups/muguga_$(date +\%Y\%m\%d).sql
\`\`\`

## Monitoring & Logs

- Application logs: `/logs/`
- Security logs: `/logs/security_YYYY-MM-DD.log`
- M-Pesa callbacks: `/logs/mpesa_callback.log`
- Database errors: Check MySQL error log

## Troubleshooting

### M-Pesa Integration Issues
1. Verify API credentials
2. Check callback URL accessibility
3. Review M-Pesa callback logs
4. Test with sandbox environment first

### SMS Not Sending
1. Verify API credentials
2. Check phone number format
3. Review SMS notification logs
4. Check account balance with provider

### Database Connection Error
1. Verify credentials in `.env.php`
2. Check MySQL service is running
3. Ensure database user has correct permissions

## Support & Documentation

- M-Pesa Daraja API: https://developer.safaricom.co.ke/
- Africa's Talking: https://africastalking.com/sms/
- Twilio SMS: https://www.twilio.com/sms
- Bootstrap Documentation: https://getbootstrap.com/docs/

## Production Deployment

1. Set `DEBUG_MODE` to `false`
2. Enable HTTPS
3. Configure CDN for static assets
4. Set up automated backups
5. Configure monitoring/alerting
6. Set up WAF (ModSecurity, Cloudflare, etc.)
7. Enable rate limiting
8. Configure database replication
9. Set up caching (Redis/Memcached)
10. Regular security audits
