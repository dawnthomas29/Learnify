<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Learnify</title>
            <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            line-height: 1.6;
            color: #1a202c;
            background: linear-gradient(135deg, #8b7cc8 0%, #7c6dd6 25%, #6b5ce8 50%, #5d4fd9 75%, #5048cc 100%);
            background-attachment: fixed;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .hero-section {
            text-align: center;
            padding: 120px 0 80px;
            color: white;
            position: relative;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-section h1 {
            font-size: 4.5rem;
            margin-bottom: 25px;
            font-weight: 800;
            background: linear-gradient(135deg, #ffffff, #f1f5f9, #fbbf24);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 4px 20px rgba(0,0,0,0.3);
            letter-spacing: -0.02em;
        }

        .hero-section p {
            font-size: 1.4rem;
            margin-bottom: 50px;
            opacity: 0.95;
            font-weight: 300;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-section {
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(20px) saturate(180%);
            border-radius: 28px;
            padding: 50px 40px;
            margin: 60px 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 40px;
            border: 1px solid rgba(255,255,255,0.25);
            box-shadow: 0 8px 32px rgba(139,92,246,0.15);
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.02), rgba(255,255,255,0.05));
            pointer-events: none;
        }

        .stat-card {
            text-align: center;
            color: white;
            position: relative;
            z-index: 1;
            padding: 20px;
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .stat-card:hover {
            transform: scale(1.05) translateY(-8px);
            background: rgba(255,255,255,0.1);
        }

        .stat-number {
            font-size: 3.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ddd6fe, #c4b5fd, #a78bfa);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 10px rgba(167,139,250,0.4);
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .stat-label {
            font-size: 1.2rem;
            margin-top: 12px;
            opacity: 0.92;
            font-weight: 500;
            letter-spacing: 0.025em;
        }

        .content-section {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            padding: 80px 60px;
            margin: 60px 0;
            box-shadow: 0 25px 50px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }

        .content-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(59,130,246,0.02), rgba(139,92,246,0.02));
            pointer-events: none;
        }

        .section-title {
            font-size: 3rem;
            color: #1e293b;
            margin-bottom: 40px;
            text-align: center;
            position: relative;
            font-weight: 700;
            letter-spacing: -0.025em;
            z-index: 1;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 5px;
            background: linear-gradient(135deg, #8b7cc8, #7c6dd6, #6b5ce8);
            border-radius: 3px;
            box-shadow: 0 2px 10px rgba(139,124,200,0.4);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 35px;
            margin-top: 60px;
        }

        .feature-card {
            padding: 40px 35px;
            border-radius: 24px;
            background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(248,250,252,0.9));
            border: 1px solid rgba(139,124,200,0.15);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(139,124,200,0.08), rgba(124,109,214,0.08));
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .feature-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 25px 50px rgba(139,124,200,0.2);
            border-color: rgba(139,124,200,0.3);
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            font-size: 3.5rem;
            margin-bottom: 25px;
            background: linear-gradient(135deg, #8b7cc8, #7c6dd6, #6b5ce8);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            position: relative;
            z-index: 1;
        }

        .feature-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 18px;
            color: #1e293b;
            position: relative;
            z-index: 1;
        }

        .feature-description {
            color: #475569;
            line-height: 1.8;
            font-weight: 400;
            position: relative;
            z-index: 1;
        }

        .mission-section {
            text-align: center;
            padding: 80px 50px;
            background: linear-gradient(135deg, #8b7cc8 0%, #7c6dd6 50%, #6b5ce8 100%);
            color: white;
            border-radius: 28px;
            margin: 60px 0;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .mission-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
            pointer-events: none;
        }

        .mission-text {
            font-size: 1.5rem;
            max-width: 900px;
            margin: 0 auto;
            line-height: 1.9;
            text-shadow: 0 2px 8px rgba(0,0,0,0.1);
            font-weight: 400;
            position: relative;
            z-index: 1;
        }

        .team-section {
            text-align: center;
            padding: 50px 0;
            position: relative;
            z-index: 1;
        }

        .team-description {
            font-size: 1.15rem;
            color: #475569;
            max-width: 700px;
            margin: 0 auto 50px;
            line-height: 1.8;
            font-weight: 400;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .value-card {
            padding: 35px 30px;
            background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(248,250,252,0.85));
            border-radius: 20px;
            border: 2px solid rgba(139,124,200,0.15);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .value-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(139,124,200,0.08), rgba(124,109,214,0.08));
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .value-card:hover {
            transform: translateY(-8px);
            border-color: rgba(139,124,200,0.4);
            box-shadow: 0 20px 40px rgba(139,124,200,0.15);
        }

        .value-card:hover::before {
            opacity: 1;
        }

        .value-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 18px;
            position: relative;
            z-index: 1;
        }

        .cta-section {
            text-align: center;
            padding: 80px 50px;
            background: linear-gradient(135deg, #8b7cc8 0%, #7c6dd6 50%, #6b5ce8 100%);
            color: white;
            border-radius: 28px;
            margin: 60px 0;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 70%, rgba(255,255,255,0.1), transparent 50%);
            pointer-events: none;
        }

        .cta-button {
            display: inline-block;
            padding: 18px 45px;
            background: rgba(255,255,255,0.98);
            color: #6b5ce8;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.15rem;
            margin-top: 25px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 8px 25px rgba(107,92,232,0.2);
            border: 2px solid rgba(255,255,255,0.3);
            position: relative;
            z-index: 1;
            backdrop-filter: blur(10px);
        }

        .cta-button:hover {
            transform: translateY(-4px) scale(1.05);
            box-shadow: 0 15px 35px rgba(107,92,232,0.25);
            background: rgba(255,255,255,1);
            border-color: rgba(255,255,255,0.5);
            color: #5d4fd9;
        }

        /* Enhanced Responsive Design */
        @media (max-width: 1024px) {
            .hero-section h1 {
                font-size: 3.5rem;
            }
            
            .content-section {
                padding: 60px 40px;
            }
            
            .features-grid {
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 25px;
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 80px 0 60px;
            }
            
            .hero-section h1 {
                font-size: 2.8rem;
            }
            
            .hero-section p {
                font-size: 1.2rem;
                padding: 0 20px;
            }
            
            .content-section {
                padding: 50px 30px;
                margin: 40px 0;
            }
            
            .section-title {
                font-size: 2.2rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
           
            
            .mission-section, .cta-section {
                padding: 60px 30px;
            }
        }

        @media (max-width: 480px) {
            .hero-section h1 {
                font-size: 2.2rem;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
            }
            
            .values-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 15px;
            }
        }

        /* Advanced Animations */
        .floating {
            animation: floating 6s ease-in-out infinite;
        }

        @keyframes floating {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .pulse {
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.9; }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .fade-in-up {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .fade-in-up.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Glassmorphism enhancements */
        .glass-effect {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(15px) saturate(200%);
            border: 1px solid rgba(255,255,255,0.125);
        }

        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }

        /* Selection styling */
        ::selection {
            background: rgba(59,130,246,0.2);
            color: #1e293b;
        }

        /* Focus states for accessibility */
        .cta-button:focus,
        .feature-card:focus {
            outline: 3px solid rgba(59,130,246,0.5);
            outline-offset: 2px;
        }

        /* Enhanced typography */
        .section-title {
            background: linear-gradient(135deg, #1e293b, #475569);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Loading animation for stats */
        

        @keyframes shimmer {
            0% { opacity: 0.3; width: 20px; }
            50% { opacity: 1; width: 50px; }
            100% { opacity: 0.3; width: 20px; }
        }
    </style>
</head>
<body>
<?php
require 'Databaseconnection.php';
// Count users
$userResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$userRow = mysqli_fetch_assoc($userResult);
$userCount = $userRow['total'];

// Count courses
$courseResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM courses");
$courseRow = mysqli_fetch_assoc($courseResult);
$courseCount = $courseRow['total'];

?>
    <div class="container">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1 class="pulse">About Learnify</h1>
            <p>Empowering learners worldwide with innovative education technology</p>
        </div>

        <!-- Statistics Section -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number" id="userCount"><?php echo $userCount; ?></div>
                <div class="stat-label">Active Learners</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="courseCount"><?php echo $courseCount; ?></div>
                <div class="stat-label">Quality Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">99%</div>
                <div class="stat-label">Satisfaction Rate</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Support Available</div>
            </div>
        </div>

        <!-- Mission Section -->
        <div class="mission-section">
            <h2 class="section-title" style="color: white; margin-bottom: 30px;">Our Mission</h2>
            <p class="mission-text">
                At Learnify, we believe that quality education should be accessible to everyone, everywhere. 
                We're dedicated to breaking down barriers to learning and creating opportunities for personal 
                and professional growth through innovative, engaging, and comprehensive online courses.
            </p>
        </div>

        <!-- About Content -->
        <div class="content-section">
            <h2 class="section-title">What We Do</h2>
            <p style="font-size: 1.1rem; color: #4a5568; text-align: center; max-width: 800px; margin: 0 auto; line-height: 1.8;">
                Learnify is a comprehensive online learning platform that connects passionate instructors with eager learners. 
                We offer courses across multiple streams and class levels, ensuring that there's something valuable for everyone, 
                regardless of their current skill level or learning objectives.
            </p>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3 class="feature-title">Diverse Course Catalog</h3>
                    <p class="feature-description">
                        From beginner to advanced levels, our courses span multiple disciplines and learning streams, 
                        ensuring comprehensive coverage of essential skills and knowledge areas.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">👨‍🏫</div>
                    <h3 class="feature-title">Expert Instructors</h3>
                    <p class="feature-description">
                        Learn from industry professionals and academic experts who bring real-world experience 
                        and deep knowledge to every lesson.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3 class="feature-title">Personalized Learning</h3>
                    <p class="feature-description">
                        Our platform adapts to your learning style and pace, providing personalized recommendations 
                        and progress tracking to optimize your educational journey.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🌐</div>
                    <h3 class="feature-title">Global Community</h3>
                    <p class="feature-description">
                        Join a vibrant community of learners from around the world, share experiences, 
                        and collaborate on projects that matter.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3 class="feature-title">Mobile Learning</h3>
                    <p class="feature-description">
                        Access your courses anytime, anywhere with our responsive design that works 
                        seamlessly across all devices.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🏆</div>
                    <h3 class="feature-title">Certified Achievements</h3>
                    <p class="feature-description">
                        Earn recognized certificates upon course completion to showcase your new skills 
                        and advance your career prospects.
                    </p>
                </div>
            </div>
        </div>

        <!-- Values Section -->
        <div class="content-section">
            <h2 class="section-title">Our Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <h3 class="value-title">🎓 Excellence in Education</h3>
                    <p>We maintain the highest standards in course quality, ensuring every learning experience is valuable and impactful.</p>
                </div>
                <div class="value-card">
                    <h3 class="value-title">🤝 Accessibility for All</h3>
                    <p>We believe education should be accessible regardless of background, location, or economic circumstances.</p>
                </div>
                <div class="value-card">
                    <h3 class="value-title">💡 Innovation & Technology</h3>
                    <p>We leverage cutting-edge technology to create engaging, interactive, and effective learning experiences.</p>
                </div>
                <div class="value-card">
                    <h3 class="value-title">🌱 Continuous Growth</h3>
                    <p>We foster a culture of lifelong learning, encouraging both students and instructors to continuously evolve.</p>
                </div>
            </div>
        </div>

        <!-- Team Section -->
        <div class="content-section">
            <h2 class="section-title">Our Team</h2>
            <div class="team-section">
                <p class="team-description">
                    Learnify is powered by a passionate team of educators, technologists, and innovators who are 
                    committed to transforming the way people learn. Our diverse backgrounds in education, technology, 
                    and user experience design enable us to create learning solutions that are both effective and enjoyable.
                </p>
                <p class="team-description">
                    From curriculum developers and instructional designers to software engineers and community managers, 
                    every team member shares our vision of making quality education accessible to learners worldwide.
                </p>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="cta-section">
            <h2 style="font-size: 2.2rem; margin-bottom: 20px;">Ready to Start Learning?</h2>
            <p style="font-size: 1.2rem; margin-bottom: 20px;">
                Join thousands of learners who have already transformed their careers and lives through Learnify.
            </p>
            <a href="courses-lists.php" class="cta-button">Explore Courses</a>
        </div>
    </div>

    <script>
    // Animate counters
    function animateCounter(elementId, targetValue, duration = 2000) {
        const element = document.getElementById(elementId);
        const startValue = 0;
        const increment = targetValue / (duration / 16);
        let currentValue = startValue;

        const timer = setInterval(() => {
            currentValue += increment;
            if (currentValue >= targetValue) {
                element.textContent = targetValue.toLocaleString();
                clearInterval(timer);
            } else {
                element.textContent = Math.floor(currentValue).toLocaleString();
            }
        }, 16);
    }

    // Start animations when page loads
    window.addEventListener('load', () => {
        // Use PHP values directly
        animateCounter('userCount', <?php echo $userCount; ?>);
        animateCounter('courseCount', <?php echo $courseCount; ?>);
    });

    // Add scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe all sections for scroll animations
    document.addEventListener('DOMContentLoaded', () => {
        const sections = document.querySelectorAll('.content-section, .stats-section, .mission-section, .cta-section');
        sections.forEach(section => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(20px)';
            section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(section);
        });
    });
</script>
</body>
</html>