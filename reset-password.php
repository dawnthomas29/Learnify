<?php 
session_start(); 
require 'Databaseconnection.php';  

if (!($_SESSION['otp_email'] ?? '') || !($_SESSION['reset_allowed'] ?? false)) {     
    die("Unauthorized access."); 
}  

$email = $_SESSION['otp_email'];
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {     
    $new_pass = $_POST['new_password'] ?? '';     
    $confirm_pass = $_POST['confirm_password'] ?? '';      
    
    if ($new_pass !== $confirm_pass) {         
        $error_message = "Passwords do not match.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_BCRYPT);      
        
        // Update password and clear OTP     
        $stmt = $conn->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expiry = NULL WHERE email = ?");     
        $stmt->bind_param("ss", $hashed, $email);     
        $stmt->execute();      
        
        // Clear session     
        unset($_SESSION['otp_email'], $_SESSION['reset_allowed']);      
        
        $success_message = "Password has been reset successfully!";
    }
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 300;
        }

        .header p {
            color: #666;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e1e8ed;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group label {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 16px;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .form-group input:focus + label,
        .form-group input:not(:placeholder-shown) + label {
            top: -10px;
            left: 15px;
            font-size: 12px;
            color: #667eea;
            background: white;
            padding: 0 5px;
        }

        .password-strength {
            margin-top: 10px;
            text-align: left;
        }

        .strength-bar {
            height: 4px;
            background: #e1e8ed;
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-text {
            font-size: 12px;
            color: #666;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .login-link {
            display: inline-block;
            margin-top: 15px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            padding: 10px 20px;
            border: 2px solid #667eea;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .login-link:hover {
            background-color: #667eea;
            color: white;
        }

        .security-note {
            margin-top: 20px;
            padding: 15px;
            background-color: #f0f4ff;
            border-radius: 8px;
            font-size: 13px;
            color: #4a5568;
            border-left: 4px solid #667eea;
        }

        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Reset Password</h1>
            <p>Create a new secure password for your account</p>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
                <br><a href="login.php" class="login-link">Login Now</a>
            </div>
        <?php else: ?>
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="resetForm">
                <div class="form-group">
                    <input type="password" name="new_password" id="newPassword" placeholder=" " required>
                    <label for="newPassword">New Password</label>
                </div>

                <div class="password-strength" id="strengthIndicator" style="display: none;">
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                </div>

                <div class="form-group">
                    <input type="password" name="confirm_password" id="confirmPassword" placeholder=" " required>
                    <label for="confirmPassword">Confirm Password</label>
                </div>

                <button type="submit" class="submit-btn">Reset Password</button>
            </form>

            <div class="security-note">
                <strong>💡 Security Tip:</strong> Use a password that's at least 8 characters long with a mix of letters, numbers, and symbols.
            </div>
        <?php endif; ?>
    </div>

    <script>
        const newPassword = document.getElementById('newPassword');
        const confirmPassword = document.getElementById('confirmPassword');
        const strengthIndicator = document.getElementById('strengthIndicator');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        const form = document.getElementById('resetForm');

        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = [];

            if (password.length >= 8) strength++;
            else feedback.push('At least 8 characters');

            if (/[a-z]/.test(password)) strength++;
            else feedback.push('Lowercase letter');

            if (/[A-Z]/.test(password)) strength++;
            else feedback.push('Uppercase letter');

            if (/[0-9]/.test(password)) strength++;
            else feedback.push('Number');

            if (/[^A-Za-z0-9]/.test(password)) strength++;
            else feedback.push('Special character');

            return { strength, feedback };
        }

        newPassword.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length > 0) {
                strengthIndicator.style.display = 'block';
                const result = checkPasswordStrength(password);
                const percentage = (result.strength / 5) * 100;
                
                strengthFill.style.width = percentage + '%';
                
                if (result.strength <= 2) {
                    strengthFill.style.background = '#ff4757';
                    strengthText.textContent = 'Weak - Add: ' + result.feedback.slice(0, 2).join(', ');
                } else if (result.strength <= 3) {
                    strengthFill.style.background = '#ffa502';
                    strengthText.textContent = 'Fair - Consider: ' + result.feedback.join(', ');
                } else if (result.strength <= 4) {
                    strengthFill.style.background = '#3742fa';
                    strengthText.textContent = 'Good - Almost there!';
                } else {
                    strengthFill.style.background = '#2ed573';
                    strengthText.textContent = 'Strong - Great password!';
                }
            } else {
                strengthIndicator.style.display = 'none';
            }
        });

        confirmPassword.addEventListener('input', function() {
            const newPass = newPassword.value;
            const confirmPass = this.value;
            
            if (confirmPass.length > 0) {
                if (newPass === confirmPass) {
                    this.style.borderColor = '#2ed573';
                } else {
                    this.style.borderColor = '#ff4757';
                }
            } else {
                this.style.borderColor = '#e1e8ed';
            }
        });

        form.addEventListener('submit', function(e) {
            const newPass = newPassword.value;
            const confirmPass = confirmPassword.value;
            
            if (newPass !== confirmPass) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (newPass.length < 6) {
                e.preventDefault();
                alert('Password should be at least 6 characters long!');
                return false;
            }
        });
    </script>
</body>
</html>