<?php
// =============================================
// ADMIN LOGIN PAGE - WITH AUTO-ADMIN PROVISIONING
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/config.php';

// =============================================
// HARDCODED ADMIN CREDENTIALS
// =============================================
define('ADMIN_EMAIL', 'Seph@gmail.com');
define('ADMIN_PASSWORD', 'SephChande25$');
define('ADMIN_FULL_NAME', 'Seph Chande');
define('ADMIN_PHONE', '+260970000999');

// If already logged in as admin, redirect to admin dashboard
if (auth()->isAuthenticated()) {
    $user = auth()->getCurrentUser();
    if (in_array($user['role'], ['admin', 'super_admin'])) {
        header('Location: index.php');
        exit;
    }
}

// =============================================
// HANDLE LOGIN POST - AUTO-PROVISION ADMIN
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Get input
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $email = isset($input['email']) ? trim($input['email']) : '';
    $password = isset($input['password']) ? $input['password'] : '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Email and password are required']);
        exit;
    }
    
    $db = db();
    $loginSuccess = false;
    $loggedInUser = null;
    
    // =============================================
    // CASE 1: Credentials match the hardcoded admin
    // Auto-create or auto-upgrade the user to admin
    // =============================================
    if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
        
        // Hash the password
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Check if user already exists
        $existingUser = $db->fetch("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($existingUser) {
            // User exists - upgrade to super_admin and update password
            $db->update(
                'users',
                [
                    'full_name' => ADMIN_FULL_NAME,
                    'password_hash' => $hash,
                    'phone_number' => ADMIN_PHONE,
                    'role' => 'super_admin',
                    'is_verified' => 1,
                    'is_active' => 1
                ],
                'user_id = :id',
                ['id' => $existingUser['user_id']]
            );
            
            // Reload user data
            $loggedInUser = $db->fetch("SELECT * FROM users WHERE user_id = ?", [$existingUser['user_id']]);
            $loginSuccess = true;
            
        } else {
            // User doesn't exist - create new super_admin
            $userId = $db->insert('users', [
                'full_name' => ADMIN_FULL_NAME,
                'email' => $email,
                'phone_number' => ADMIN_PHONE,
                'password_hash' => $hash,
                'area_id' => 1,
                'role' => 'super_admin',
                'is_verified' => 1,
                'is_active' => 1,
                'notification_preferences' => json_encode(['sms' => true, 'email' => true, 'in_app' => true]),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($userId) {
                $loggedInUser = $db->fetch("SELECT * FROM users WHERE user_id = ?", [$userId]);
                $loginSuccess = true;
            }
        }
    }
    // =============================================
    // CASE 2: Not hardcoded credentials - check DB
    // User must already exist with admin role
    // =============================================
    else {
        $user = $db->fetch(
            "SELECT * FROM users WHERE email = ? AND is_active = 1",
            [$email]
        );
        
        if ($user && password_verify($password, $user['password_hash'])) {
            if (in_array($user['role'], ['admin', 'super_admin'])) {
                $loggedInUser = $user;
                $loginSuccess = true;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'You do not have admin privileges.']);
                exit;
            }
        }
    }
    
    // =============================================
    // HANDLE LOGIN RESULT
    // =============================================
    if ($loginSuccess && $loggedInUser) {
        // Create session
        $_SESSION['user_id'] = $loggedInUser['user_id'];
        $_SESSION['user_email'] = $loggedInUser['email'];
        $_SESSION['user_role'] = $loggedInUser['role'];
        $_SESSION['user_name'] = $loggedInUser['full_name'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $db->update(
            'users',
            ['last_login' => date('Y-m-d H:i:s')],
            'user_id = :id',
            ['id' => $loggedInUser['user_id']]
        );
        
        // Remove sensitive data
        unset($loggedInUser['password_hash']);
        unset($loggedInUser['verification_token']);
        unset($loggedInUser['reset_token']);
        unset($loggedInUser['reset_token_expiry']);
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Login successful',
            'data' => $loggedInUser
        ]);
        exit;
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid email or password'
        ]);
        exit;
    }
}

// Check for success/error messages
$success = isset($_GET['success']) ? urldecode($_GET['success']) : '';
$error = isset($_GET['error']) ? urldecode($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - WasteAlert Lusaka</title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* =============================================
           RESET & BASE
           ============================================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 40%, #0f3460 100%);
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(2px 2px at 20% 30%, rgba(255,255,255,0.08), transparent),
                radial-gradient(2px 2px at 40% 70%, rgba(255,255,255,0.08), transparent),
                radial-gradient(2px 2px at 60% 20%, rgba(255,255,255,0.08), transparent),
                radial-gradient(2px 2px at 80% 80%, rgba(255,255,255,0.08), transparent);
            background-size: 200px 200px;
            animation: particles 20s linear infinite;
            pointer-events: none;
        }

        @keyframes particles {
            0% { transform: translate(0, 0); }
            100% { transform: translate(-100px, -100px); }
        }

        .float-element {
            position: absolute;
            font-size: 24px;
            opacity: 0.08;
            animation: float 8s ease-in-out infinite;
            pointer-events: none;
        }
        .float-element-1 { top: 10%; left: 5%; animation-delay: 0s; }
        .float-element-2 { bottom: 15%; right: 8%; animation-delay: 2.5s; }
        .float-element-3 { top: 25%; right: 20%; animation-delay: 5s; font-size: 36px; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        .auth-container {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 1;
        }

        .auth-box {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }

        .auth-box:hover {
            border-color: rgba(46, 125, 50, 0.3);
            box-shadow: 0 20px 80px rgba(0, 0, 0, 0.4);
        }

        .auth-header {
            text-align: center;
            margin-bottom: 36px;
        }

        .auth-header .brand-icon {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            margin: 0 auto 16px;
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.3);
            transition: all 0.3s ease;
        }

        .auth-header .brand-icon:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 40px rgba(46, 125, 50, 0.4);
        }

        .auth-header .admin-tag {
            display: inline-block;
            background: rgba(255, 111, 0, 0.2);
            color: #ff6f00;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 16px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid rgba(255, 111, 0, 0.2);
            margin-bottom: 8px;
        }

        .auth-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .auth-header p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.8);
        }

        .form-group .input-wrapper {
            position: relative;
        }

        .form-group .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group .input-wrapper:focus-within i {
            color: #4caf50;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .form-group input:focus {
            outline: none;
            border-color: #2e7d32;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.15);
        }

        .form-group input.error {
            border-color: #d32f2f;
            background: rgba(211, 47, 47, 0.1);
        }

        .form-group input.success {
            border-color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #2e7d32;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        .checkbox-group label {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            font-weight: 400;
        }

        .forgot-link {
            font-size: 14px;
            color: #4caf50;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .forgot-link:hover {
            color: #66bb6a;
            text-decoration: underline;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #2e7d32, #1b5e20);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: all 0.5s ease;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.3);
        }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-login .spinner {
            display: none;
            animation: spin 1s linear infinite;
        }

        .btn-login.loading .spinner {
            display: inline-block;
        }

        .btn-login.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .auth-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 14px;
            color: rgba(255, 255, 255, 0.5);
        }

        .auth-footer a {
            color: #4caf50;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .auth-footer a:hover {
            color: #66bb6a;
        }

        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.3);
        }

        .security-badge i {
            font-size: 14px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            backdrop-filter: blur(10px);
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: rgba(46, 125, 50, 0.2);
            color: #66bb6a;
            border: 1px solid rgba(46, 125, 50, 0.3);
        }

        .alert-error {
            background: rgba(211, 47, 47, 0.2);
            color: #ef9a9a;
            border: 1px solid rgba(211, 47, 47, 0.3);
        }

        .alert-info {
            background: rgba(25, 118, 210, 0.2);
            color: #64b5f6;
            border: 1px solid rgba(25, 118, 210, 0.3);
        }

        .alert .alert-icon {
            font-size: 18px;
            flex-shrink: 0;
        }

        .alert .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
            transition: all 0.3s ease;
        }

        .alert .alert-close:hover {
            opacity: 1;
        }

        .quick-fill {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.3);
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .quick-fill:hover {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.7);
        }

        .login-hint {
            background: rgba(46, 125, 50, 0.1);
            border: 1px solid rgba(46, 125, 50, 0.2);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
        }

        .login-hint i {
            color: #4caf50;
            font-size: 16px;
        }

        .login-hint .hint-credentials {
            font-family: monospace;
            background: rgba(0, 0, 0, 0.2);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            color: #ffffff;
        }

        #debugInfo {
            margin-top: 20px;
            padding: 16px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            font-size: 11px;
            font-family: monospace;
            color: #aed581;
            display: none;
            border: 1px solid rgba(255, 255, 255, 0.1);
            max-height: 200px;
            overflow: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        #debugInfo.show {
            display: block;
        }

        @media (max-width: 480px) {
            .auth-box {
                padding: 32px 20px;
            }

            .auth-header h1 {
                font-size: 24px;
            }

            .form-options {
                flex-direction: column;
                align-items: flex-start;
            }

            .login-hint {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <!-- Floating decoration elements -->
    <div class="float-element float-element-1"><i class="fas fa-leaf"></i></div>
    <div class="float-element float-element-2"><i class="fas fa-recycle"></i></div>
    <div class="float-element float-element-3"><i class="fas fa-trash-alt"></i></div>

    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <div class="brand-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="admin-tag">
                    <i class="fas fa-crown"></i> Admin Access
                </div>
                <h1>Admin Login</h1>
                <p>Secure access to the administration panel</p>
            </div>

            <!-- Login Hint -->
            <div class="login-hint">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>Admin Credentials:</strong><br>
                    <span class="hint-credentials">Seph@gmail.com</span> / 
                    <span class="hint-credentials">SephChande25$</span>
                    <button class="quick-fill" onclick="fillCredentials()">
                        <i class="fas fa-fill"></i> Auto-fill
                    </button>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <span><?php echo htmlspecialchars($success); ?></span>
                    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span class="alert-icon"><i class="fas fa-exclamation-circle"></i></span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Dynamic Alert Container -->
            <div id="alertContainer"></div>

            <!-- Login Form -->
            <form method="POST" action="" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope" style="margin-right: 6px;"></i> Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" 
                               placeholder="Seph@gmail.com" required
                               autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock" style="margin-right: 6px;"></i> Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" 
                               placeholder="Enter your password" required
                               autocomplete="current-password">
                    </div>
                </div>

                <div class="form-options">
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span class="spinner"><i class="fas fa-spinner"></i></span>
                    <span class="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In to Admin</span>
                </button>
            </form>

            <div class="auth-footer">
                <a href="../public/index.php"><i class="fas fa-arrow-left"></i> Return to Website</a>
            </div>

            <div class="security-badge">
                <i class="fas fa-shield-alt"></i>
                <span>Secure admin area • Protected by encryption</span>
            </div>

            <!-- Debug Info Container -->
            <div id="debugInfo"></div>
        </div>
    </div>

    <script>
        // =============================================
        // AUTO-FILL CREDENTIALS
        // =============================================
        function fillCredentials() {
            document.getElementById('email').value = 'Seph@gmail.com';
            document.getElementById('password').value = 'SephChande25$';
            
            const emailField = document.getElementById('email');
            const passwordField = document.getElementById('password');
            
            emailField.classList.add('success');
            passwordField.classList.add('success');
            
            setTimeout(function() {
                emailField.classList.remove('success');
                passwordField.classList.remove('success');
            }, 2000);
        }

        // =============================================
        // SHOW ALERT
        // =============================================
        function showAlert(message, type) {
            type = type || 'info';
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `
                <span class="alert-icon">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                </span>
                <span>${message}</span>
                <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            `;
            alertContainer.innerHTML = '';
            alertContainer.appendChild(alertDiv);
            
            if (type === 'success') {
                setTimeout(function() {
                    if (alertDiv.parentElement) alertDiv.remove();
                }, 5000);
            }
        }

        // =============================================
        // SHOW DEBUG INFO
        // =============================================
        function showDebug(data) {
            const debugInfo = document.getElementById('debugInfo');
            debugInfo.classList.add('show');
            debugInfo.textContent = 'Debug Info:\n' + JSON.stringify(data, null, 2);
        }

        // =============================================
        // FORM SUBMISSION - POST TO THIS SAME FILE
        // =============================================
        document.getElementById('loginForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();

            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                showAlert('Please enter both email and password.', 'error');
                return;
            }

            const loginBtn = document.getElementById('loginBtn');
            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
            document.getElementById('alertContainer').innerHTML = '';
            document.getElementById('debugInfo').classList.remove('show');

            // Post to THIS SAME FILE (login.php)
            const apiUrl = 'login.php';
            console.log('Sending login request to:', apiUrl);

            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email: email, password: password })
                });

                console.log('Response status:', response.status);

                const responseText = await response.text();
                console.log('Raw response:', responseText);

                showDebug({
                    url: apiUrl,
                    status: response.status,
                    statusText: response.statusText,
                    response: responseText.substring(0, 500)
                });

                // Check if response is HTML (error page)
                if (responseText.trim().startsWith('<!DOCTYPE') || responseText.trim().startsWith('<html')) {
                    showAlert('Server returned HTML instead of JSON. Please check debug info.', 'error');
                    loginBtn.classList.remove('loading');
                    loginBtn.disabled = false;
                    return;
                }

                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON Parse Error:', parseError);
                    showAlert('Server returned invalid response. Please check debug info.', 'error');
                    loginBtn.classList.remove('loading');
                    loginBtn.disabled = false;
                    return;
                }

                console.log('Parsed response:', data);

                if (data.status === 'success') {
                    showAlert('Login successful! Redirecting...', 'success');
                    setTimeout(function() {
                        window.location.href = 'index.php';
                    }, 1000);
                } else {
                    showAlert(data.message || 'Invalid credentials.', 'error');
                    document.getElementById('password').value = '';
                    document.getElementById('password').focus();
                    loginBtn.classList.remove('loading');
                    loginBtn.disabled = false;
                }
            } catch (error) {
                console.error('Network Error:', error);
                showAlert('Network error: ' + error.message, 'error');
                loginBtn.classList.remove('loading');
                loginBtn.disabled = false;
            }
        });

        // =============================================
        // KEYBOARD SHORTCUT: Ctrl+Shift+F to auto-fill
        // =============================================
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.shiftKey && e.key === 'F') {
                e.preventDefault();
                fillCredentials();
            }
        });

        console.log('🔐 Admin Login Page Loaded');
        console.log('📧 Email: Seph@gmail.com');
        console.log('🔑 Password: SephChande25$');
        console.log('💡 Tip: Use Ctrl+Shift+F to auto-fill credentials');
    </script>

</body>
</html>