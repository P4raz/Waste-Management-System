<?php
// =============================================
// REGISTRATION PAGE - COMPLETE FIXED VERSION
// =============================================

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../includes/config.php';

// If already logged in, redirect to dashboard
if (auth()->isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

// Get all areas for dropdown
$db = db();
$areas = $db->fetchAll("SELECT area_id, area_name FROM areas WHERE is_active = 1 ORDER BY area_name");

// Check for registration status from URL
$status = isset($_GET['status']) ? $_GET['status'] : '';
$message = isset($_GET['message']) ? urldecode($_GET['message']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Lusaka Waste Management System</title>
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
        .auth-container { width: 100%; max-width: 520px; }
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
        .form-group label .required { color: #d32f2f; }
        .form-group .input-wrapper { position: relative; }
        .form-group .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 16px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #f8faf8;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2e7d32;
            background: white;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.1);
        }
        .form-group input.error, .form-group select.error {
            border-color: #d32f2f;
            background: #fff5f5;
        }
        .form-group .error-message {
            font-size: 13px;
            color: #d32f2f;
            margin-top: 4px;
            display: none;
        }
        .form-group .error-message.show { display: block; }
        .form-group .helper-text { font-size: 13px; color: #6c757d; margin-top: 4px; }
        
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e8e8e8;
            border-radius: 4px;
            overflow: hidden;
        }
        .password-strength .bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 4px;
        }
        .password-strength .bar.weak { background: #d32f2f; width: 25%; }
        .password-strength .bar.medium { background: #f57c00; width: 50%; }
        .password-strength .bar.strong { background: #2e7d32; width: 75%; }
        .password-strength .bar.very-strong { background: #1b5e20; width: 100%; }
        .password-hint { font-size: 12px; color: #6c757d; margin-top: 4px; }
        
        .form-group .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 4px 0;
        }
        .form-group .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            flex-shrink: 0;
            cursor: pointer;
            accent-color: #2e7d32;
        }
        .form-group .checkbox-group label {
            font-weight: 400;
            font-size: 14px;
            color: #4a4a4a;
            cursor: pointer;
            margin-bottom: 0;
        }
        .form-group .checkbox-group label a { color: #2e7d32; text-decoration: none; font-weight: 600; }
        .form-group .checkbox-group label a:hover { text-decoration: underline; }
        
        .btn-register {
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
        .btn-register:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3);
        }
        .btn-register:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .btn-register .spinner { display: none; animation: spin 1s linear infinite; }
        .btn-register.loading .spinner { display: inline-block; }
        .btn-register.loading .btn-text { display: none; }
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
        
        .terms-text { font-size: 12px; color: #6c757d; text-align: center; margin-top: 12px; }
        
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
            max-height: 300px;
            overflow: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        @media (max-width: 480px) {
            .auth-box { padding: 32px 20px; }
            .auth-header h1 { font-size: 24px; }
            .form-group input, .form-group select { padding: 10px 14px 10px 40px; font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <div class="brand-icon"><i class="fas fa-trash-alt"></i></div>
                <h1>Create Account</h1>
                <p>Join the WasteAlert community in Lusaka</p>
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

            <!-- Dynamic Alert Container -->
            <div id="alertContainer"></div>

            <!-- Registration Form -->
            <form id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="full_name" name="full_name" 
                               placeholder="Enter your full name" required
                               autocomplete="name">
                    </div>
                    <div class="error-message" id="full_name_error">Please enter your full name</div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" 
                               placeholder="Enter your email address" required
                               autocomplete="email">
                    </div>
                    <div class="error-message" id="email_error">Please enter a valid email address</div>
                </div>

                <div class="form-group">
                    <label for="phone_number">Phone Number <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="phone_number" name="phone_number" 
                               placeholder="+260970000001" required
                               autocomplete="tel">
                    </div>
                    <div class="helper-text">Format: +260970000001 or 0970000001</div>
                    <div class="error-message" id="phone_error">Please enter a valid Zambian phone number</div>
                </div>

                <div class="form-group">
                    <label for="area_id">Your Area <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-map-marker-alt"></i>
                        <select id="area_id" name="area_id" required>
                            <option value="">Select your area in Lusaka</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['area_id']; ?>">
                                    <?php echo htmlspecialchars($area['area_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="error-message" id="area_error">Please select your area</div>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" 
                               placeholder="Create a strong password" required
                               autocomplete="new-password" minlength="8">
                    </div>
                    <div class="password-strength">
                        <div class="bar" id="passwordStrengthBar"></div>
                    </div>
                    <div class="password-hint">
                        Must be at least 8 characters with uppercase, lowercase, number, and special character
                    </div>
                    <div class="error-message" id="password_error">Password must meet the requirements</div>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-check-circle"></i>
                        <input type="password" id="password_confirmation" name="password_confirmation" 
                               placeholder="Confirm your password" required
                               autocomplete="new-password">
                    </div>
                    <div class="error-message" id="password_confirmation_error">Passwords do not match</div>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            I agree to the <a href="#" target="_blank">Terms of Service</a> 
                            and <a href="#" target="_blank">Privacy Policy</a>
                        </label>
                    </div>
                    <div class="error-message" id="terms_error">You must agree to the terms</div>
                </div>

                <button type="submit" class="btn-register" id="registerBtn">
                    <span class="spinner"><i class="fas fa-spinner"></i></span>
                    <span class="btn-text"><i class="fas fa-user-plus"></i> Create Account</span>
                </button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Sign In</a>
            </div>

            <div class="terms-text">
                <i class="fas fa-shield-alt"></i> Your data is secure and private
            </div>
            
            <!-- Debug Info -->
            <div id="debugInfo"></div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');
        const alertContainer = document.getElementById('alertContainer');
        const debugInfo = document.getElementById('debugInfo');

        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrengthBar');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            strengthBar.className = 'bar';
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                return;
            }
            if (strength < 30) strengthBar.classList.add('weak');
            else if (strength < 50) strengthBar.classList.add('medium');
            else if (strength < 75) strengthBar.classList.add('strong');
            else strengthBar.classList.add('very-strong');
        });

        function checkPasswordStrength(password) {
            let score = 0;
            if (password.length >= 8) score += 25;
            if (password.length >= 12) score += 10;
            if (/[A-Z]/.test(password)) score += 15;
            if (/[a-z]/.test(password)) score += 15;
            if (/[0-9]/.test(password)) score += 15;
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) score += 20;
            return Math.min(score, 100);
        }

        // Real-time validation
        const fields = {
            full_name: {
                element: document.getElementById('full_name'),
                error: document.getElementById('full_name_error'),
                validate: function(value) { return value.trim().length >= 2; }
            },
            email: {
                element: document.getElementById('email'),
                error: document.getElementById('email_error'),
                validate: function(value) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value); }
            },
            phone_number: {
                element: document.getElementById('phone_number'),
                error: document.getElementById('phone_error'),
                validate: function(value) { return /^(\+260|0)[0-9]{9}$/.test(value.replace(/\s/g, '')); }
            },
            area_id: {
                element: document.getElementById('area_id'),
                error: document.getElementById('area_error'),
                validate: function(value) { return value !== ''; }
            },
            password: {
                element: document.getElementById('password'),
                error: document.getElementById('password_error'),
                validate: function(value) {
                    return value.length >= 8 && 
                           /[A-Z]/.test(value) && 
                           /[a-z]/.test(value) && 
                           /[0-9]/.test(value) && 
                           /[!@#$%^&*(),.?":{}|<>]/.test(value);
                }
            },
            password_confirmation: {
                element: document.getElementById('password_confirmation'),
                error: document.getElementById('password_confirmation_error'),
                validate: function(value) { return value === document.getElementById('password').value; }
            },
            terms: {
                element: document.getElementById('terms'),
                error: document.getElementById('terms_error'),
                validate: function(value) { return document.getElementById('terms').checked; }
            }
        };

        Object.values(fields).forEach(field => {
            if (field.element) {
                field.element.addEventListener('blur', function() { validateField(field); });
                field.element.addEventListener('input', function() {
                    if (field.element.classList.contains('error')) { validateField(field); }
                });
            }
        });

        function validateField(field) {
            const value = field.element.type === 'checkbox' ? field.element.checked : field.element.value;
            const isValid = field.validate(value);
            if (!isValid) {
                field.element.classList.add('error');
                field.error.classList.add('show');
            } else {
                field.element.classList.remove('error');
                field.error.classList.remove('show');
            }
            return isValid;
        }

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
                setTimeout(() => { if (alertDiv.parentElement) alertDiv.remove(); }, 10000);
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
                return '../api/auth.php?action=register';
            } else if (currentPath.includes('/Waste Management System/')) {
                return '/Waste Management System/api/auth.php?action=register';
            } else {
                return '/api/auth.php?action=register';
            }
        }

        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            let allValid = true;
            Object.values(fields).forEach(field => {
                if (!validateField(field)) allValid = false;
            });

            if (!allValid) {
                showAlert('Please fix all errors before continuing.', 'error');
                return;
            }

            registerBtn.classList.add('loading');
            registerBtn.disabled = true;
            alertContainer.innerHTML = '';
            debugInfo.style.display = 'none';

            const formData = new FormData(form);
            const data = {};
            formData.forEach((value, key) => {
                data[key] = value;
            });
            delete data.terms;

            console.log('Sending registration data:', data);

            const apiUrl = getApiUrl();
            console.log('API URL:', apiUrl);

            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const responseText = await response.text();
                console.log('Raw response:', responseText);
                
                showDebug({ 
                    url: apiUrl, 
                    status: response.status, 
                    statusText: response.statusText,
                    response: responseText.substring(0, 500)
                });

                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON Parse Error:', parseError);
                    showAlert('Server returned invalid response. Please check the debug info.', 'error');
                    registerBtn.classList.remove('loading');
                    registerBtn.disabled = false;
                    return;
                }

                console.log('Parsed response:', result);

                if (result.status === 'success') {
                    showAlert(result.message || 'Registration successful!', 'success');
                    form.reset();
                    strengthBar.style.width = '0%';
                    setTimeout(() => {
                        window.location.href = 'login.php?registered=1&email=' + encodeURIComponent(data.email);
                    }, 3000);
                } else {
                    showAlert(result.message || 'Registration failed. Please try again.', 'error');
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
                registerBtn.classList.remove('loading');
                registerBtn.disabled = false;
            }
        });
    });
    </script>
</body>
</html>