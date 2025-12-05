# Muguga Impact - Testing Guide

## Unit Testing

### M-Pesa Gateway Testing

\`\`\`php
<?php
// Test M-Pesa initialization
require_once 'config/database.php';
require_once 'api/mpesa/mpesa-gateway.php';

$mpesa = new MpesaGateway([
    'environment' => 'sandbox',
    'consumer_key' => 'test_key',
    'consumer_secret' => 'test_secret',
    'business_short_code' => '174379',
    'passkey' => 'test_passkey',
    'callback_url' => 'http://localhost/api/mpesa/mpesa-callback.php'
]);

// Test token generation
$token = $mpesa->getAccessToken();
if ($token) {
    echo "Token generation: PASSED\n";
} else {
    echo "Token generation: FAILED\n";
}
\`\`\`

### Donation Processing Testing

\`\`\`php
<?php
require_once 'config/database.php';
require_once 'api/donations/donation-processor.php';

$processor = new DonationProcessor();

// Test donation creation
$result = $processor->processDonation(
    'Test Donor',
    'test@example.com',
    '254712345678',
    1000,
    'one_time',
    'Test donation'
);

if ($result['success']) {
    echo "Donation creation: PASSED\n";
    echo "Donation ID: " . $result['donation_id'] . "\n";
} else {
    echo "Donation creation: FAILED\n";
    echo "Error: " . $result['error'] . "\n";
}
\`\`\`

## Integration Testing

### Test M-Pesa Flow

1. Create donation
2. Initiate STK Push
3. Simulate user entering M-Pesa PIN
4. Verify callback received
5. Check donation status updated

### Test SMS Notifications

1. Send SMS after donation creation
2. Verify SMS received
3. Check SMS log in database
4. Test retry mechanism for failed SMS

## Security Testing

### CSRF Protection

\`\`\`bash
# Test without CSRF token
curl -X POST http://localhost/admin/payments-dashboard.php \
  -d "action=update_status&donation_id=1&status=completed"
# Should fail

# Test with CSRF token
# First get token, then include in request
\`\`\`

### SQL Injection Prevention

\`\`\`bash
# Test with SQL injection payload
curl -X POST http://localhost/api/donations/process-donation.php \
  -d "donor_name='; DROP TABLE donations;--&donor_email=test@example.com&donor_phone=254712345678&amount=1000"
# Should be safely escaped
\`\`\`

### XSS Prevention

\`\`\`html
<!-- Test XSS in donation message -->
<script>alert('XSS')</script>
<!-- Should be escaped in output -->
\`\`\`

## Performance Testing

### Load Testing

\`\`\`bash
# Using Apache Bench
ab -n 1000 -c 10 http://localhost/index.php

# Using Wrk
wrk -t4 -c100 -d30s http://localhost/index.php
\`\`\`

### Database Query Optimization

\`\`\`sql
-- Check slow queries
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;

-- Monitor
SHOW PROCESSLIST;
\`\`\`

## UAT Checklist

- [ ] Admin can login
- [ ] Admin can create page
- [ ] Admin can edit page
- [ ] Admin can delete page
- [ ] Admin can view donations
- [ ] Admin can update donation status
- [ ] Admin can configure payment gateway
- [ ] User can make donation
- [ ] M-Pesa STK push displays
- [ ] User receives confirmation SMS
- [ ] Admin receives payment notification
- [ ] Reports generate correctly
- [ ] Audit logs are recorded
- [ ] Session timeout works
- [ ] CSRF protection works

## Bug Reporting Format

\`\`\`
Title: Brief description
Severity: Critical/High/Medium/Low
Browser: Chrome/Firefox/Safari
Steps to Reproduce:
1.
2.
3.
Expected Result:
Actual Result:
Screenshot/Video: [attach]
