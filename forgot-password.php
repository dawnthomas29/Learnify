<?php 
session_start(); 
require 'Databaseconnection.php'; 
require 'email_config.php'; // PHPMailer setup  

if ($_SERVER["REQUEST_METHOD"] == "POST") {     
    $email = $_POST['email'] ?? '';      
    
    if (empty($email)) {         
        echo "Please enter your email.";         
        exit;     
    }      
    
    // Check if user exists     
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");     
    $stmt->bind_param("s", $email);     
    $stmt->execute();     
    $result = $stmt->get_result();      
    
    if ($result->num_rows === 0) {         
        echo "No account found with that email.";         
        exit;     
    }      
    
    // Generate OTP     
    $otp = random_int(100000, 999999);     
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));      
    
    // Store OTP in database     
    $stmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE email = ?");     
    $stmt->bind_param("sss", $otp, $expiry, $email);     
    $stmt->execute();      
    
    // Send OTP via email     
    try {         
        $mail->addAddress($email);         
        $mail->Subject = "Your Learnify OTP Code";         
        $mail->Body = "Your OTP for password reset is: $otp. It is valid for 10 minutes.";         
        $mail->send();         
        $_SESSION['otp_email'] = $email;         
        header("Location: verify-otp.php");         
        exit;     
    } catch (Exception $e) {         
        echo "Email sending failed: " . $mail->ErrorInfo;     
    } 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Learnify</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.1);
            padding: 50px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .logo {
            font-size: 2.5em;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .subtitle {
            color: #666;
            font-size: 1.1em;
            margin-bottom: 40px;
            font-weight: 400;
        }

        .form-group {
            margin-bottom: 30px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 0.95em;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 16px 20px;
            font-size: 16px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            outline: none;
            transition: all 0.3s ease;
            background: #fff;
            font-family: inherit;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .form-group input::placeholder {
            color: #999;
            font-weight: 400;
        }

        .email-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            pointer-events: none;
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .back-link {
            margin-top: 30px;
            text-align: center;
        }

        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .back-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .info-text {
            background: rgba(102, 126, 234, 0.1);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }

        .info-text p {
            color: #555;
            font-size: 0.95em;
            line-height: 1.6;
            margin: 0;
        }

        @media (max-width: 600px) {
            .container {
                padding: 30px 25px;
                margin: 10px;
            }
            
            .logo {
                font-size: 2em;
            }
            
            .subtitle {
                font-size: 1em;
            }
        }

        .loading {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">Learnify</div>
        <div class="subtitle">Reset Your Password</div>
        
        <div class="info-text">
            <p>Enter your registered email address and we'll send you a verification code to reset your password.</p>
        </div>

        <form method="POST" id="otpForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-wrapper">
                    <input type="email" 
                           id="email"
                           name="email" 
                           placeholder="Enter your registered email" 
                           required>
                    <span class="email-icon">📧</span>
                </div>
            </div>
            
            <button type="submit" class="submit-btn" id="submitBtn">
                <span class="loading" id="loading"></span>
                <span id="btnText">Send Verification Code</span>
            </button>
        </form>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>

    <script>
        document.getElementById('otpForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const loading = document.getElementById('loading');
            const btnText = document.getElementById('btnText');
            
            btn.disabled = true;
            loading.style.display = 'inline-block';
            btnText.textContent = 'Sending...';
        });

        // Add some interactive effects
        const input = document.getElementById('email');
        input.addEventListener('input', function() {
            this.style.borderColor = this.value ? '#667eea' : '#e1e5e9';
        });
    </script>
</body>
</html>