<?php
/**
 * Admin Login Page
 * Secure authentication for admin panel
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/config/admin-database.php';
require_once __DIR__ . '/config/admin-security.php';

$error = '';
$success = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !AdminSecurity::verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validate inputs
        if (empty($email) || empty($password)) {
            $error = 'Email and password are required.';
        } elseif (!AdminSecurity::validateEmail($email)) {
            $error = 'Invalid email format.';
        } else {
            // Check rate limiting
            if (!AdminSecurity::checkRateLimit($email)) {
                $error = 'Too many login attempts. Please try again later.';
            } else {
                // Query admin user
                $db = AdminDatabase::getInstance()->getConnection();
                $stmt = $db->prepare('SELECT id, name, email, password, role, is_active FROM admin_users WHERE email = ? LIMIT 1');
                $stmt->execute([AdminSecurity::sanitizeInput($email)]);
                $admin = $stmt->fetch();
                
                if ($admin && AdminSecurity::verifyPassword($password, $admin['password'])) {
                    // Check if admin is active
                    if (!$admin['is_active']) {
                        $error = 'Your account has been deactivated. Contact administrator.';
                        AdminSecurity::recordFailedLogin($email);
                    } else {
                        // Successful login
                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_name'] = $admin['name'];
                        $_SESSION['admin_email'] = $admin['email'];
                        $_SESSION['admin_role'] = $admin['role'];
                        $_SESSION['last_activity'] = time();
                        
                        // Update last login
                        $update = $db->prepare('UPDATE admin_users SET last_login = NOW() WHERE id = ?');
                        $update->execute([$admin['id']]);
                        
                        AdminSecurity::logAction('LOGIN', 'Successful login');
                        
                        // Redirect
                        $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'dashboard.php';
                        header('Location: ' . $redirect);
                        exit;
                    }
                } else {
                    $error = 'Invalid email or password.';
                    AdminSecurity::recordFailedLogin($email);
                }
            }
        }
    }
}

$csrf_token = AdminSecurity::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Muguga Impact - Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
            background: linear-gradient(135deg, #198754 0%, #20c997 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }
        .login-header {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-header h1 {
            font-family: 'Josefin Sans', sans-serif;
            font-size: 1.8rem;
            margin: 0;
        }
        .login-body {
            padding: 40px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #198754 0%, #20c997 100%);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(25, 135, 84, 0.3);
        }
        .alert {
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }
        .forgot-password a {
            color: #198754;
            text-decoration: none;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-leaf"></i> Muguga Admin</h1>
            <p class="mb-0">Impact Management System</p>
        </div>
        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input 
                        type="email" 
                        class="form-control" 
                        id="email" 
                        name="email" 
                        placeholder="admin@muguga.org"
                        required
                        autocomplete="email"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="password" 
                        name="password" 
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                    >
                </div>
                
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login to Dashboard
                </button>
            </form>
            
            <div class="forgot-password">
                <a href="forgot-password.php">Forgot your password?</a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
