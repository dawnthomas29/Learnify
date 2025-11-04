<?php
require_once 'Databaseconnection.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection (using MySQLi)
$host = 'localhost';
$dbname = 'learnify';
$username = 'root';
$password = '';

$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Initialize variables
$errors = [];
$success_message = '';

// Email sending function
function sendApprovalEmail($email, $name) {
    $subject = "Account Approved - Welcome to Learnify";
    $message = "
    <html>
    <head>
        <title>Account Approved - Learnify</title>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background-color: #f8f9fa; }
            .button { background-color: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Welcome to Learnify!</h2>
            </div>
            <div class='content'>
                <h3>Hello " . htmlspecialchars($name) . ",</h3>
                <p>Congratulations! Your teacher account has been approved by our administrators.</p>
                <p>You can now log in to your account and start using Learnify.</p>
                <p style='text-align: center; margin: 30px 0;'>
                    <a href='http://localhost/learnify/login.php' class='button'>Login to Your Account</a>
                </p>
                <p>Thank you for joining Learnify!</p>
                <p>Best regards,<br>The Learnify Team</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: noreply@learnify.com' . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

// Handle AJAX email validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_email'])) {
    header('Content-Type: application/json');
    
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        echo json_encode(['exists' => false, 'message' => '']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['exists' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    if ($stmt === false) {
        echo json_encode(['exists' => false, 'message' => 'Database error']);
        exit;
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['exists' => true, 'message' => 'Email already exists']);
    } else {
        echo json_encode(['exists' => false, 'message' => 'Email is available']);
    }
    
    $stmt->close();
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_request'])) {
    header('Content-Type: application/json');
    
    // Process registration form
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);

    // Simple validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    // Password validation
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    } elseif (!preg_match('/[0-9]{2,}/', $password)) {
        $errors[] = "Password must contain at least two digits";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Role validation - only allow student or teacher
    $allowed_roles = ['student', 'teacher'];
    if (empty($role)) {
        $errors[] = "Role is required";
    } elseif (!in_array($role, $allowed_roles)) {
        $errors[] = "Invalid role selected";
    }
    
    if (!isset($_POST['agree_terms'])) {
        $errors[] = "You must agree to the terms";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        if ($stmt === false) {
            $errors[] = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = "Email already registered";
            }
            $stmt->close();
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Get role_id from roles table
            $role_stmt = $conn->prepare("SELECT role_id FROM roles WHERE role_name = ?");
            if ($role_stmt === false) {
                throw new Exception("Role query prepare failed: " . $conn->error);
            }
            
            $role_stmt->bind_param("s", $role);
            if (!$role_stmt->execute()) {
                throw new Exception("Role query execute failed: " . $role_stmt->error);
            }
            
            $role_result = $role_stmt->get_result();
            if ($role_result->num_rows === 0) {
                throw new Exception("Role '$role' not found in database");
            }
            
            $role_data = $role_result->fetch_assoc();
            $role_id = $role_data['role_id'];
            $role_stmt->close();
            
            // Determine account status based on role
            $account_status = ($role === 'teacher') ? 'pending' : 'active';
            
            // Insert into users table with status
            $user_stmt = $conn->prepare("INSERT INTO users (name, email, password, role_id, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            if ($user_stmt === false) {
                throw new Exception("User insert prepare failed: " . $conn->error);
            }
            
            $user_stmt->bind_param("sssis", $name, $email, $hashed_password, $role_id, $account_status);
            if (!$user_stmt->execute()) {
                throw new Exception("User insert execute failed: " . $user_stmt->error);
            }
            
            $user_stmt->close();
            
            // Different success messages based on role
            if ($role === 'teacher') {
                // Teacher registration - needs approval
                $_SESSION['registration_success'] = true;
                $_SESSION['registration_pending'] = true;
                echo json_encode([
                    'success' => true,
                    'message' => 'Registration submitted successfully! Your teacher account is pending admin approval. You will receive an email notification once approved.',
                    'pending' => true
                ]);
            } else {
                // Student registration - active immediately
                $_SESSION['registration_success'] = true;
                echo json_encode([
                    'success' => true,
                    'message' => 'Registration successful! Redirecting to login page...',
                    'redirect' => true
                ]);
            }
            exit;
            
        } catch (Exception $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
            error_log("Registration Error: " . $e->getMessage());
        }
    }
    
    // Error response
    echo json_encode([
        'success' => false,
        'errors' => $errors
    ]);
    exit;
}

// Handle form submission (fallback for non-AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process registration form
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);

    // Simple validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    // Email validation
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    // Password validation
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    } elseif (!preg_match('/[0-9]{2,}/', $password)) {
        $errors[] = "Password must contain at least two digits";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Role validation - only allow student or teacher
    $allowed_roles = ['student', 'teacher'];
    if (empty($role)) {
        $errors[] = "Role is required";
    } elseif (!in_array($role, $allowed_roles)) {
        $errors[] = "Invalid role selected";
    }
    
    if (!isset($_POST['agree_terms'])) {
        $errors[] = "You must agree to the terms";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        if ($stmt === false) {
            $errors[] = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = "Email already registered";
            }
            $stmt->close();
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Get role_id from roles table
            $role_stmt = $conn->prepare("SELECT role_id FROM roles WHERE role_name = ?");
            if ($role_stmt === false) {
                throw new Exception("Role query prepare failed: " . $conn->error);
            }
            
            $role_stmt->bind_param("s", $role);
            if (!$role_stmt->execute()) {
                throw new Exception("Role query execute failed: " . $role_stmt->error);
            }
            
            $role_result = $role_stmt->get_result();
            if ($role_result->num_rows === 0) {
                throw new Exception("Role '$role' not found in database");
            }
            
            $role_data = $role_result->fetch_assoc();
            $role_id = $role_data['role_id'];
            $role_stmt->close();
            
            // Determine account status based on role
            $account_status = ($role === 'teacher') ? 'pending' : 'active';
            
            // Insert into users table with status
            $user_stmt = $conn->prepare("INSERT INTO users (name, email, password, role_id, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            if ($user_stmt === false) {
                throw new Exception("User insert prepare failed: " . $conn->error);
            }
            
            $user_stmt->bind_param("sssis", $name, $email, $hashed_password, $role_id, $account_status);
            if (!$user_stmt->execute()) {
                throw new Exception("User insert execute failed: " . $user_stmt->error);
            }
            
            $user_stmt->close();
            
            // Different success messages and behavior based on role
            if ($role === 'teacher') {
                // Teacher registration - needs approval
                $success_message = "Registration submitted successfully! Your teacher account is pending admin approval. You will receive an email notification once approved.";
                $_SESSION['registration_success'] = true;
                $_SESSION['registration_pending'] = true;
                
                // Don't redirect for teachers - show pending message
            } else {
                // Student registration - active immediately
                $success_message = "Registration successful! Redirecting to login page...";
                $_SESSION['registration_success'] = true;
                
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'login.php';
                    }, 3000);
                </script>";
            }
            
        } catch (Exception $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
            error_log("Registration Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learnify | Register</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
     <link rel="stylesheet" href="register.css">
</head>
<body>
    <div class="wrapper">
        <div class="inner">
            <!-- Image Holder (on left side for register) -->
            <div class="image-holder" style="right: auto; left: 0;">
                <div class="logo-container">
                    <div class="logo animate__animated animate__fadeInDown">
                        <i class="fas fa-graduation-cap animate__animated animate__bounceIn"></i>
                        <span class="logo-text animate__animated animate__fadeIn">Learnify</span>
                    </div>
                    <p class="tagline animate__animated animate__fadeInUp animate__delay-1s">
                        <span class="path animate__animated animate__fadeInLeft animate__delay-2s">Path to</span> 
                        <span class="clear-understanding animate__animated animate__fadeInRight animate__delay-2s">Clear Understanding</span>
                    </p>
                </div>
            </div>
            
            <!-- Register Form -->
           <div class="form-container">
    <!-- AJAX Alert Container -->
    <div id="ajax-alert-container"></div>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($success_message)): ?>
        <?php if (isset($_SESSION['registration_pending'])): ?>
            <!-- Pending approval message for teachers -->
            <div class="alert alert-warning d-flex align-items-center justify-content-between">
                <div>
                    <i class="fas fa-clock me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Success message for students with redirect -->
            <div class="alert alert-success d-flex align-items-center justify-content-between">
                <div>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
                <div class="spinner-border spinner-border-sm ms-2" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['registration_pending'])): ?>
        <script>
            // Optional: redirect to login after 2 seconds
            setTimeout(function () {
                window.location.href = 'login.php'; // change if needed
            }, 2000);
        </script>
        <?php endif; ?>
    <?php endif; ?>

                
                <form method="POST" action="" id="registrationForm">
                    <h3>Create Account</h3>
                    
                    <div class="form-group">
                        <input type="text" class="form-control" id="register-name" name="name" placeholder=" " 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        <label for="register-name" class="label">Full Name</label>
                    </div>
                    
                    <div class="form-group">
                        <input type="email" class="form-control" id="register-email" name="email" placeholder=" " 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        <label for="register-email" class="label">Email Address</label>
                        <div id="email-validation" class="small mt-1"></div>
                    </div>
                    
                    <div class="form-group">
                        <select class="form-control" id="register-role" name="role" required>
                            <option value="" disabled selected></option>
                            <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                            <option value="teacher" <?php echo (isset($_POST['role']) && $_POST['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                        </select>
                        <label for="register-role" class="label">Select Role</label>
                        <div id="role-info" class="small mt-1 text-muted"></div>
                    </div>
                    
               

<div class="form-group password-container">
    <input type="password" class="form-control" id="register-password" name="password" placeholder=" " required>
    <label for="register-password" class="label">Password</label>

    <!-- Show/Hide Icon -->
    <span class="password-toggle" onclick="togglePassword('register-password', this)">
        <i class="far fa-eye"></i>
    </span>

    <!-- Password strength progress -->
    <div id="password-strength" class="progress mt-2">
        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
    </div>

    <!-- Password requirements (2 per line) -->
    <div class="password-requirements d-flex flex-wrap gap-3 mt-2">
        <div id="length" class="requirement" style="width: 48%;">At least 6 characters</div>
        <div id="uppercase" class="requirement" style="width: 48%;">At least 1 uppercase letter</div>
        <div id="digits" class="requirement" style="width: 48%;">At least 2 digits</div>
        <div id="special" class="requirement" style="width: 48%;">At least 1 special character</div>
    </div>
</div>

                    
                    <div class="form-group">
                        <input type="password" class="form-control" id="register-confirm" name="confirm_password" placeholder=" " required>
                        <label for="register-confirm" class="label">Confirm Password</label>
                        <div id="password-match" class="text-danger small"></div>
                    </div>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="agree-terms" name="agree_terms" <?php echo isset($_POST['agree_terms']) ? 'checked' : ''; ?> required>
                        <label class="form-check-label" for="agree-terms">
                            I agree to the <a href="terms_conditions.php" style="color: var(--primary-color);">Terms</a> and <a href="privacy_policy.php" style="color: var(--primary-color);">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <button type="submit" id="submit-btn" class="btn btn-primary">
                        <span id="btn-text">Register</span>
                    </button>
                    
                    <div class="form-footer">
                        Already have an account? <a href="login.php" class="toggle-link"><b>Sign in here</b></a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
              <script>
                function togglePassword(inputId, toggleElement) {
                    const input = document.getElementById(inputId);
                    const icon = toggleElement.querySelector('i');

                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.replace('fa-eye', 'fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.replace('fa-eye-slash', 'fa-eye');
                    }
                }

        // AJAX Functions
        function showAlert(message, type = 'danger') {
            const alertContainer = document.getElementById('ajax-alert-container');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} fade-in`;
            alertDiv.innerHTML = message;
            alertContainer.innerHTML = '';
            alertContainer.appendChild(alertDiv);
            
            // Auto-hide success messages
            if (type === 'success') {
                setTimeout(() => {
                    alertDiv.remove();
                }, 5000);
            }
        }

        function showErrorList(errors) {
            const errorList = errors.map(error => `<li>${error}</li>`).join('');
            showAlert(`<ul>${errorList}</ul>`, 'danger');
        }

        function setButtonLoading(loading = true) {
            const submitBtn = document.getElementById('submit-btn');
            const btnText = document.getElementById('btn-text');
            
            if (loading) {
                submitBtn.classList.add('btn-loading');
                btnText.textContent = 'Registering...';
                submitBtn.disabled = true;
            } else {
                submitBtn.classList.remove('btn-loading');
                btnText.textContent = 'Register';
                submitBtn.disabled = false;
            }
        }

        // Email validation functions
        let emailCheckTimeout;
        
        function checkEmailAvailability(email) {
            const emailValidation = document.getElementById('email-validation');
            
            // Clear previous timeout
            if (emailCheckTimeout) {
                clearTimeout(emailCheckTimeout);
            }
            
            // Don't check if email is empty or invalid format
            if (!email || !email.includes('@')) {
                emailValidation.innerHTML = '';
                return;
            }
            
            // Show checking state
            emailValidation.innerHTML = '<span class="email-checking"><span class="email-spinner"></span>Checking availability...</span>';
            
            // Debounce the request
            emailCheckTimeout = setTimeout(() => {
                const formData = new FormData();
                formData.append('check_email', '1');
                formData.append('email', email);
                
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        emailValidation.innerHTML = '<span class="email-exists"><i class="fas fa-times-circle"></i> Email already exists</span>';
                    } else if (data.message === 'Email is available') {
                        emailValidation.innerHTML = '<span class="email-available"><i class="fas fa-check-circle"></i> Email is available</span>';
                    } else if (data.message === 'Invalid email format') {
                        emailValidation.innerHTML = '<span class="email-error"><i class="fas fa-exclamation-circle"></i> Invalid email format</span>';
                    } else if (data.message) {
                        emailValidation.innerHTML = '<span class="email-error"><i class="fas fa-exclamation-circle"></i> ' + data.message + '</span>';
                    }
                })
                .catch(error => {
                    console.error('Error checking email:', error);
                    emailValidation.innerHTML = '<span class="email-error"><i class="fas fa-exclamation-circle"></i> Unable to verify email</span>';
                });
            }, 500); // 500ms delay
        }

        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('register-password');
            const confirmInput = document.getElementById('register-confirm');
            const passwordMatch = document.getElementById('password-match');
            const submitBtn = document.getElementById('submit-btn');
            const form = document.getElementById('registrationForm');
            const roleSelect = document.getElementById('register-role');
            const roleInfo = document.getElementById('role-info');
            
            // Role selection info
            roleSelect.addEventListener('change', function() {
                if (this.value === 'teacher') {
                    roleInfo.innerHTML = '<i class="fas fa-info-circle text-warning"></i> Teacher accounts require admin approval before activation.';
                    roleInfo.className = 'small mt-1 text-warning';
                } else if (this.value === 'student') {
                    roleInfo.innerHTML = '<i class="fas fa-check-circle text-success"></i> Student accounts are activated immediately.';
                    roleInfo.className = 'small mt-1 text-success';
                } else {
                    roleInfo.innerHTML = '';
                }
            });
            
            // Password validation requirements
            const requirements ={
                length: document.getElementById('length'),
                uppercase: document.getElementById('uppercase'),
                digits: document.getElementById('digits'),
                special: document.getElementById('special')
            };
            
            // Password strength meter
            const strengthMeter = document.querySelector('#password-strength .progress-bar');
            
            // Validate password on input
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                // Validate length
                if (password.length >= 6) {
                    requirements.length.classList.add('valid');
                    strength += 25;
                } else {
                    requirements.length.classList.remove('valid');
                }
                
                // Validate uppercase
                if (/[A-Z]/.test(password)) {
                    requirements.uppercase.classList.add('valid');
                    strength += 25;
                } else {
                    requirements.uppercase.classList.remove('valid');
                }
                
                // Validate digits (at least 2)
                if (/\d.*\d/.test(password)) {
                    requirements.digits.classList.add('valid');
                    strength += 25;
                } else {
                    requirements.digits.classList.remove('valid');
                }
                
                // Validate special character
                if (/[^a-zA-Z0-9]/.test(password)) {
                    requirements.special.classList.add('valid');
                    strength += 25;
                } else {
                    requirements.special.classList.remove('valid');
                }
                
                // Update strength meter
                strengthMeter.style.width = strength + '%';
                
                // Change color based on strength
                if (strength < 50) {
                    strengthMeter.classList.remove('bg-warning', 'bg-success');
                    strengthMeter.classList.add('bg-danger');
                } else if (strength < 100) {
                    strengthMeter.classList.remove('bg-danger', 'bg-success');
                    strengthMeter.classList.add('bg-warning');
                } else {
                    strengthMeter.classList.remove('bg-danger', 'bg-warning');
                    strengthMeter.classList.add('bg-success');
                }
                
                // Check password match
                checkPasswordMatch();
            });
            
            // Check password match
            confirmInput.addEventListener('input', checkPasswordMatch);
            
            function checkPasswordMatch() {
                if (passwordInput.value !== confirmInput.value) {
                    passwordMatch.textContent = 'Passwords do not match';
                    return false;
                } else {
                    passwordMatch.textContent = '';
                    return true;
                }
            }
            
            // AJAX Form Submission
            form.addEventListener('submit', function(e) {
                e.preventDefault(); // Always prevent default form submission
                
                const password = passwordInput.value;
                
                // Client-side validation
                const isLengthValid = password.length >= 6;
                const hasUppercase = /[A-Z]/.test(password);
                const hasDigits = /\d.*\d/.test(password);
                const hasSpecial = /[^a-zA-Z0-9]/.test(password);
                const passwordsMatch = checkPasswordMatch();
                
                if (!isLengthValid || !hasUppercase || !hasDigits || !hasSpecial || !passwordsMatch) {
                    showAlert('Please ensure your password meets all requirements and matches the confirmation.', 'danger');
                    return;
                }
                
                // Clear any existing alerts
                document.getElementById('ajax-alert-container').innerHTML = '';
                
                // Show loading state
                setButtonLoading(true);
                
                // Prepare form data
                const formData = new FormData(form);
                formData.append('ajax_request', '1');
                
                // AJAX request
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    setButtonLoading(false);
                    
                    if (data.success) {
                        if (data.pending) {
                            // Teacher registration - pending approval
                            showAlert(`
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-clock me-2"></i>
                                    <div>${data.message}</div>
                                </div>
                            `, 'warning');
                            
                            // Reset form
                            form.reset();
                            
                            // Reset password requirements
                            Object.values(requirements).forEach(req => {
                                req.classList.remove('valid');
                            });
                            strengthMeter.style.width = '0%';
                            strengthMeter.className = 'progress-bar';
                            
                            // Clear role info
                            roleInfo.innerHTML = '';
                            
                        } else {
                            // Student registration - success with redirect
                            showAlert(`
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>${data.message}</div>
                                    <div class="spinner-border spinner-border-sm ms-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            `, 'success');
                            
                            // Reset form
                            form.reset();
                            
                            // Reset password requirements
                            Object.values(requirements).forEach(req => {
                                req.classList.remove('valid');
                            });
                            strengthMeter.style.width = '0%';
                            strengthMeter.className = 'progress-bar';
                            
                            // Redirect after 3 seconds
                            setTimeout(function() {
                                window.location.href = 'login.php';
                            }, 3000);
                        }
                    } else {
                        showErrorList(data.errors);
                    }
                })
                .catch(error => {
                    setButtonLoading(false);
                    console.error('Error:', error);
                    showAlert('An error occurred while processing your request. Please try again.', 'danger');
                });
            });
            
            // Email validation
            const emailInput = document.getElementById('register-email');
            
            // Check email on blur (when user moves to another field)
            emailInput.addEventListener('blur', function() {
                const email = this.value.trim();
                if (email) {
                    checkEmailAvailability(email);
                }
                
                // Original email validation
                if (!this.value.includes('@')) {
                    this.setCustomValidity('Email must contain @ symbol');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Also check on input with debounce
            emailInput.addEventListener('input', function() {
                const email = this.value.trim();
                if (email && email.includes('@')) {
                    checkEmailAvailability(email);
                } else {
                    document.getElementById('email-validation').innerHTML = '';
                }
            });
        });
    </script>
</body>
</html>    