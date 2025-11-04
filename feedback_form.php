<?php
session_start();

// Assuming user is logged in and user_id is stored in session
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    die("Please log in first.");
}

$conn = new mysqli("localhost", "root", "", "learnify");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("
    SELECT u.name, u.profile_picture, r.role_name 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.role_id
    WHERE u.user_id = ?
");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($name, $profile_picture, $role);
$stmt->fetch();
$stmt->close();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $f_message = $conn->real_escape_string($_POST['f_message']);
    
    $stmt = $conn->prepare("INSERT INTO feedback (user_id, profile_picture, name, role, f_message) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $user_id, $profile_picture, $name, $role, $f_message);
    if ($stmt->execute()) {
        echo " ";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Feedback - Learnify</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.08'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.4;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .feedback-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 0px;
            box-shadow: 
                0 25px 50px -12px rgba(0, 0, 0, 0.25),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shine 4s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            50% { transform: translateX(100%) translateY(100%) rotate(45deg); }
            100% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
        }

        .feedback-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 36px;
            position: relative;
            z-index: 1;
        }

        .card-title {
            color: white;
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .card-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
            font-weight: 400;
            position: relative;
            z-index: 1;
        }

        .card-body {
            padding: 40px;
        }

        .user-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 32px;
        }

        .info-group {
            position: relative;
        }

        .info-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-icon {
            font-size: 16px;
        }

        .info-input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            background: #f9fafb;
            color: #6b7280;
            font-weight: 500;
            cursor: not-allowed;
        }

        .feedback-group {
            margin-bottom: 32px;
        }

        .feedback-label {
            display: block;
            font-weight: 700;
            color: #374151;
            margin-bottom: 12px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feedback-textarea {
            width: 100%;
            min-height: 140px;
            padding: 20px;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            font-size: 16px;
            background: white;
            resize: vertical;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: inherit;
            line-height: 1.6;
        }

        .feedback-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 
                0 0 0 4px rgba(102, 126, 234, 0.1),
                0 10px 25px -5px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .feedback-textarea::placeholder {
            color: #9ca3af;
            font-style: italic;
        }

        .submit-container {
            text-align: center;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 200px;
            justify-content: center;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 20px 40px -10px rgba(102, 126, 234, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        .btn-icon {
            font-size: 18px;
        }

        /* Success message styling */
        .success-message {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-weight: 600;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.3);
        }

        /* Character counter */
        .char-counter {
            text-align: right;
            font-size: 14px;
            color: #6b7280;
            margin-top: 8px;
            font-weight: 500;
        }

        /* Loading state */
        .loading {
            opacity: 0.8;
            pointer-events: none;
        }

        .loading .submit-btn {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
            cursor: not-allowed;
            transform: none;
        }
        .success-message-top {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    z-index: 9999;
    transform: translateY(-100%);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 5px 25px rgba(16, 185, 129, 0.3);
    backdrop-filter: blur(10px);
}

.success-message-top.show {
    transform: translateY(0);
}

.success-content-top {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    padding: 1.5rem 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.success-content-top .success-icon {
    font-size: 2rem;
    animation: pulse 1s ease-in-out;
}

.success-text h3 {
    font-size: 1.2rem;
    font-weight: 600;
    margin: 0 0 0.25rem 0;
}

.success-text p {
    font-size: 0.9rem;
    margin: 0;
    opacity: 0.9;
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

.success-message-top {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%) translateY(-100px);
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    z-index: 9999;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 8px 32px rgba(16, 185, 129, 0.25);
    border-radius: 50px;
    backdrop-filter: blur(10px);
    min-width: 300px;
    max-width: 400px;
}

.success-message-top.show {
    transform: translateX(-50%) translateY(0);
}

.success-content-top {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
}

.success-content-top .success-icon {
    font-size: 1.25rem;
    animation: pulse 1.2s ease-in-out;
    flex-shrink: 0;
}

.success-text {
    text-align: center;
}

.success-text h3 {
    font-size: 1rem;
    font-weight: 600;
    margin: 0 0 0.15rem 0;
    line-height: 1.2;
}

.success-text p {
    font-size: 0.8rem;
    margin: 0;
    opacity: 0.95;
    line-height: 1.3;
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.15);
    }
}

/* Mobile responsive */
@media (max-width: 768px) {
    .success-message-top {
        min-width: 280px;
        max-width: 90vw;
        top: 15px;
    }
    
    .success-content-top {
        padding: 0.875rem 1.25rem;
        gap: 0.5rem;
    }
    
    .success-content-top .success-icon {
        font-size: 1.1rem;
    }
    
    .success-text h3 {
        font-size: 0.9rem;
    }
    
    .success-text p {
        font-size: 0.75rem;
    }
}
        /* Responsive design */
        @media (max-width: 768px) {
            .container {
                margin: 0;
            }

            .feedback-card {
                border-radius: 20px;
                margin: 10px;
            }

            .card-header {
                padding: 24px 20px;
            }

            .card-body {
                padding: 24px 20px;
            }

            .user-info {
                grid-template-columns: 1fr;
                gap: 16px;
                margin-bottom: 24px;
            }

            .card-title {
                font-size: 28px;
            }

            .feedback-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
        }

        /* Animation on load */
        .feedback-card {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
            transform: translateY(30px);
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Focus ring for accessibility */
        .feedback-textarea:focus,
        .submit-btn:focus {
            outline: 2px solid #667eea;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="feedback-card">
            <div class="card-header">
                <div class="feedback-icon">💬</div>
                <h1 class="card-title">Share Your Feedback</h1>
                <p class="card-subtitle">Help us improve Learnify with your valuable insights</p>
            </div>

            <div class="card-body">
                <form method="POST" action="" id="feedbackForm">
                    <div class="user-info">
                        <div class="info-group">
                            <label class="info-label" for="name">
                                <span class="info-icon">👤</span>
                                Your Name
                            </label>
                            <input 
                                type="text" 
                                name="name" 
                                id="name"
                                class="info-input"
                                value="<?php echo htmlspecialchars($name); ?>" 
                                readonly
                            >
                        </div>

                        <div class="info-group">
                            <label class="info-label" for="role">
                                <span class="info-icon">🏷️</span>
                                Your Role
                            </label>
                            <input 
                                type="text" 
                                name="role" 
                                id="role"
                                class="info-input"
                                value="<?php echo htmlspecialchars($role); ?>" 
                                readonly
                            >
                        </div>
                    </div>

                    <div class="feedback-group">
                        <label class="feedback-label" for="f_message">
                            <span class="btn-icon">📝</span>
                            Your Feedback
                        </label>
                        <textarea 
                            name="f_message" 
                            id="f_message"
                            class="feedback-textarea" 
                            placeholder="Share your thoughts, suggestions, or experiences with Learnify. Your feedback helps us create a better learning environment for everyone..."
                            required
                            maxlength="1000"
                        ></textarea>
                        <div class="char-counter">
                            <span id="charCount">0</span>/1000 characters
                        </div>
                    </div>

                    <div class="submit-container">
                        <button type="submit" class="submit-btn">
                            <span class="btn-icon">🚀</span>
                            Submit Feedback
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Character counter
        const textarea = document.getElementById('f_message');
        const charCount = document.getElementById('charCount');
        const maxLength = 1000;

        textarea.addEventListener('input', function() {
            const currentLength = this.value.length;
            charCount.textContent = currentLength;
            
            // Change color based on character count
            if (currentLength > maxLength * 0.9) {
                charCount.style.color = '#ef4444';
            } else if (currentLength > maxLength * 0.7) {
                charCount.style.color = '#f59e0b';
            } else {
                charCount.style.color = '#6b7280';
            }
        });

        // Form submission handling
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            const form = this;
            const submitBtn = document.querySelector('.submit-btn');
            
            // Add loading state
            form.classList.add('loading');
            submitBtn.innerHTML = '<span class="btn-icon">⏳</span>Submitting...';
            
            // Prevent double submission
            submitBtn.disabled = true;
        });

        // Auto-resize textarea
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.max(140, this.scrollHeight) + 'px';
        });

        // Add focus effect to form elements
        document.querySelectorAll('.feedback-textarea').forEach(element => {
            element.addEventListener('focus', function() {
                this.closest('.feedback-group').style.transform = 'scale(1.01)';
            });
            
            element.addEventListener('blur', function() {
                this.closest('.feedback-group').style.transform = 'scale(1)';
            });
        });

        // Add event listener to the submit button
document.addEventListener('DOMContentLoaded', function() {
    const submitBtn = document.querySelector('.submit-btn');
    const form = submitBtn.closest('form');
    
    if (submitBtn && form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent default form submission temporarily
            
            // Show success message
            showSuccessMessage();
            
            // Optional: Submit form after showing message
            setTimeout(() => {
                form.submit();
            }, 2000);
        });
    }
});

function showSuccessMessage() {
    // Create success message element
    const successMessage = document.createElement('div');
    successMessage.className = 'success-message-top';
    successMessage.innerHTML = `
        <div class="success-content-top">
            <div class="success-icon">✅</div>
            <div class="success-text">
                <h3>Thank You!</h3>
                <p>Your feedback has been submitted successfully.</p>
            </div>
        </div>
    `;
    
    // Add to page
    document.body.appendChild(successMessage);
    
    // Trigger animation
    setTimeout(() => {
        successMessage.classList.add('show');
    }, 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        successMessage.classList.remove('show');
        setTimeout(() => {
            if (document.body.contains(successMessage)) {
                document.body.removeChild(successMessage);
            }
        }, 500);
    }, 3000);
}
    </script>
</body>
</html>