<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Learnify - FAQ</title>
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
      line-height: 1.6;
    }

    .header {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.2);
      padding: 20px 0;
      text-align: center;
      color: white;
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .header h1 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 10px;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
    }

    .header p {
      font-size: 1.1rem;
      opacity: 0.9;
      font-weight: 300;
    }

    .container {
      max-width: 1000px;
      margin: 40px auto;
      padding: 0 20px;
    }

    .search-box {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 50px;
      padding: 15px 25px;
      margin-bottom: 30px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      display: flex;
      align-items: center;
      transition: all 0.3s ease;
    }

    .search-box:focus-within {
      transform: translateY(-2px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    }

    .search-box input {
      flex: 1;
      border: none;
      outline: none;
      font-size: 16px;
      background: transparent;
      color: #333;
      padding-left: 15px;
    }

    .search-box input::placeholder {
      color: #666;
    }

    .search-box i {
      color: #667eea;
      font-size: 18px;
    }

    .faq-stats {
      display: flex;
      justify-content: center;
      gap: 30px;
      margin-bottom: 40px;
      flex-wrap: wrap;
    }

    .stat-card {
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 20px;
      text-align: center;
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.3);
      min-width: 150px;
    }

    .stat-card i {
      font-size: 2rem;
      margin-bottom: 10px;
      display: block;
    }

    .stat-card .number {
      font-size: 1.8rem;
      font-weight: bold;
      margin-bottom: 5px;
    }

    .stat-card .label {
      font-size: 0.9rem;
      opacity: 0.8;
    }

    .faq-section {
      margin-bottom: 30px;
    }

    .section-title {
      color: white;
      font-size: 1.5rem;
      margin-bottom: 20px;
      padding: 0 10px;
      font-weight: 600;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
    }

    .faq-item {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      margin-bottom: 15px;
      border-radius: 20px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      overflow: hidden;
      transition: all 0.4s ease;
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .faq-item:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.25);
    }

    .faq-question {
      padding: 25px;
      cursor: pointer;
      font-weight: 600;
      font-size: 1.1rem;
      transition: all 0.3s ease;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(45deg, #f8f9ff, #ffffff);
      border-bottom: 1px solid rgba(0,0,0,0.05);
      position: relative;
    }

    .faq-question:hover {
      background: linear-gradient(45deg, #e8f2ff, #f0f8ff);
      color: #667eea;
    }

    .faq-question::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      height: 100%;
      width: 4px;
      background: linear-gradient(to bottom, #667eea, #764ba2);
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .faq-question:hover::before,
    .faq-item.active .faq-question::before {
      opacity: 1;
    }

    .question-text {
      flex: 1;
      color: #333;
    }

    .faq-icon {
      font-size: 1.2rem;
      color: #667eea;
      transition: transform 0.3s ease;
      margin-left: 15px;
    }

    .faq-item.active .faq-icon {
      transform: rotate(180deg);
      color: #764ba2;
    }

    .faq-answer {
      max-height: 0;
      overflow: hidden;
      padding: 0 25px;
      background: linear-gradient(135deg, #f8fbff 0%, #ffffff 100%);
      transition: all 0.4s ease;
      opacity: 0;
      border-top: 1px solid rgba(102, 126, 234, 0.1);
    }

    .faq-item.active .faq-answer {
      max-height: 400px;
      padding: 30px;
      opacity: 1;
      overflow-y: auto;
    }

    /* Custom Scrollbar Styling */
    .faq-answer::-webkit-scrollbar {
      width: 8px;
    }

    .faq-answer::-webkit-scrollbar-track {
      background: rgba(102, 126, 234, 0.1);
      border-radius: 10px;
    }

    .faq-answer::-webkit-scrollbar-thumb {
      background: linear-gradient(135deg, #667eea, #764ba2);
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    .faq-answer::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(135deg, #5a6fd8, #6a4190);
    }

    /* Firefox scrollbar */
    .faq-answer {
      scrollbar-width: thin;
      scrollbar-color: #667eea rgba(102, 126, 234, 0.1);
    }

    .faq-answer .answer-intro {
      color: #4a5568;
      font-size: 1.05rem;
      font-weight: 500;
      margin-bottom: 18px;
      padding-bottom: 12px;
      border-bottom: 2px solid rgba(102, 126, 234, 0.2);
      position: relative;
    }

    .faq-answer .answer-intro::after {
      content: '';
      position: absolute;
      bottom: -2px;
      left: 0;
      width: 60px;
      height: 2px;
      background: linear-gradient(to right, #667eea, #764ba2);
    }

    .faq-answer .feature-list {
      margin: 20px 0;
      padding: 0;
      list-style: none;
    }

    .faq-answer .feature-list li {
      position: relative;
      padding: 8px 0 8px 35px;
      color: #2d3748;
      line-height: 1.6;
      margin-bottom: 8px;
      transition: all 0.3s ease;
    }

    .faq-answer .feature-list li:hover {
      color: #667eea;
      transform: translateX(5px);
    }

    .faq-answer .feature-list li::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 20px;
      height: 20px;
      background: linear-gradient(135deg, #667eea, #764ba2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .faq-answer .feature-list li::after {
      content: '✓';
      position: absolute;
      left: 6px;
      top: 50%;
      transform: translateY(-50%);
      color: white;
      font-size: 12px;
      font-weight: bold;
    }

    .faq-answer .steps-list {
      background: rgba(102, 126, 234, 0.05);
      border-radius: 15px;
      padding: 20px;
      margin: 15px 0;
      border-left: 4px solid #667eea;
    }

    .faq-answer .steps-list .step {
      display: flex;
      align-items: flex-start;
      margin-bottom: 12px;
      padding: 8px 0;
    }

    .faq-answer .steps-list .step:last-child {
      margin-bottom: 0;
    }

    .faq-answer .steps-list .step-number {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      width: 25px;
      height: 25px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: bold;
      margin-right: 15px;
      flex-shrink: 0;
      margin-top: 2px;
    }

    .faq-answer .steps-list .step-text {
      color: #2d3748;
      line-height: 1.6;
      flex: 1;
    }

    .faq-answer .highlight-box {
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
      border: 1px solid rgba(102, 126, 234, 0.3);
      border-radius: 12px;
      padding: 18px;
      margin: 15px 0;
      position: relative;
      overflow: hidden;
    }

    .faq-answer .highlight-box::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(to right, #667eea, #764ba2);
    }

    .faq-answer .highlight-box p {
      margin: 0;
      color: #2d3748;
      font-weight: 500;
    }

    .faq-answer .payment-methods {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin: 20px 0;
    }

    .faq-answer .payment-method {
      background: white;
      border: 2px solid rgba(102, 126, 234, 0.2);
      border-radius: 10px;
      padding: 15px;
      text-align: center;
      transition: all 0.3s ease;
    }

    .faq-answer .payment-method:hover {
      border-color: #667eea;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
    }

    .faq-answer .payment-method i {
      font-size: 24px;
      color: #667eea;
      margin-bottom: 8px;
    }

    .faq-answer .payment-method .method-name {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 5px;
    }

    .faq-answer .payment-method .method-desc {
      font-size: 12px;
      color: #718096;
    }

    .faq-answer .contact-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 15px;
      margin: 20px 0;
    }

    .faq-answer .contact-option {
      background: white;
      border-radius: 12px;
      padding: 20px;
      border: 1px solid rgba(102, 126, 234, 0.2);
      transition: all 0.3s ease;
    }

    .faq-answer .contact-option:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(102, 126, 234, 0.15);
      border-color: #667eea;
    }

    .faq-answer .contact-option i {
      font-size: 20px;
      color: #667eea;
      margin-bottom: 10px;
    }

    .faq-answer .contact-option .option-title {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 8px;
    }

    .faq-answer .contact-option .option-desc {
      color: #718096;
      font-size: 14px;
      line-height: 1.5;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .faq-answer .payment-methods {
        grid-template-columns: 1fr;
      }
      
      .faq-answer .contact-grid {
        grid-template-columns: 1fr;
      }
      
      .faq-item.active .faq-answer {
        max-height: 350px;
        overflow-y: auto;
      }

      /* Mobile scrollbar styling */
      .faq-answer::-webkit-scrollbar {
        width: 6px;
      }
    }

    .back-to-top {
      position: fixed;
      bottom: 30px;
      right: 30px;
      width: 50px;
      height: 50px;
      background: linear-gradient(45deg, #667eea, #764ba2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-decoration: none;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      transition: all 0.3s ease;
      opacity: 0;
      transform: translateY(20px);
    }

    .back-to-top.show {
      opacity: 1;
      transform: translateY(0);
    }

    .back-to-top:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.4);
    }

    .footer {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(10px);
      color: white;
      text-align: center;
      padding: 30px;
      margin-top: 60px;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
    }

    .footer p {
      margin-bottom: 15px;
      opacity: 0.9;
    }

    .contact-info {
      display: flex;
      justify-content: center;
      gap: 30px;
      flex-wrap: wrap;
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 0.9rem;
    }

    .contact-item i {
      color: #fff;
      opacity: 0.8;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .header h1 {
        font-size: 2rem;
      }

      .container {
        padding: 0 15px;
      }

      .faq-stats {
        gap: 15px;
      }

      .stat-card {
        min-width: 120px;
        padding: 15px;
      }

      .faq-question {
        padding: 20px;
        font-size: 1rem;
      }

      .contact-info {
        flex-direction: column;
        gap: 15px;
      }
    }

    /* Animation for page load */
    .fade-in {
      animation: fadeInUp 0.8s ease-out;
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
  </style>
</head>
<body>
  <header class="header">
    <h1><i class="fas fa-graduation-cap"></i> Learnify</h1>
    <p>Frequently Asked Questions</p>
  </header>

  <div class="container">

    <!-- FAQ Stats -->
    <div class="faq-stats fade-in">
      <div class="stat-card">
        <i class="fas fa-question-circle"></i>
        <div class="number">6</div>
        <div class="label">Total Questions</div>
      </div>
      
      <div class="stat-card">
        <i class="fas fa-clock"></i>
        <div class="number">24/7</div>
        <div class="label">Support</div>
      </div>
    </div>

    <!-- FAQ Section -->
    <div class="faq-section fade-in">
      <h2 class="section-title"><i class="fas fa-info-circle"></i> General Information</h2>
      
      <div class="faq-item" data-category="general">
        <div class="faq-question">
          <span class="question-text">What is Learnify?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            Learnify is a comprehensive online learning platform designed to bridge the gap between students and quality education.
          </div>
          <div class="highlight-box">
            <p><i class="fas fa-rocket"></i> <strong>Our Mission:</strong> Making quality education accessible to everyone, anywhere, anytime.</p>
          </div>
          <ul class="feature-list">
            <li>Course enrollment with secure payment processing</li>
            <li>Interactive study materials and multimedia resources</li>
            <li>Live classes through integrated video conferencing</li>
            <li>Comprehensive assessment and examination tools</li>
            <li>Real-time progress tracking and detailed analytics</li>
            <li>Mobile-responsive learning experience</li>
          </ul>
        </div>
      </div>

      <div class="faq-item" data-category="enrollment">
        <div class="faq-question">
          <span class="question-text">How do I enroll in a course?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            Enrolling in a course is simple, secure, and takes just a few minutes!
          </div>
          <div class="steps-list">
            <div class="step">
              <div class="step-number">1</div>
              <div class="step-text">Browse our extensive course catalog and filter by category, difficulty, or instructor</div>
            </div>
            <div class="step">
              <div class="step-number">2</div>
              <div class="step-text">Click on your desired course to view detailed curriculum and instructor information</div>
            </div>
            <div class="step">
              <div class="step-number">3</div>
              <div class="step-text">Review student testimonials, course ratings, and preview content</div>
            </div>
            <div class="step">
              <div class="step-number">4</div>
              <div class="step-text">Click "Enroll Now" and complete secure payment through Razorpay</div>
            </div>
            <div class="step">
              <div class="step-number">5</div>
              <div class="step-text">Start learning immediately with lifetime access to course materials</div>
            </div>
          </div>
          <div class="highlight-box">
            <p><i class="fas fa-shield-alt"></i> <strong>100% Secure:</strong> All payments are processed through bank-grade encryption with instant course access.</p>
          </div>
        </div>
      </div>

      <div class="faq-item" data-category="teachers">
        <div class="faq-question">
          <span class="question-text">Can teachers add their own content?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            Absolutely! Our platform empowers educators with professional-grade content management tools.
          </div>
          <ul class="feature-list">
            <li>Upload and organize multimedia content (PDFs, videos, presentations, audio)</li>
            <li>Create structured course chapters with learning objectives</li>
            <li>Design custom quizzes and comprehensive examinations</li>
            <li>Monitor real-time student progress and engagement analytics</li>
            <li>Schedule and manage interactive live sessions</li>
            <li>Create assignments with automated grading systems</li>
            <li>Build discussion forums for student interaction</li>
          </ul>
          <div class="highlight-box">
            <p><i class="fas fa-users-cog"></i> <strong>Teacher Support:</strong> Dedicated onboarding and 24/7 technical assistance for all educators.</p>
          </div>
        </div>
      </div>

      <div class="faq-item" data-category="classes">
        <div class="faq-question">
          <span class="question-text">How do students attend live classes?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            We've integrated Jitsi Meet for seamless, high-quality live learning experiences.
          </div>
          <ul class="feature-list">
            <li>One-click access to live classes from your course dashboard</li>
            <li>No additional software downloads required - works in any browser</li>
            <li>Interactive features: screen sharing, whiteboard, and breakout rooms</li>
            <li>Automatic session recordings available within 24 hours</li>
            <li>Mobile-optimized for learning on smartphones and tablets</li>
            <li>Real-time chat and Q&A during sessions</li>
            <li>HD video and crystal-clear audio quality</li>
          </ul>
          <div class="highlight-box">
            <p><i class="fas fa-video"></i> <strong>Never Miss a Class:</strong> All live sessions are automatically recorded and available for review anytime.</p>
          </div>
        </div>
      </div>

      <div class="faq-item" data-category="payment">
        <div class="faq-question">
          <span class="question-text">What payment methods are supported?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            We support multiple secure payment options through Razorpay for your convenience.
          </div>
          <div class="payment-methods">
            <div class="payment-method">
              <i class="fab fa-google-pay"></i>
              <div class="method-name">UPI Payments</div>
              <div class="method-desc">Google Pay, PhonePe, Paytm, BHIM</div>
            </div>
            <div class="payment-method">
              <i class="fas fa-credit-card"></i>
              <div class="method-name">Cards</div>
              <div class="method-desc">Visa, Mastercard, RuPay, Amex</div>
            </div>
            <div class="payment-method">
              <i class="fas fa-university"></i>
              <div class="method-name">Net Banking</div>
              <div class="method-desc">All major Indian banks</div>
            </div>
            <div class="payment-method">
              <i class="fas fa-wallet"></i>
              <div class="method-name">Digital Wallets</div>
              <div class="method-desc">Paytm, Mobikwik, Freecharge</div>
            </div>
            <div class="payment-method">
              <i class="fas fa-calendar-alt"></i>
              <div class="method-name">EMI Options</div>
              <div class="method-desc">3, 6, 9, 12 month plans</div>
            </div>
            <div class="payment-method">
              <i class="fas fa-mobile-alt"></i>
              <div class="method-name">Mobile Banking</div>
              <div class="method-desc">All bank mobile apps</div>
            </div>
          </div>
          <div class="highlight-box">
            <p><i class="fas fa-lock"></i> <strong>Secure & Instant:</strong> 256-bit SSL encryption with immediate course access after payment.</p>
          </div>
        </div>
      </div>

      <div class="faq-item" data-category="support">
        <div class="faq-question">
          <span class="question-text">How do I contact support?</span>
          <i class="fas fa-chevron-down faq-icon"></i>
        </div>
        <div class="faq-answer">
          <div class="answer-intro">
            We're here to help! Our dedicated support team is available 24/7 through multiple channels.
          </div>
          <div class="contact-grid">
            <div class="contact-option">
              <i class="fas fa-comments"></i>
              <div class="option-title">Live Chat</div>
              <div class="option-desc">Instant support through our Contact Us page. Average response time: 2 minutes</div>
            </div>
            <div class="contact-option">
              <i class="fas fa-envelope"></i>
              <div class="option-title">Email Support</div>
              <div class="option-desc">support@learnify.com for detailed queries. Response within 4 hours</div>
            </div>
            <div class="contact-option">
              <i class="fas fa-phone"></i>
              <div class="option-title">Phone Support</div>
              <div class="option-desc">Call our toll-free helpline during business hours (9 AM - 9 PM)</div>
            </div>
            <div class="contact-option">
              <i class="fas fa-ticket-alt"></i>
              <div class="option-title">Support Tickets</div>
              <div class="option-desc">Submit detailed tickets through your dashboard for technical issues</div>
            </div>
            <div class="contact-option">
              <i class="fas fa-share-alt"></i>
              <div class="option-title">Social Media</div>
              <div class="option-desc">Follow us on Facebook, Twitter, and Instagram for quick updates</div>
            </div>
            <div class="contact-option">
              <i class="fas fa-question-circle"></i>
              <div class="option-title">Help Center</div>
              <div class="option-desc">Comprehensive knowledge base with step-by-step guides</div>
            </div>
          </div>
          <div class="highlight-box">
            <p><i class="fas fa-headset"></i> <strong>Priority Support:</strong> Premium course students get priority support with dedicated account managers.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Back to Top Button -->
  <a href="#" class="back-to-top" id="backToTop">
    <i class="fas fa-arrow-up"></i>
  </a>

  <!-- Footer -->
  <footer class="footer">
    <p><strong>Still have questions?</strong> We're here to help!</p>
    <div class="contact-info">
      <div class="contact-item">
        <i class="fas fa-envelope"></i>
        <span>benoythomas31@gmail.com</span>
      </div>
      <div class="contact-item">
        <i class="fas fa-phone"></i>
        <span>+91 9207661820</span>
      </div>
      <div class="contact-item">
        <i class="fas fa-clock"></i>
        <span>24/7 Support Available</span>
      </div>
    </div>
  </footer>

  <script>
    // FAQ Toggle Functionality
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqItems.forEach(item => {
      const question = item.querySelector('.faq-question');
      
      question.addEventListener('click', () => {
        // Close other open items (optional - remove this if you want multiple open)
        faqItems.forEach(otherItem => {
          if (otherItem !== item && otherItem.classList.contains('active')) {
            otherItem.classList.remove('active');
          }
        });
        
        // Toggle current item
        item.classList.toggle('active');
      });
    });

    // Search Functionality
    const searchInput = document.getElementById('searchInput');
    
    searchInput.addEventListener('input', (e) => {
      const searchTerm = e.target.value.toLowerCase();
      
      faqItems.forEach(item => {
        const questionText = item.querySelector('.question-text').textContent.toLowerCase();
        const answerText = item.querySelector('.faq-answer').textContent.toLowerCase();
        
        if (questionText.includes(searchTerm) || answerText.includes(searchTerm)) {
          item.style.display = 'block';
          
          // Highlight search term if found
          if (searchTerm && questionText.includes(searchTerm)) {
            item.style.background = 'rgba(102, 126, 234, 0.1)';
          } else {
            item.style.background = '';
          }
        } else {
          item.style.display = 'none';
        }
      });
    });

    // Back to Top Button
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

    // Smooth Animation on Scroll
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.animation = 'fadeInUp 0.6s ease-out';
        }
      });
    }, observerOptions);

    // Observe FAQ items for animation
    faqItems.forEach(item => {
      observer.observe(item);
    });
  </script>
</body>
</html>