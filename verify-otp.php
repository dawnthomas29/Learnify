<?php 
session_start(); 
require 'Databaseconnection.php';  

$email = $_SESSION['otp_email'] ?? '';  

if (!$email) {     
    die("Session expired. Please restart the process."); 
}  

if ($_SERVER["REQUEST_METHOD"] == "POST") {     
    $entered_otp = $_POST['otp'] ?? '';      
    
    $stmt = $conn->prepare("SELECT otp_code, otp_expiry FROM users WHERE email = ?");     
    $stmt->bind_param("s", $email);     
    $stmt->execute();     
    $result = $stmt->get_result();     
    $user = $result->fetch_assoc();      
    
    if (!$user) {         
        echo "Invalid request.";         
        exit;     
    }      
    
    $stored_otp = $user['otp_code'];     
    $otp_expiry = strtotime($user['otp_expiry']);     
    $now = time();      
    
    if ($stored_otp === $entered_otp && $now <= $otp_expiry) {         
        $_SESSION['reset_allowed'] = true;         
        header("Location: reset-password.php");         
        exit;     
    } else {         
        echo "Invalid or expired OTP.";     
    } 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Learnify</title>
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
            margin-bottom: 20px;
            font-weight: 400;
        }

        .email-info {
            background: rgba(102, 126, 234, 0.1);
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }

        .email-info p {
            color: #555;
            font-size: 0.95em;
            margin: 0;
        }

        .email-display {
            font-weight: 600;
            color: #667eea;
        }

        .form-group {
            margin-bottom: 30px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
            font-size: 1em;
            text-align: center;
        }

        .otp-input-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .otp-digit {
            width: 50px;
            height: 55px;
            font-size: 24px;
            font-weight: 600;
            text-align: center;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            outline: none;
            transition: all 0.3s ease;
            background: #fff;
            font-family: 'Courier New', monospace;
        }

        .otp-digit:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .otp-digit.filled {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .hidden-input {
            position: absolute;
            opacity: 0;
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
            margin-top: 20px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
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

        .submit-btn:hover:not(:disabled)::before {
            left: 100%;
        }

        .timer {
            background: rgba(255, 193, 7, 0.1);
            color: #856404;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            border-left: 4px solid #ffc107;
        }

        .resend-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .resend-text {
            color: #666;
            margin-bottom: 15px;
            font-size: 0.95em;
        }

        .resend-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .resend-link:hover {
            color: #764ba2;
            text-decoration: underline;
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

            .otp-digit {
                width: 45px;
                height: 50px;
                font-size: 20px;
            }

            .otp-input-container {
                gap: 8px;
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

        .success-icon {
            color: #28a745;
            font-size: 1.2em;
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">Learnify</div>
        <div class="subtitle">Verify Your Identity</div>
        
        <div class="email-info">
            <p>We've sent a 6-digit verification code to</p>
            <p class="email-display"><?php echo htmlspecialchars($email); ?></p>
        </div>

        <div class="timer" id="timer">
            ⏰ Code expires in: <span id="countdown">10:00</span>
        </div>

        <form method="POST" id="otpForm">
            <div class="form-group">
                <label>Enter Verification Code</label>
                
                <div class="otp-input-container" id="otpContainer">
                    <input type="text" class="otp-digit" maxlength="1" data-index="0">
                    <input type="text" class="otp-digit" maxlength="1" data-index="1">
                    <input type="text" class="otp-digit" maxlength="1" data-index="2">
                    <input type="text" class="otp-digit" maxlength="1" data-index="3">
                    <input type="text" class="otp-digit" maxlength="1" data-index="4">
                    <input type="text" class="otp-digit" maxlength="1" data-index="5">
                </div>
                
                <input type="text" name="otp" class="hidden-input" id="hiddenOtpInput" required>
            </div>
            
            <button type="submit" class="submit-btn" id="submitBtn" disabled>
                <span class="loading" id="loading"></span>
                <span id="btnText">Verify Code</span>
            </button>
        </form>

        <div class="resend-section">
            <p class="resend-text">Didn't receive the code?</p>
            <a href="forgot-password.php" class="resend-link">Send New Code</a>
        </div>

        <div class="back-link">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>

    <script>
        // OTP Input Handling
        const otpInputs = document.querySelectorAll('.otp-digit');
        const hiddenInput = document.getElementById('hiddenOtpInput');
        const submitBtn = document.getElementById('submitBtn');

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                const value = e.target.value;
                
                // Only allow numbers
                if (!/^\d$/.test(value)) {
                    e.target.value = '';
                    return;
                }

                // Add filled class
                if (value) {
                    e.target.classList.add('filled');
                } else {
                    e.target.classList.remove('filled');
                }

                // Move to next input
                if (value && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }

                // Update hidden input and check if complete
                updateHiddenInput();
            });

            input.addEventListener('keydown', (e) => {
                // Handle backspace
                if (e.key === 'Backspace' && !input.value && index > 0) {
                    otpInputs[index - 1].focus();
                    otpInputs[index - 1].value = '';
                    otpInputs[index - 1].classList.remove('filled');
                    updateHiddenInput();
                }

                // Handle arrow keys
                if (e.key === 'ArrowLeft' && index > 0) {
                    otpInputs[index - 1].focus();
                }
                if (e.key === 'ArrowRight' && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text');
                const digits = pastedData.replace(/\D/g, '').substring(0, 6);
                
                digits.split('').forEach((digit, i) => {
                    if (otpInputs[i]) {
                        otpInputs[i].value = digit;
                        otpInputs[i].classList.add('filled');
                    }
                });
                
                updateHiddenInput();
                
                // Focus the next empty input or the last one
                const nextEmptyIndex = digits.length < 6 ? digits.length : 5;
                otpInputs[nextEmptyIndex].focus();
            });
        });

        function updateHiddenInput() {
            const otpValue = Array.from(otpInputs).map(input => input.value).join('');
            hiddenInput.value = otpValue;
            
            // Enable/disable submit button
            if (otpValue.length === 6) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span class="success-icon">✓</span><span>Verify Code</span>';
            } else {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span id="btnText">Verify Code</span>';
            }
        }

        // Form submission
        document.getElementById('otpForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const loading = document.getElementById('loading');
            
            btn.disabled = true;
            btn.innerHTML = '<span class="loading" style="display: inline-block;"></span><span>Verifying...</span>';
        });

        // Countdown timer
        let timeLeft = 600; // 10 minutes in seconds
        const countdownElement = document.getElementById('countdown');
        const timerElement = document.getElementById('timer');

        function updateCountdown() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                timerElement.innerHTML = '⚠️ Verification code has expired';
                timerElement.style.background = 'rgba(220, 53, 69, 0.1)';
                timerElement.style.color = '#721c24';
                timerElement.style.borderLeftColor = '#dc3545';
                
                // Disable form
                otpInputs.forEach(input => input.disabled = true);
                submitBtn.disabled = true;
                submitBtn.textContent = 'Code Expired';
            } else {
                timeLeft--;
            }
        }

        // Update countdown every second
        setInterval(updateCountdown, 1000);
        updateCountdown(); // Initial call

        // Auto-focus first input
        otpInputs[0].focus();
    </script>
</body>
</html>