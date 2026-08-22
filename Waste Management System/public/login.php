<?php
// =============================================
// LOGIN PAGE - FIXED API PATH
// =============================================

require_once __DIR__ . '/../includes/config.php';

// If already logged in, redirect to dashboard
if (auth()->isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

// Check if just registered
$justRegistered = isset($_GET['registered']) && $_GET['registered'] == 1;
$emailPrefill = isset($_GET['email']) ? htmlspecialchars($_GET['email']) : '';

// Check for error/success messages from URL
$status = isset($_GET['status']) ? $_GET['status'] : '';
$message = isset($_GET['message']) ? urldecode($_GET['message']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Lusaka Waste Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f8faf8 0%, #e8f5e9 100%);
        }
        .auth-container { width: 100%; max-width: 440px; }
        .auth-box {
            background: white;
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
        }
        .auth-header { text-align: center; margin-bottom: 36px; }
        .auth-header .brand-icon {
            font-size: 48px;
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 16px;
            display: inline-block;
        }
        .auth-header h1 { font-size: 28px; font-weight: 800; color: #1a1a1a; margin-bottom: 8px; }
        .auth-header p { color: #6c757d; font-size: 15px; }
        .auth-header p a { color: #2e7d32; text-decoration: none; font-weight: 600; }
        .auth-header p a:hover { text-decoration: underline; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .form-group .input-wrapper { position: relative; }
        .form-group .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 16px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #f8faf8;
        }
        .form-group input:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
        }
        .form-group input.error {
            border-color: #d32f2f;
            background: #fff5f5;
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
        }
        .checkbox-group label {
            font-size: 14px;
            color: #4a4a4a;
            cursor: pointer;
            font-weight: 400;
        }
        .forgot-link {
            font-size: 14px;
            color: #2e7d32;
            text-decoration: none;
            font-weight: 500;
        }
        .forgot-link:hover { text-decoration: underline; }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #2e7d32;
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
        }
        .btn-login:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3);
        }
        .btn-login:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .btn-login .spinner { display: none; animation: spin 1s linear infinite; }
        .btn-login.loading .spinner { display: inline-block; }
        .btn-login.loading .btn-text { display: none; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        .auth-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e8e8e8;
            font-size: 14px;
            color: #6c757d;
        }
        .auth-footer a { color: #2e7d32; text-decoration: none; font-weight: 600; }
        .auth-footer a:hover { text-decoration: underline; }
        
        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; }
        .alert-info { background: #e3f2fd; color: #0d47a1; border: 1px solid #90caf9; }
        .alert .alert-icon { font-size: 18px; flex-shrink: 0; }
        .alert .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
        }
        .alert .alert-close:hover { opacity: 1; }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 24px 0;
            color: #6c757d;
            font-size: 13px;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e8e8e8;
        }
        .divider::before { margin-right: 16px; }
        .divider::after { margin-left: 16px; }
        
        .social-login {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .social-btn {
            padding: 10px 20px;
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            color: #1a1a1a;
            flex: 1;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .social-btn:hover {
            border-color: #2e7d32;
            background: #f8faf8;
        }
        .social-btn i { font-size: 18px; }
        .social-btn.google i { color: #ea4335; }
        .social-btn.facebook i { color: #1877f2; }
        
        #debugInfo {
            margin-top: 20px;
            padding: 16px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 12px;
            font-family: monospace;
            color: #495057;
            display: none;
            border: 1px solid #dee2e6;
            max-height: 200px;
            overflow: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        @media (max-width: 480px) {
            .auth-box { padding: 32px 20px; }
            .auth-header h1 { font-size: 24px; }
            .form-options { flex-direction: column; align-items: flex-start; }
            .social-login { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <h1>Welcome Back</h1>
                <p>Sign in to your WasteAlert account</p>
            </div>

            <!-- Alert Messages from URL -->
            <?php if ($status && $message): ?>
                <div class="alert alert-<?php echo $status === 'success' ? 'success' : 'error'; ?>">
                    <span class="alert-icon">
                        <i class="fas <?php echo $status === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    </span>
                    <span><?php echo htmlspecialchars($message); ?></span>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($justRegistered): ?>
                <div class="alert alert-success">
                    <span class="alert-icon"><i class="fas fa-check-circle"></i></span>
                    <span>Registration successful! Please check your email to verify your account before logging in.</span>
                    <button class="alert-close" onclick="this.parentElement.style.display='none'">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Dynamic Alert Container -->
            <div id="alertContainer"></div>

            <!-- Login Form -->
            <form id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" 
                               placeholder="Enter your email" required
                               autocomplete="email" 
                               value="<?php echo $emailPrefill; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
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
                    <span class="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                </button>
            </form>

            <div class="divider">or continue with</div>

            <div class="social-login">
                <button class="social-btn google" onclick="alert('Google login coming soon!')">
                    <i class="fab fa-google"></i> Google
                </button>
                <button class="social-btn facebook" onclick="alert('Facebook login coming soon!')">
                    <i class="fab fa-facebook-f"></i> Facebook
                </button>
            </div>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Create one</a>
            </div>

            <!-- Debug Info -->
            <div id="debugInfo"></div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const alertContainer = document.getElementById('alertContainer');
        const debugInfo = document.getElementById('debugInfo');

        // Show alert function
        function showAlert(message, type = 'info') {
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
                setTimeout(() => { if (alertDiv.parentElement) alertDiv.remove(); }, 5000);
            }
        }

        function showDebug(data) {
            debugInfo.style.display = 'block';
            debugInfo.textContent = 'Debug Info:\n' + JSON.stringify(data, null, 2);
        }

        // Get the correct API URL
        function getApiUrl() {
            const currentPath = window.location.pathname;
            // If we're in the public folder, go up one level
            if (currentPath.includes('/public/')) {
                return '../api/auth.php?action=login';
            } else if (currentPath.includes('/Waste Management System/')) {
                return '/Waste Management System/api/auth.php?action=login';
            } else {
                return '/api/auth.php?action=login';
            }
        }

        // Auto-hide success alerts from URL after 5 seconds
        document.querySelectorAll('.alert-success').forEach(alert => {
            setTimeout(() => { alert.style.display = 'none'; }, 5000);
        });

        // Form submission - FIXED
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                showAlert('Please enter both email and password.', 'error');
                return;
            }

            // Show loading state
            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
            alertContainer.innerHTML = '';
            debugInfo.style.display = 'none';

            const loginData = {
                email: email,
                password: password
            };

            console.log('Sending login data:', loginData);

            const apiUrl = getApiUrl();
            console.log('API URL:', apiUrl);

            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(loginData)
                });

                const responseText = await response.text();
                console.log('Raw response:', responseText);

                showDebug({ 
                    url: apiUrl,
                    status: response.status, 
                    statusText: response.statusText,
                    response: responseText.substring(0, 500)
                });

                // Check if response is HTML (404 error page)
                if (responseText.trim().startsWith('<!DOCTYPE') || responseText.trim().startsWith('<html')) {
                    showAlert('API endpoint not found. Please check the URL: ' + apiUrl, 'error');
                    loginBtn.classList.remove('loading');
                    loginBtn.disabled = false;
                    return;
                }

                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON Parse Error:', parseError);
                    showAlert('Server returned invalid response. Please check the debug info.', 'error');
                    loginBtn.classList.remove('loading');
                    loginBtn.disabled = false;
                    return;
                }

                console.log('Parsed response:', result);

                if (result.status === 'success') {
                    showAlert('Login successful! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 1000);
                } else {
                    showAlert(result.message || 'Invalid credentials. Please try again.', 'error');
                    document.getElementById('password').value = '';
                    document.getElementById('password').focus();
                }
            } catch (error) {
                console.error('Network Error:', error);
                showDebug({ 
                    error: error.message,
                    apiUrl: apiUrl,
                    type: 'Network Error'
                });
                showAlert('Network error. Please check your connection and try again.', 'error');
            } finally {
                loginBtn.classList.remove('loading');
                loginBtn.disabled = false;
            }
        });

        // Prefill email and focus password if email is set
        if (document.getElementById('email').value) {
            document.getElementById('password').focus();
        }
    });
    </script>
</body>
</html>