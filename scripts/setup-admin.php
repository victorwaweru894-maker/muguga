<?php
/**
 * Admin User Setup Script
 * Run this once to create initial admin user
 * Usage: php setup-admin.php
 */

if (php_sapi_name() !== 'cli') {
    die('This script can only be run from CLI');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security-enhanced.php';

echo "=== Muguga Impact Admin Setup ===\n\n";

// Get input
echo "Enter admin username: ";
$username = trim(fgets(STDIN));

echo "Enter admin email: ";
$email = trim(fgets(STDIN));

echo "Enter admin full name: ";
$fullName = trim(fgets(STDIN));

echo "Enter admin password: ";
// Hide password input
system('stty -echo');
$password = trim(fgets(STDIN));
system('stty echo');
echo "\n";

// Validate inputs
if (empty($username) || empty($email) || empty($password)) {
    die("Error: All fields are required\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Error: Invalid email address\n");
}

try {
    $security = new SecurityHandler();
    $db = new Database();
    $pdo = $db->getConnection();

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
    $stmt->execute([':username' => $username, ':email' => $email]);

    if ($stmt->rowCount() > 0) {
        die("Error: Username or email already exists\n");
    }

    // Hash password
    $hashedPassword = $security->hashPassword($password);

    // Create user
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password_hash, full_name, role, is_active)
        VALUES (:username, :email, :password, :name, 'super_admin', 1)
    ");

    $result = $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password' => $hashedPassword,
        ':name' => $fullName
    ]);

    if ($result) {
        echo "✓ Admin user created successfully!\n";
        echo "Username: $username\n";
        echo "Email: $email\n";
        echo "\nYou can now login at: /admin/login.php\n";
    } else {
        echo "Error: Failed to create admin user\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
