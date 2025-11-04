<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Terms & Conditions - Learnify</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
      line-height: 1.7;
      color: #333;
      padding-top: 140px; /* Account for fixed header height */
    }

    /* Header */
    .header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
      padding: 25px 0;
      text-align: center;
      color: white;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    }

    .header-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }

    .header h1 {
      font-size: 2.8rem;
      font-weight: 700;
      margin-bottom: 10px;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }

    .header p {
      font-size: 1.2rem;
      opacity: 0.9;
      font-weight: 300;
    }

    .header .icon {
      font-size: 3rem;
      margin-bottom: 15px;
      opacity: 0.8;
    }

    /* Navigation Breadcrumb */
    .breadcrumb {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      padding: 15px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      position: fixed;
      top: 140px; /* Position below fixed header */
      left: 0;
      right: 0;
      z-index: 999;
    }

    .breadcrumb-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: flex;
      align-items: center;
      gap: 10px;
      color: white;
      font-size: 14px;
    }

    .breadcrumb a {
      color: white;
      text-decoration: none;
      opacity: 0.8;
      transition: opacity 0.3s ease;
    }

    .breadcrumb a:hover {
      opacity: 1;
    }

    /* Main Container */
    .container {
      max-width: 1000px;
      margin: 80px auto 40px auto; /* Top margin accounts for fixed breadcrumb */
      padding: 0 20px;
    }

    /* Last Updated Notice */
    .last-updated {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 15px;
      padding: 20px;
      margin-bottom: 30px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
      border-left: 4px solid #667eea;
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .last-updated-icon {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      width: 50px;
      height: 50px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .last-updated-content h3 {
      color: #2c3e50;
      margin-bottom: 5px;
      font-size: 16px;
    }

    .last-updated-content p {
      color: #7f8c8d;
      margin: 0;
      font-size: 14px;
    }

    /* Table of Contents */
    .table-of-contents {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .toc-header {
      display: flex;
      align-items: center;
      gap: 15px;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid rgba(102, 126, 234, 0.2);
    }

    .toc-icon {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      width: 45px;
      height: 45px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }

    .toc-title {
      color: #2c3e50;
      font-size: 20px;
      font-weight: 600;
      margin: 0;
    }

    .toc-list {
      list-style: none;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 12px;
    }

    .toc-item {
      padding: 12px 20px;
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.05));
      border-radius: 10px;
      transition: all 0.3s ease;
      cursor: pointer;
      border: 1px solid rgba(102, 126, 234, 0.2);
    }

    .toc-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
      border-color: #667eea;
    }

    .toc-item a {
      text-decoration: none;
      color: #2c3e50;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .toc-item a:hover {
      color: #667eea;
    }

    .toc-number {
      background: #667eea;
      color: white;
      width: 25px;
      height: 25px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: bold;
      flex-shrink: 0;
    }

    /* Terms Sections */
    .terms-section {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(15px);
      border-radius: 20px;
      padding: 35px;
      margin-bottom: 25px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.3);
      transition: all 0.3s ease;
      scroll-margin-top: 200px; /* Account for fixed header + breadcrumb */
    }

    .terms-section:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
    }

    .section-header {
      display: flex;
      align-items: center;
      gap: 20px;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid rgba(102, 126, 234, 0.2);
      position: relative;
    }

    .section-header::after {
      content: '';
      position: absolute;
      bottom: -2px;
      left: 0;
      width: 80px;
      height: 2px;
      background: linear-gradient(to right, #667eea, #764ba2);
    }

    .section-icon {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      width: 55px;
      height: 55px;
      border-radius: 15px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      flex-shrink: 0;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .section-title {
      color: #2c3e50;
      font-size: 24px;
      font-weight: 700;
      margin: 0;
      flex: 1;
    }

    .section-content {
      color: #4a5568;
      font-size: 16px;
      line-height: 1.8;
    }

    .section-content p {
      margin-bottom: 18px;
    }

    .section-content p:last-child {
      margin-bottom: 0;
    }

    /* Important Notices */
    .important-notice {
      background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.05));
      border: 1px solid rgba(231, 76, 60, 0.3);
      border-radius: 12px;
      padding: 20px;
      margin: 20px 0;
      position: relative;
      overflow: hidden;
    }

    .important-notice::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(to right, #e74c3c, #c0392b);
    }

    .important-notice .notice-icon {
      color: #e74c3c;
      font-size: 18px;
      margin-right: 10px;
    }

    .important-notice p {
      margin: 0;
      color: #2c3e50;
      font-weight: 500;
    }

    /* Highlight Boxes */
    .highlight-box {
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
      border: 1px solid rgba(102, 126, 234, 0.3);
      border-radius: 12px;
      padding: 20px;
      margin: 20px 0;
      position: relative;
      overflow: hidden;
    }

    .highlight-box::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(to right, #667eea, #764ba2);
    }

    .highlight-box .highlight-icon {
      color: #667eea;
      font-size: 18px;
      margin-right: 10px;
    }

    /* Footer */
    .footer {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(15px);
      color: white;
      text-align: center;
      padding: 40px 20px;
      margin-top: 60px;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
    }

    .footer-content {
      max-width: 1000px;
      margin: 0 auto;
    }

    .footer h3 {
      margin-bottom: 15px;
      font-size: 20px;
    }

    .footer p {
      margin-bottom: 20px;
      opacity: 0.9;
    }

    .footer-links {
      display: flex;
      justify-content: center;
      gap: 30px;
      flex-wrap: wrap;
    }

    .footer-links a {
      color: white;
      text-decoration: none;
      padding: 10px 20px;
      border-radius: 25px;
      background: rgba(255, 255, 255, 0.1);
      transition: all 0.3s ease;
      font-size: 14px;
    }

    .footer-links a:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: translateY(-2px);
    }

    /* Back to Top Button */
    .back-to-top {
      position: fixed;
      bottom: 30px;
      right: 30px;
      width: 55px;
      height: 55px;
      background: linear-gradient(135deg, #667eea, #764ba2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-decoration: none;
      box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
      transition: all 0.3s ease;
      opacity: 0;
      transform: translateY(20px);
      z-index: 1000;
    }

    .back-to-top.show {
      opacity: 1;
      transform: translateY(0);
    }

    .back-to-top:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.5);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .header h1 {
        font-size: 2.2rem;
      }

      .header .icon {
        font-size: 2.5rem;
      }

      .container {
        padding: 0 15px;
      }

      .terms-section {
        padding: 25px;
      }

      .section-header {
        flex-direction: column;
        text-align: center;
        gap: 15px;
      }

      .section-title {
        font-size: 20px;
      }

      .toc-list {
        grid-template-columns: 1fr;
      }

      .footer-links {
        flex-direction: column;
        gap: 15px;
      }

      .breadcrumb-content {
        flex-wrap: wrap;
      }
    }

    /* Scroll Animation */
    .fade-in {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.8s ease;
    }

    .fade-in.visible {
      opacity: 1;
      transform: translateY(0);
    }

    /* Print Styles */
    @media print {
      body {
        background: white;
      }
      
      .header, .breadcrumb, .back-to-top, .footer {
        display: none;
      }
      
      .terms-section {
        background: white;
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
      }
    }
  </style>
</head>
<body>
  <!-- Header -->
  <header class="header">
    <div class="header-content">
     
      <h1>Terms & Conditions</h1>
      <p>Please read these terms carefully before using Learnify</p>
    </div>
  </header>

  

  <!-- Main Container -->
  <div class="container">
    <!-- Last Updated Notice -->
    <div class="last-updated fade-in">
      <div class="last-updated-icon">
        <i class="fas fa-calendar-alt"></i>
      </div>
      <div class="last-updated-content">
        <h3>Last Updated</h3>
        <p>September 18, 2025 - Latest version with enhanced user protections</p>
      </div>
    </div>

    <!-- Table of Contents -->
    <div class="table-of-contents fade-in">
      <div class="toc-header">
        <div class="toc-icon">
          <i class="fas fa-list"></i>
        </div>
        <h2 class="toc-title">Table of Contents</h2>
      </div>
      <ul class="toc-list">
        <li class="toc-item">
          <a href="#acceptance">
            <span class="toc-number">1</span>
            Acceptance of Terms
          </a>
        </li>
        <li class="toc-item">
          <a href="#accounts">
            <span class="toc-number">2</span>
            User Accounts & Security
          </a>
        </li>
        <li class="toc-item">
          <a href="#payments">
            <span class="toc-number">3</span>
            Course Enrollment & Payments
          </a>
        </li>
        <li class="toc-item">
          <a href="#teachers">
            <span class="toc-number">4</span>
            Teacher Responsibilities
          </a>
        </li>
        <li class="toc-item">
          <a href="#students">
            <span class="toc-number">5</span>
            Student Responsibilities
          </a>
        </li>
        <li class="toc-item">
          <a href="#liability">
            <span class="toc-number">6</span>
            Limitation of Liability
          </a>
        </li>
        <li class="toc-item">
          <a href="#modifications">
            <span class="toc-number">7</span>
            Terms Modifications
          </a>
        </li>
        <li class="toc-item">
          <a href="#contact">
            <span class="toc-number">8</span>
            Contact Information
          </a>
        </li>
      </ul>
    </div>

    <!-- Terms Sections -->
    <section class="terms-section fade-in" id="acceptance">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-handshake"></i>
        </div>
        <h2 class="section-title">1. Acceptance of Terms</h2>
      </div>
      <div class="section-content">
        <p>By accessing and using the Learnify platform ("Service"), you accept and agree to be bound by the terms and provision of this agreement.</p>
        <div class="important-notice">
          <p><i class="fas fa-exclamation-triangle notice-icon"></i><strong>Important:</strong> If you do not agree to abide by the above, please do not use this service.</p>
        </div>
        <p>These terms apply to all visitors, users, and others who access or use the service, including students, teachers, and administrators.</p>
      </div>
    </section>

    <section class="terms-section fade-in" id="accounts">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-user-shield"></i>
        </div>
        <h2 class="section-title">2. User Accounts & Security</h2>
      </div>
      <div class="section-content">
        <p>When creating an account with us, you must provide information that is accurate, complete, and current at all times. You are responsible for safeguarding the password and all activities under your account.</p>
        <div class="highlight-box">
          <p><i class="fas fa-shield-alt highlight-icon"></i><strong>Security Measures:</strong> We implement industry-standard security measures to protect your personal information and account data.</p>
        </div>
        <p>You agree to:</p>
        <p>• Maintain the confidentiality of your login credentials<br>
        • Notify us immediately of any unauthorized use of your account<br>
        • Ensure all registration information is accurate and up-to-date<br>
        • Use a strong, unique password for your account</p>
      </div>
    </section>

    <section class="terms-section fade-in" id="payments">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-credit-card"></i>
        </div>
        <h2 class="section-title">3. Course Enrollment & Payments</h2>
      </div>
      <div class="section-content">
        <p>All payments are processed securely through our trusted payment partner, Razorpay. We support multiple payment methods including UPI, credit/debit cards, and net banking.</p>
        <div class="important-notice">
          <p><i class="fas fa-info-circle notice-icon"></i><strong>Refund Policy:</strong> Course fees are generally non-refundable unless otherwise specified in the course description or required by applicable law.</p>
        </div>
        <p>By enrolling in a course, you agree to:</p>
        <p>• Pay all applicable fees and charges<br>
        • Understand that course access is granted immediately upon successful payment<br>
        • Accept that refunds are subject to our refund policy<br>
        • Acknowledge that prices may change without notice</p>
      </div>
    </section>

    <section class="terms-section fade-in" id="teachers">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <h2 class="section-title">4. Teacher Responsibilities</h2>
      </div>
      <div class="section-content">
        <p>Teachers and content creators on our platform must adhere to high standards of educational quality and ethical conduct.</p>
        <div class="highlight-box">
          <p><i class="fas fa-graduation-cap highlight-icon"></i><strong>Quality Assurance:</strong> All course content is subject to review to ensure educational standards are met.</p>
        </div>
        <p>Teachers must:</p>
        <p>• Upload only original content or content they have proper rights to use<br>
        • Ensure all material aligns with educational standards and learning objectives<br>
        • Maintain professional conduct in all interactions with students<br>
        • Respond to student queries in a timely and helpful manner<br>
        • Keep course content updated and relevant</p>
        <div class="important-notice">
          <p><i class="fas fa-ban notice-icon"></i><strong>Prohibited:</strong> Any form of plagiarism, inappropriate content, or misuse of the platform is strictly forbidden and may result in account termination.</p>
        </div>
      </div>
    </section>

    <section class="terms-section fade-in" id="students">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-user-graduate"></i>
        </div>
        <h2 class="section-title">5. Student Responsibilities</h2>
      </div>
      <div class="section-content">
        <p>Students are expected to use the platform responsibly and respectfully to create a positive learning environment for all users.</p>
        <p>Students must:</p>
        <p>• Respect classroom guidelines and community standards<br>
        • Use course materials exclusively for personal educational purposes<br>
        • Maintain respectful communication with teachers and fellow students<br>
        • Not share login credentials or course content with unauthorized parties<br>
        • Submit original work for assignments and assessments</p>
        <div class="important-notice">
          <p><i class="fas fa-exclamation-triangle notice-icon"></i><strong>Academic Integrity:</strong> Any form of cheating, plagiarism, or academic dishonesty will result in disciplinary action.</p>
        </div>
      </div>
    </section>

    <section class="terms-section fade-in" id="liability">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-balance-scale"></i>
        </div>
        <h2 class="section-title">6. Limitation of Liability</h2>
      </div>
      <div class="section-content">
        <p>Learnify provides educational services on an "as is" basis. While we strive to maintain high-quality service, we cannot guarantee uninterrupted access.</p>
        <div class="highlight-box">
          <p><i class="fas fa-info-circle highlight-icon"></i><strong>Service Availability:</strong> We aim for 99.9% uptime but cannot be held liable for temporary service interruptions.</p>
        </div>
        <p>We are not liable for:</p>
        <p>• Indirect, incidental, or consequential damages<br>
        • Service disruptions due to internet outages or third-party services<br>
        • Losses resulting from account misuse or security breaches<br>
        • Technical issues beyond our reasonable control</p>
      </div>
    </section>

    <section class="terms-section fade-in" id="modifications">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-edit"></i>
        </div>
        <h2 class="section-title">7. Terms Modifications</h2>
      </div>
      <div class="section-content">
        <p>We reserve the right to modify or replace these terms at any time. If a revision is material, we will try to provide at least 30 days notice prior to any new terms taking effect.</p>
        <div class="important-notice">
          <p><i class="fas fa-bell notice-icon"></i><strong>Notification:</strong> Important changes will be communicated via email and platform notifications.</p>
        </div>
        <p>By continuing to access or use our service after those revisions become effective, you agree to be bound by the revised terms.</p>
      </div>
    </section>

    <section class="terms-section fade-in" id="contact">
      <div class="section-header">
        <div class="section-icon">
          <i class="fas fa-phone"></i>
        </div>
        <h2 class="section-title">8. Contact Information</h2>
      </div>
      <div class="section-content">
        <p>If you have any questions about these Terms & Conditions, please don't hesitate to contact us through any of the following methods:</p>
        <div class="highlight-box">
          <p><i class="fas fa-envelope highlight-icon"></i><strong>Email:</strong> benoythomas31@gmail.com</p>
          <p><i class="fas fa-phone highlight-icon"></i><strong>Phone:</strong> +91 9207661820 </p>
          <p><i class="fas fa-map-marker-alt highlight-icon"></i><strong>Address:</strong> Learnify Legal Department, Tech Park, Bangalore, India</p>
        </div>
        <p>Our legal team typically responds to inquiries within 2-3 business days. For urgent matters, please call our support line.</p>
      </div>
    </section>
  </div>

  <!-- Footer -->
  <footer class="footer">
    <div class="footer-content">
      <h3>Need Help Understanding These Terms?</h3>
      <p>Our support team is here to help clarify any questions you may have.</p>
      <div class="footer-links">
        <a href="contact.php"><i class="fas fa-envelope"></i> Contact Support</a>
        <a href="faq.php"><i class="fas fa-question-circle"></i> FAQ</a>
        <a href="privacy_policy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a>
        <a href="HomePage.php"><i class="fas fa-home"></i> Back to Home</a>
      </div>
    </div>
  </footer>

  <!-- Back to Top Button -->
  <a href="#" class="back-to-top" id="backToTop">
    <i class="fas fa-arrow-up"></i>
  </a>

  <script>
    // Smooth scrolling for anchor links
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

    // Back to top functionality
    const backToTop = document.getElementById('backToTop');
    
    window.addEventListener('scroll', () => {
      if (window.pageYOffset > 300) {
        backToTop.classList.add('show');
      } else {
        backToTop.classList.remove('show');
      }
    });
    
    backToTop.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });

    // Scroll animations
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, observerOptions);

    // Observe all fade-in elements
    document.querySelectorAll('.fade-in').forEach(el => {
      observer.observe(el);
    });

    // Add loading animation
    window.addEventListener('load', () => {
      document.body.style.opacity = '1';
    });

    // Print functionality
    document.addEventListener('keydown', (e) => {
      if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.print();
      }
    });

    // Highlight current section in TOC
    window.addEventListener('scroll', () => {
      const sections = document.querySelectorAll('.terms-section');
      const tocItems = document.querySelectorAll('.toc-item a');
      
      let currentSection = '';
      sections.forEach(section => {
        const sectionTop = section.offsetTop - 150;
        if (window.pageYOffset >= sectionTop) {
          currentSection = section.getAttribute('id');
        }
      });
      
      tocItems.forEach(item => {
        item.parentElement.classList.remove('active');
        if (item.getAttribute('href') === `#${currentSection}`) {
          item.parentElement.classList.add('active');
        }
      });
    });

    // Add active state styling for TOC
    const style = document.createElement('style');
    style.textContent = `
      .toc-item.active {
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.2), rgba(118, 75, 162, 0.15));
        border-color: #667eea;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
      }
      
      .toc-item.active a {
        color: #667eea;
        font-weight: 600;
      }
    `;
    document.head.appendChild(style);

    // Smooth reveal animation on page load
    setTimeout(() => {
      document.querySelectorAll('.fade-in').forEach((el, index) => {
        setTimeout(() => {
          el.classList.add('visible');
        }, index * 100);
      });
    }, 200);

    // Add hover effects to section headers
    document.querySelectorAll('.section-header').forEach(header => {
      header.addEventListener('mouseenter', () => {
        header.style.transform = 'translateX(5px)';
      });
      
      header.addEventListener('mouseleave', () => {
        header.style.transform = 'translateX(0)';
      });
    });

    // Copy section link functionality
    document.querySelectorAll('.section-header').forEach(header => {
      header.addEventListener('click', () => {
        const sectionId = header.parentElement.getAttribute('id');
        const url = window.location.origin + window.location.pathname + '#' + sectionId;
        
        navigator.clipboard.writeText(url).then(() => {
          // Show temporary notification
          const notification = document.createElement('div');
          notification.textContent = 'Section link copied to clipboard!';
          notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.3);
            z-index: 10000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
          `;
          
          document.body.appendChild(notification);
          
          setTimeout(() => {
            notification.style.transform = 'translateX(0)';
          }, 100);
          
          setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
              document.body.removeChild(notification);
            }, 300);
          }, 2000);
        }).catch(() => {
          console.log('Could not copy link to clipboard');
        });
      });
      
      header.style.cursor = 'pointer';
      header.title = 'Click to copy section link';
    });
  </script>
</body>
</html>