<?php
/**
 * Main Index Page - Login
 * Workflow System for Tertiary Institution
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('pages/dashboard.php');
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            if (Auth::login($username, $password)) {
                redirect('pages/dashboard.php');
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: var(--spacing-4);
        }
        
        .login-card {
            width: 100%;
            max-width: 400px;
            background: var(--white);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
        }
        
        .login-header {
            background: var(--gray-50);
            padding: var(--spacing-8) var(--spacing-6) var(--spacing-6);
            text-align: center;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .login-logo {
            width: 80px;
            height: 80px;
            background: var(--primary-color);
            border-radius: 50%;
            margin: 0 auto var(--spacing-4);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: var(--font-size-3xl);
            font-weight: 700;
        }
        
        .login-title {
            font-size: var(--font-size-2xl);
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: var(--spacing-2);
        }
        
        .login-subtitle {
            color: var(--gray-600);
            font-size: var(--font-size-sm);
            margin-bottom: 0;
        }
        
        .login-body {
            padding: var(--spacing-8) var(--spacing-6);
        }
        
        .login-footer {
            background: var(--gray-50);
            padding: var(--spacing-4) var(--spacing-6);
            text-align: center;
            border-top: 1px solid var(--gray-200);
        }
        
        .demo-credentials {
            background: var(--info-color);
            background: rgb(6 182 212 / 0.1);
            border: 1px solid rgb(6 182 212 / 0.2);
            border-radius: var(--radius-md);
            padding: var(--spacing-4);
            margin-bottom: var(--spacing-6);
        }
        
        .demo-credentials h4 {
            color: var(--info-color);
            font-size: var(--font-size-sm);
            font-weight: 600;
            margin-bottom: var(--spacing-2);
        }
        
        .demo-credentials p {
            font-size: var(--font-size-xs);
            color: var(--gray-600);
            margin-bottom: var(--spacing-1);
        }
        
        .demo-credentials p:last-child {
            margin-bottom: 0;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">WS</div>
                <h1 class="login-title">Welcome Back</h1>
                <p class="login-subtitle"><?php echo INSTITUTION_NAME; ?></p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <div class="demo-credentials">
                    <h4>Demo Credentials</h4>
                    <p><strong>Super Admin:</strong> superadmin / admin123</p>
                    <p><strong>Admin:</strong> admin1 / admin123</p>
                    <p><strong>Rector:</strong> rector1 / admin123</p>
                    <p><strong>Bursar:</strong> bursar1 / admin123</p>
                    <p><strong>Auditor:</strong> auditor1 / admin123</p>
                    <p><strong>Staff:</strong> staff1 / admin123</p>
                </div>
                
                <form method="POST" action="" data-ajax="false">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               required 
                               autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="form-control" 
                               required>
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" id="remember" name="remember" class="form-check-input">
                        <label for="remember" class="form-check-label">Remember me</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        Sign In
                    </button>
                </form>
            </div>
            
            <div class="login-footer">
                <p class="text-muted">
                    <small>&copy; <?php echo date('Y'); ?> <?php echo INSTITUTION_NAME; ?>. All rights reserved.</small>
                </p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>

