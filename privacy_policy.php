<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - Learnify</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            line-height: 1.6;
            color: #333;
        }

        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            z-index: 1000;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .navbar-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .back-btn {
            padding: 0.5rem 1.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .hero {
            padding: 8rem 2rem 4rem;
            text-align: center;
            color: white;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: fadeInUp 1s ease;
        }

        .hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 2rem;
            animation: fadeInUp 1s ease 0.2s both;
        }

        .last-updated {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.9rem;
            animation: fadeInUp 1s ease 0.4s both;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 2rem 4rem;
        }

        .table-of-contents {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            animation: slideUp 0.8s ease;
        }

        .toc-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .toc-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 0.8rem;
            list-style: none;
        }

        .toc-item a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 12px;
            text-decoration: none;
            color: #4a5568;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .toc-item a:hover {
            background: rgba(102, 126, 234, 0.2);
            transform: translateX(5px);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .content-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            animation: slideUp 0.8s ease;
            transition: all 0.3s ease;
        }

        .content-section:hover {
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .section-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2d3748;
        }

        .section-content p {
            margin-bottom: 1rem;
            color: #4a5568;
            font-size: 1rem;
        }

        .section-content ul {
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .section-content li {
            margin-bottom: 0.5rem;
            color: #4a5568;
        }

        .highlight {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600;
        }

        .contact-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            margin-top: 3rem;
            animation: slideUp 0.8s ease;
        }

        .contact-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .contact-email {
            font-size: 1.1rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.8rem 2rem;
            border-radius: 50px;
            display: inline-block;
            margin-top: 1rem;
            transition: all 0.3s ease;
        }

        .contact-email:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .floating-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .floating-circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 6s ease-in-out infinite;
        }

        .circle-1 { width: 100px; height: 100px; top: 20%; left: 10%; animation-delay: 0s; }
        .circle-2 { width: 150px; height: 150px; top: 60%; right: 10%; animation-delay: 2s; }
        .circle-3 { width: 80px; height: 80px; bottom: 20%; left: 20%; animation-delay: 4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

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

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .hero h1 { font-size: 2.5rem; }
            .container { padding: 0 1rem 2rem; }
            .content-section { padding: 1.5rem; }
            .toc-list { grid-template-columns: 1fr; }
            .navbar-content { padding: 0 1rem; }
        }

        .scroll-indicator {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            z-index: 1001;
        }

        .scroll-progress {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            width: 0%;
            transition: width 0.1s ease;
        }
    </style>
</head>
<body>
    <div class="scroll-indicator">
        <div class="scroll-progress" id="scrollProgress"></div>
    </div>

    <div class="floating-elements">
        <div class="floating-circle circle-1"></div>
        <div class="floating-circle circle-2"></div>
        <div class="floating-circle circle-3"></div>
    </div>

    <nav class="navbar">
        <div class="navbar-content">
            <div class="logo">🎓 Learnify</div>
            
        </div>
    </nav>

    <section class="hero">
        <h1>Privacy Policy</h1>
        <p>Your privacy matters to us. Learn how we collect, use, and protect your personal information.</p>
        <div class="last-updated">📅 Last Updated: September 2025</div>
    </section>

    <div class="container">
        <div class="table-of-contents">
            <div class="toc-title">📋 Quick Navigation</div>
            <ul class="toc-list">
                <li class="toc-item"><a href="#section1">🔍 Information We Collect</a></li>
                <li class="toc-item"><a href="#section2">⚙️ How We Use Your Information</a></li>
                <li class="toc-item"><a href="#section3">🔒 Data Protection</a></li>
                <li class="toc-item"><a href="#section4">🤝 Sharing of Information</a></li>
                <li class="toc-item"><a href="#section5">⚖️ Your Rights</a></li>
                <li class="toc-item"><a href="#section6">🍪 Cookies & Tracking</a></li>
            </ul>
        </div>

        <section class="content-section" id="section1">
            <div class="section-header">
                <div class="section-icon">1</div>
                <h2 class="section-title">Information We Collect</h2>
            </div>
            <div class="section-content">
                <p>Learnify collects various types of information to provide you with the best educational experience:</p>
                <ul>
                    <li><span class="highlight">Personal Information:</span> Name, email address, profile information, and contact details when you create an account</li>
                    <li><span class="highlight">Payment Information:</span> Billing details and payment method information when you purchase courses</li>
                    <li><span class="highlight">Usage Data:</span> Login activity, course progress, exam results, and platform interactions</li>
                    <li><span class="highlight">Technical Information:</span> IP address, browser type, device information, and cookies</li>
                </ul>
            </div>
        </section>

        <section class="content-section" id="section2">
            <div class="section-header">
                <div class="section-icon">2</div>
                <h2 class="section-title">How We Use Your Information</h2>
            </div>
            <div class="section-content">
                <p>Your information helps us deliver exceptional educational services:</p>
                <ul>
                    <li>Provide and maintain our educational platform</li>
                    <li>Process payments and manage your account</li>
                    <li>Send course updates, notifications, and important announcements</li>
                    <li>Improve our platform based on usage patterns and feedback</li>
                    <li>Ensure security and prevent fraudulent activities</li>
                    <li>Provide customer support and respond to inquiries</li>
                </ul>
            </div>
        </section>

        <section class="content-section" id="section3">
            <div class="section-header">
                <div class="section-icon">3</div>
                <h2 class="section-title">Data Protection</h2>
            </div>
            <div class="section-content">
                <p>We implement industry-standard security measures to protect your data:</p>
                <ul>
                    <li><span class="highlight">Encryption:</span> All data transmission is protected using SSL/TLS encryption</li>
                    <li><span class="highlight">Secure Storage:</span> Your data is stored on secure servers with restricted access</li>
                    <li><span class="highlight">Access Controls:</span> Only authorized personnel can access your personal information</li>
                    <li><span class="highlight">Regular Audits:</span> We conduct regular security assessments and updates</li>
                </ul>
                <p><strong>Important:</strong> While we use robust security measures, no online transmission method is 100% secure. Please keep your login credentials safe and report any suspicious activity immediately.</p>
            </div>
        </section>

        <section class="content-section" id="section4">
            <div class="section-header">
                <div class="section-icon">4</div>
                <h2 class="section-title">Sharing of Information</h2>
            </div>
            <div class="section-content">
                <p>We respect your privacy and <span class="highlight">never sell or rent your personal data</span>. Information may only be shared in these limited circumstances:</p>
                <ul>
                    <li><span class="highlight">Service Providers:</span> Trusted payment processors and educational service providers (e.g., Jitsi Meet for live classes)</li>
                    <li><span class="highlight">Legal Compliance:</span> When required by law, court order, or government regulation</li>
                    <li><span class="highlight">Business Transfer:</span> In the event of a merger, acquisition, or sale of assets (with prior notice)</li>
                    <li><span class="highlight">Safety:</span> To protect the rights, property, or safety of Learnify, our users, or others</li>
                </ul>
            </div>
        </section>

        <section class="content-section" id="section5">
            <div class="section-header">
                <div class="section-icon">5</div>
                <h2 class="section-title">Your Rights</h2>
            </div>
            <div class="section-content">
                <p>You have important rights regarding your personal data:</p>
                <ul>
                    <li><span class="highlight">Access:</span> Request a copy of your personal data</li>
                    <li><span class="highlight">Correction:</span> Update or correct inaccurate information</li>
                    <li><span class="highlight">Deletion:</span> Request deletion of your personal data</li>
                    <li><span class="highlight">Portability:</span> Export your data in a common format</li>
                    <li><span class="highlight">Opt-out:</span> Unsubscribe from marketing communications</li>
                </ul>
                <p>To exercise any of these rights, please contact our support team. We'll respond within 30 days.</p>
            </div>
        </section>

        <section class="content-section" id="section6">
            <div class="section-header">
                <div class="section-icon">6</div>
                <h2 class="section-title">Cookies & Tracking</h2>
            </div>
            <div class="section-content">
                <p>We use cookies and similar technologies to enhance your experience:</p>
                <ul>
                    <li><span class="highlight">Essential Cookies:</span> Required for basic platform functionality</li>
                    <li><span class="highlight">Analytics Cookies:</span> Help us understand how you use our platform</li>
                    <li><span class="highlight">Preference Cookies:</span> Remember your settings and preferences</li>
                </ul>
                <p>You can manage cookie preferences through your browser settings. Note that disabling certain cookies may affect platform functionality.</p>
            </div>
        </section>

        <div class="contact-card">
            <h3>Questions About Your Privacy?</h3>
            <p>Our dedicated privacy team is here to help with any concerns or questions you may have about how we handle your personal information.</p>
            <div class="contact-email">📧 support@learnify.com</div>
        </div>
    </div>

    <script>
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

        // Scroll progress indicator
        window.addEventListener('scroll', () => {
            const scrollProgress = document.getElementById('scrollProgress');
            const scrollPercent = (window.scrollY / (document.body.scrollHeight - window.innerHeight)) * 100;
            scrollProgress.style.width = Math.min(scrollPercent, 100) + '%';
        });

        // Intersection Observer for animations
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

        document.querySelectorAll('.content-section').forEach(section => {
            observer.observe(section);
        });

        // Navbar background on scroll
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 100) {
                navbar.style.background = 'rgba(255, 255, 255, 0.98)';
                navbar.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
            } else {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.boxShadow = 'none';
            }
        });
    </script>
</body>
</html>