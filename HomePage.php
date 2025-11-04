<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learnify - Modern E-Learning Platform</title>
    <!-- Font Awesome -->
     <style>
        :root {
            --primary-color: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #818cf8;
            --secondary-color: #f59e0b;
            --accent-color: #10b981;
            --dark-bg: #0f172a;
            --card-bg: rgba(255, 255, 255, 0.08);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --text-light: #f8fafc;
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --shadow-soft: 0 10px 40px rgba(0, 0, 0, 0.1);
            --shadow-medium: 0 20px 60px rgba(0, 0, 0, 0.15);
            --shadow-strong: 0 30px 80px rgba(0, 0, 0, 0.2);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-primary);
            overflow-x: hidden;
        }

        /* Enhanced Header */
        header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.95);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        header.scrolled {
            background: rgba(15, 23, 42, 0.95);
            border-bottom: 1px solid rgba(99, 102, 241, 0.2);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .logo i {
            font-size: 2rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        header.scrolled .logo {
            color: var(--text-light);
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
            border-radius: 30px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 500;
            position: relative;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            transition: all 0.3s ease;
        }

        header.scrolled .nav-links a {
            color: var(--text-light);
        }

        .nav-links a:hover {
            background: var(--glass-bg);
            transform: translateY(-2px);
        }

        .nav-links a:last-child {
            background: var(--gradient-1);
            color: white;
            padding: 0.75rem 1.5rem;
            box-shadow: var(--shadow-soft);
        }

        .nav-links a:last-child:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        /* Enhanced Hero Section */
        .hero {
            position: relative;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }

        .video-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .video-background {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-fallback {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--gradient-1);
            display: none;
        }

        .video-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.4);
            z-index: 2;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            text-align: center;
            color: white;
            max-width: 800px;
            padding: 0 2rem;
        }

        .hero-content h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 800;
            margin-bottom: 1.5rem;
            line-height: 1.2;
            text-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: fadeInUp 1s ease-out;
        }

        .hero-content p {
            font-size: 1.25rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            animation: fadeInUp 1s ease-out 0.2s both;
        }

        .search-bar {
            display: flex;
            max-width: 500px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 0.5rem;
            box-shadow: var(--shadow-medium);
            animation: fadeInUp 1s ease-out 0.4s both;
        }

        .search-bar input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            color: white;
            padding: 1rem 1.5rem;
            font-size: 1rem;
            border-radius: 50px;
        }

        .search-bar input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .search-bar button {
            background: var(--gradient-2);
            border: none;
            border-radius: 20px;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-soft);
        }

        .search-bar button:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-medium);
        }

        .search-bar button i {
            color: white;
            font-size: 1.2rem;
        }

        /* Enhanced Courses Section */
        .courses {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            position: relative;
        }

        .courses::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 200px;
            background: linear-gradient(180deg, rgba(248, 250, 252, 0) 0%, rgba(248, 250, 252, 1) 100%);
            z-index: 1;
        }

        .courses-container {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .section-title {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-title h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            margin-bottom: 1rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-title p {
            font-size: 1.2rem;
            color: var(--text-secondary);
        }

        .course-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .course-card {
            background: white;
           
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            color: inherit;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
        }

        .course-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-strong);
        }

        .course-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            background-color: var(--primary-light);
            position: relative;
            overflow: hidden;
        }

        .course-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(99, 102, 241, 0.1), rgba(245, 158, 11, 0.1));
        }

        .course-info {
            padding: 2rem;
        }

        .course-info h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .course-info p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .price {
            font-size: 1.5rem;
            font-weight: 700;
            
            -webkit-background-clip: text;
           
            background-clip: text;
        }

        /* Enhanced Features Section */
        .features {
            padding: 6rem 2rem;
            background: var(--dark-bg);
            color: var(--text-light);
            position: relative;
            overflow: hidden;
        }

        .features::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(99, 102, 241, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(245, 158, 11, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 40% 80%, rgba(16, 185, 129, 0.1) 0%, transparent 50%);
        }

        .features .section-title {
            position: relative;
            z-index: 2;
        }

        .features .section-title h2 {
            color: var(--text-light);
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .features .section-title p {
            color: rgba(248, 250, 252, 0.7);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .feature-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            padding: 3rem 2rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(99, 102, 241, 0.3);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 2rem;
            background: var(--gradient-1);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            box-shadow: var(--shadow-medium);
        }

        .feature-card:nth-child(2) .feature-icon {
            background: var(--gradient-2);
        }

        .feature-card:nth-child(3) .feature-icon {
            background: var(--gradient-3);
        }

        .feature-card h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .feature-card p {
            color: rgba(248, 250, 252, 0.8);
            line-height: 1.6;
        }

        /* Enhanced Testimonials Section */
        .testimonials {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        }

        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .testimonial-card {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: var(--shadow-soft);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.5);
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: -10px;
            left: 20px;
            font-size: 4rem;
            color: var(--primary-color);
            opacity: 0.2;
            font-family: serif;
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-medium);
        }

        .testimonial-text {
            font-size: 1.1rem;
            line-height: 1.7;
            margin-bottom: 2rem;
            color: var(--text-primary);
            font-style: italic;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
            border: 3px solid var(--primary-color);
            box-shadow: var(--shadow-soft);
        }

        .author-info h4 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .author-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        /* Enhanced Footer */
        footer {
            background: var(--dark-bg);
            color: var(--text-light);
            padding: 4rem 2rem 2rem;
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }

        .footer-logo {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .footer-logo i {
            font-size: 2rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .footer-about p {
            color: rgba(248, 250, 252, 0.7);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-links a {
            width: 50px;
            height: 50px;
            background: var(--glass-bg);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .social-links a:hover {
            background: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: var(--shadow-soft);
        }

        .footer-links h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .footer-links ul {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 0.75rem;
        }

        .footer-links a {
            color: rgba(248, 250, 252, 0.7);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--primary-color);
        }

       

        .copyright {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: rgba(248, 250, 252, 0.6);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        /* Login Required Modal */
        .login-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            backdrop-filter: blur(5px);
        }

        .login-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 3rem;
            border-radius: 24px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: var(--shadow-strong);
        }

        .login-modal h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .login-modal p {
            color: var(--text-secondary);
            margin-bottom: 2rem;
        }

        .login-modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .login-modal button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .login-btn {
            background: var(--gradient-1);
            color: white;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-soft);
        }

        .cancel-btn {
            background: #e2e8f0;
            color: var(--text-primary);
        }

        .cancel-btn:hover {
            background: #cbd5e1;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .nav-links a {
                padding: 0.5rem;
                font-size: 0.9rem;
            }

            .hero-content {
                padding: 0 1rem;
            }

            .search-bar {
                flex-direction: column;
                gap: 0.5rem;
                background: rgba(255, 255, 255, 0.9);
                padding: 1rem;
            }

            .search-bar input {
                color: var(--text-primary);
            }

            .search-bar input::placeholder {
                color: var(--text-secondary);
            }

            .course-cards,
            .features-grid,
            .testimonial-grid {
                grid-template-columns: 1fr;
            }

            .footer-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .login-modal-content {
                padding: 2rem;
            }

            .login-modal-buttons {
                flex-direction: column;
            }
        }
    
        

        /* Additional animations for enhanced UX */
        .fade-in-up {
            animation: fadeInUp 0.8s ease-out both;
        }

        /* Floating elements animation */
        .feature-icon {
            animation: float 6s ease-in-out infinite;
        }

        .feature-card:nth-child(2) .feature-icon {
            animation-delay: 2s;
        }

        .feature-card:nth-child(3) .feature-icon {
            animation-delay: 4s;
        }

        /* Pulse animation for CTA buttons */
        .search-bar button,
        .nav-links a:last-child,
        .newsletter button {
            position: relative;
            overflow: hidden;
        }

        .search-bar button::before,
        .nav-links a:last-child::before,
        .newsletter button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .search-bar button:hover::before,
        .nav-links a:last-child:hover::before,
        .newsletter button:hover::before {
            left: 100%;
        }

        /* Parallax effect for hero section */
        .hero {
            background-attachment: fixed;
        }

        /* Login required course cards styling */
        .course-card-login-required {
            position: relative;
        }

        .course-card-login-required::after {
            content: '\f023';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(99, 102, 241, 0.9);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 0px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            box-shadow: var(--shadow-soft);
            z-index: 10;
        }

        /* Modal animations */
        .login-modal {
            animation: fadeIn 0.3s ease-out;
        }

        .login-modal-content {
            animation: slideInUp 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translate(-50%, -40%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        @media (max-width: 768px) {
            .hero {
                background-attachment: scroll;
            }
        }
    </style>
   <!-- <link rel="stylesheet" href="homepage.css">-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    
<body>
    <header>
        <div class="navbar">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                Learnify
            </div>
            <div class="nav-links">
                <a href="#" >Home</a>
                <a href="faq.php">FAQ</a>
                <a href="courses.php">Courses</a>
                <a href="Aboutpage.php">About</a>
                <a href="Login.php" id="login">Login</a>
            </div>
        </div>
    </header>
    
    <section class="hero">
        <!-- Video Container -->
        <div class="video-container">
            <video autoplay muted loop playsinline class="video-background">
                <source src="background_video.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
            </video>
            <div class="video-fallback"></div>
        </div>
        
        <!-- Video overlay for better text contrast -->
        <div class="video-overlay"></div>
        
        <!-- Hero content -->
        <div class="hero-content">
            <h1>Unlock Your Potential with Online Learning</h1> 
            
            <p>Access thousands of courses taught by industry experts</p>
              
        </div>
    </section>

    <section class="courses">
        <div class="courses-container">
            <div class="section-title">
                <h2>Check out Latest Courses</h2>
               
            </div>
            <div class="course-cards" >
                <?php
    require 'Databaseconnection.php'; // Adjust path if needed

    // Check if user is logged in
    
    $isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['student_id']) || isset($_SESSION['admin_id']);

    $result = $conn->query("SELECT course_id, course_name, description, price, image FROM courses ORDER BY created_at DESC LIMIT 3");

    if ($result && $result->num_rows > 0) {
        while ($course = $result->fetch_assoc()) {
            $imagePath = !empty($course['image']) ? 'uploads/' . $course['image'] : 'default.jpg';

            // Conditional link based on login status
            if ($isLoggedIn) {
                $linkUrl = 'course_details.php?course_id=' . htmlspecialchars($course['course_id']);
                $linkClass = 'course-card';
                $onClickAction = '';
            } else {
                $linkUrl = '#';
                $linkClass = 'course-card course-card-login-required';
                $onClickAction = 'onclick="showLoginModal(); return false;"';
            }

            echo '<a href="' . $linkUrl . '" class="' . $linkClass . '" ' . $onClickAction . '>';
            echo '<div class="course-image" style="background-image: url(\'' . $imagePath . '\');"></div>';
            echo '<div class="course-info">';
            echo '<h3>' . htmlspecialchars($course['course_name']) . '</h3>';
            echo '<p>' . htmlspecialchars(mb_strimwidth($course['description'], 0, 100, '...')) . '</p>';
            echo '<div class="price">₹' . number_format($course['price'], 2) . '</div>';
            echo '</div></a>';
        }
    } else {
        echo '<p>No courses found.</p>';
    }

    ?>
            </div>
        </div>
    </section>
    
    <section class="features">
        <div class="section-title">
            <h2>Why Choose Learnify?</h2>
            <p>We provide the best learning experience for students of all levels</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h3>Expert Instructors</h3>
                <p>Learn from industry professionals with years of practical experience in their fields.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <h3>Flexible Learning</h3>
                <p>Study at your own pace, anytime and anywhere with our mobile-friendly platform.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-certificate"></i>
                </div>
                <h3>Certification</h3>
                <p>Earn recognized certificates upon completion to boost your career prospects.</p>
            </div>
        </div>
    </section>
    

<section class="testimonials">
    <div class="section-title">
        <h2>What Our Students Say</h2>
        <p>Success stories from our learning community</p>
    </div>
    <div class="testimonial-grid">
        <?php
        $sql = "SELECT profile_picture, name, role, f_message FROM feedback ORDER BY created_at DESC  LIMIT 3";
        $result = $conn->query($sql);
        
        // Define base URL and directory - FIXED PATHS
        $base_url = "http://localhost/MiniProject_Learnify/";
        $document_root = $_SERVER['DOCUMENT_ROOT'] . '/MiniProject_Learnify/';
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Debug: Print the original path
                // echo "<!-- Debug: Original path: " . $row['profile_picture'] . " -->";
                
                $image_url = '';
                $image_found = false;
                
                if (!empty($row['profile_picture'])) {
                    // Remove any leading slashes or duplicate path parts
                    $clean_path = ltrim($row['profile_picture'], '/');
                    
                    // Try different path combinations
                    $possible_paths = [
                        $document_root . $clean_path,
                        $document_root . 'uploads/' . basename($clean_path),
                        __DIR__ . '/' . $clean_path,
                        __DIR__ . '/uploads/' . basename($clean_path)
                    ];
                    
                    foreach ($possible_paths as $path) {
                        if (file_exists($path)) {
                            // Convert absolute path back to URL
                            $relative_path = str_replace($document_root, '', $path);
                            $image_url = $base_url . $relative_path;
                            $image_found = true;
                            break;
                        }
                    }
                }
                
                // Fallback to default image if not found
                if (!$image_found) {
                    $default_path = $document_root . 'uploads/default_avatar.jpg';
                    if (file_exists($default_path)) {
                        $image_url = $base_url . 'uploads/default_avatar.jpg';
                    } else {
                        // Use a placeholder service or base64 image
                        $image_url = 'https://via.placeholder.com/80x80/cccccc/666666?text=User';
                    }
                }
                ?>
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        <?php echo htmlspecialchars($row['f_message']); ?>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar" style="background-image: url('<?php echo $image_url; ?>');"></div>
                        <div class="author-info">
                            <h4><?php echo htmlspecialchars($row['name']); ?></h4>
                            <p><?php echo htmlspecialchars($row['role']); ?></p>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo "<p>No feedback available yet.</p>";
        }
        
        $conn->close();
        ?>
    </div>
</section>


    
    <footer>
        <div class="footer-container">
            <div class="footer-about">
                <div class="footer-logo">
                    <i class="fas fa-graduation-cap"></i>
                    Learnify
                </div>
                <p>Empowering learners worldwide with accessible, high-quality education since 2025.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-links">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="#">Home</a></li>
                    <li><a href="courses.php">Courses</a></li>                  
                    <li><a href="AboutPage.php">About Us</a></li>
                    
                </ul>
            </div>
            <div class="footer-links">
                <h3>Support</h3>
                <ul>
                    <li><a href="faq.php">FAQ</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="privacy_policy.php">Privacy Policy</a></li>
                    <li><a href="terms_conditions.php">Terms of Service</a></li>
                   
                </ul>
            </div>

        </div>
        <div class="copyright">
            <p>&copy; 2025 Learnify. All rights reserved.</p>
        </div>
    </footer>

    <!-- Login Required Modal -->
    <div id="loginModal" class="login-modal">
        <div class="login-modal-content">
            <h3><i class="fas fa-lock" style="color: var(--primary-color); margin-right: 0.5rem;"></i>Login Required</h3>
            <p>You need to be logged in to access course content. Please login or create an account to continue.</p>
            <div class="login-modal-buttons">
                <button class="login-btn" onclick="redirectToLogin()">Go to Login</button>
                <button class="cancel-btn" onclick="closeLoginModal()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        // Header scroll effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            header.classList.toggle('scrolled', window.scrollY > 50);
        });

        // Animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const animateElements = document.querySelectorAll('.feature-card, .course-card, .testimonial-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = 1;
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            animateElements.forEach(element => {
                element.style.opacity = 0;
                element.style.transform = 'translateY(20px)';
                element.style.transition = 'all 0.6s ease';
                observer.observe(element);
            });
        });

        // Video fallback detection
        document.addEventListener('DOMContentLoaded', function() {
            const video = document.querySelector('.video-background');
            const fallback = document.querySelector('.video-fallback');
            
            // Check if video can play
            video.addEventListener('error', function() {
                video.style.display = 'none';
                fallback.style.display = 'block';
            });
            
            // Mobile detection (optional)
            if(/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
                video.style.display = 'none';
                fallback.style.display = 'block';
            }
        });

        // Enhanced scroll animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                }
            });
        }, observerOptions);

        // Observe all sections for animation
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('section');
            sections.forEach(section => observer.observe(section));
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add loading animation for course cards
        document.addEventListener('DOMContentLoaded', function() {
            const courseCards = document.querySelectorAll('.course-card');
            courseCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('fade-in-up');
            });
        });

        // Login Modal Functions
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'block';
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        function closeLoginModal() {
            document.getElementById('loginModal').style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }

        function redirectToLogin() {
            window.location.href = 'Register.php';
        }

        // Close modal when clicking outside of it
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('loginModal');
            if (event.target === modal) {
                closeLoginModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeLoginModal();
            }
        });

        // Prevent default course card click behavior for non-logged-in users
        document.addEventListener('DOMContentLoaded', function() {
            const loginRequiredCards = document.querySelectorAll('.course-card-login-required');
            loginRequiredCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    e.preventDefault();
                    showLoginModal();
                });
            });
        });
    </script>

</body>
</html>