<?php
// Start session at the very beginning
require_once 'includes/session-init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Help | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #0d9488;
            --primary-dark: #0f766e;
            --secondary: #7c3aed;
            --secondary-dark: #6d28d9;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --gray-light: #f1f5f9;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            --gradient-light: linear-gradient(135deg, #f0f9ff 0%, #fdf4ff 100%);
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.1);
            --radius: 16px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Poppins', sans-serif;
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 1px, transparent 1px);
            background-size: 20px 20px;
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Navbar Styles */
        .navbar {
            background-color: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 1.2rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        }
        
        .navbar-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: var(--shadow);
        }
        
        .logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-link {
            text-decoration: none;
            color: var(--gray);
            font-weight: 500;
            font-size: 0.95rem;
            transition: color 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: var(--primary);
        }
        
        .nav-link.active {
            color: var(--primary);
        }
        
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: 3px;
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
        }
        
        /* Page Header */
        .page-header {
            padding: 4rem 0 2rem;
            text-align: center;
            background: var(--gradient-light);
            margin-bottom: 3rem;
        }
        
        .page-title {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .page-subtitle {
            font-size: 1.2rem;
            color: var(--gray);
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Emergency Banner */
        .emergency-banner {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 3rem;
            border: 2px solid var(--danger);
            box-shadow: var(--shadow);
        }
        
        .emergency-content {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .emergency-icon {
            font-size: 3rem;
            color: var(--danger);
            flex-shrink: 0;
        }
        
        .emergency-text h2 {
            color: var(--danger);
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }
        
        .emergency-text p {
            color: #991b1b;
            margin-bottom: 1.5rem;
        }
        
        .emergency-contacts {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .emergency-contact {
            flex: 1;
            min-width: 200px;
            background: white;
            padding: 1.2rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease;
        }
        
        .emergency-contact:hover {
            transform: translateY(-3px);
        }
        
        .contact-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .contact-detail {
            color: var(--danger);
            font-weight: 700;
            text-decoration: none;
            font-size: 1.1rem;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .contact-detail:hover {
            text-decoration: underline;
        }
        
        .contact-hours {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Help Sections */
        .help-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .help-card {
            background: white;
            border-radius: var(--radius);
            padding: 2.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .help-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .help-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient-primary);
        }
        
        .help-icon {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
            color: white;
        }
        
        .help-icon.counseling {
            background: linear-gradient(135deg, var(--primary) 0%, #14b8a6 100%);
        }
        
        .help-icon.support {
            background: linear-gradient(135deg, var(--secondary) 0%, #a855f7 100%);
        }
        
        .help-icon.legal {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        }
        
        .help-icon.tech {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
        }
        
        .help-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .help-description {
            color: var(--gray);
            margin-bottom: 1.5rem;
        }
        
        .help-list {
            list-style: none;
            margin-bottom: 1.5rem;
        }
        
        .help-list li {
            padding: 0.5rem 0;
            color: var(--gray);
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .help-list li i {
            color: var(--primary);
            margin-top: 0.2rem;
            flex-shrink: 0;
        }
        
        .help-action {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background: var(--gradient-primary);
            color: white;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .help-action:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        /* Live Chat */
        .live-chat {
            background: var(--gradient-primary);
            border-radius: var(--radius);
            padding: 3rem;
            color: white;
            margin-bottom: 4rem;
            text-align: center;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }
        
        .live-chat::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .chat-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: white;
        }
        
        .chat-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .chat-description {
            opacity: 0.9;
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .btn-chat {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 1rem 2rem;
            background: white;
            color: var(--primary);
            border-radius: 50px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
        }
        
        .btn-chat:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            gap: 15px;
        }
        
        /* FAQ Section */
        .faq-section {
            margin-bottom: 4rem;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 3rem;
            color: var(--dark);
        }
        
        .faq-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .faq-item {
            background: white;
            border-radius: 12px;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .faq-question {
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            font-weight: 600;
            color: var(--dark);
            transition: background-color 0.3s ease;
        }
        
        .faq-question:hover {
            background: var(--gray-light);
        }
        
        .faq-answer {
            padding: 0 1.5rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            color: var(--gray);
        }
        
        .faq-answer.active {
            padding: 1.5rem;
            max-height: 500px;
        }
        
        .faq-toggle {
            color: var(--primary);
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }
        
        .faq-item.active .faq-toggle {
            transform: rotate(45deg);
        }
        
        /* Safety Planning */
        .safety-plan {
            background: var(--light);
            border-radius: var(--radius);
            padding: 3rem;
            margin-bottom: 4rem;
            border: 2px solid var(--primary);
        }
        
        .safety-plan h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--dark);
            font-size: 2rem;
        }
        
        .safety-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .safety-step {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            margin: 0 auto 1.5rem;
        }
        
        .step-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--dark);
        }
        
        .step-description {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        /* Footer */
        .footer {
            background: var(--dark);
            color: white;
            padding: 4rem 0 2rem;
            margin-top: auto;
        }
        
        .footer-container {
            display: flex;
            flex-direction: column;
            gap: 3rem;
        }
        
        .footer-top {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }
        
        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1.5rem;
        }
        
        .footer-logo-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1.5rem;
        }
        
        .footer-logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
        }
        
        .footer-description {
            color: #cbd5e1;
            max-width: 300px;
        }
        
        .footer-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        
        .footer-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        
        .footer-link {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-link:hover {
            color: white;
        }
        
        .footer-bottom {
            border-top: 1px solid #334155;
            padding-top: 2rem;
            text-align: center;
            color: #94a3b8;
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 2.5rem;
            }
            
            .emergency-content {
                flex-direction: column;
                text-align: center;
            }
            
            .help-card {
                padding: 2rem;
            }
            
            .live-chat {
                padding: 2rem;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: white;
                flex-direction: column;
                padding: 1rem;
                box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
                border-radius: 0 0 var(--radius) var(--radius);
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .mobile-menu-btn {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">Immediate Help & Support</h1>
            <p class="page-subtitle">You're not alone. Connect with trained professionals who can provide confidential support, guidance, and resources for your situation.</p>
        </div>
    </section>

    <!-- Emergency Banner -->
    <section class="emergency-section">
        <div class="container">
            <div class="emergency-banner">
                <div class="emergency-content">
                    <div class="emergency-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="emergency-text">
                        <h2>Immediate Danger or Emergency?</h2>
                        <p>If you're in immediate danger, need medical attention, or feel unsafe, contact emergency services immediately.</p>
                        
                        <div class="emergency-contacts">
                            <div class="emergency-contact">
                                <div class="contact-name">Campus Police / Security</div>
                                <a href="tel:555-123-4567" class="contact-detail">0115825172</a>
                                <div class="contact-hours">24/7 Emergency Line</div>
                            </div>
                            
                            <div class="emergency-contact">
                                <div class="contact-name">Local Police</div>
                                <a href="tel:112" class="contact-detail">112</a>
                                <div class="contact-hours">Emergency Services</div>
                            </div>
                            
                            <div class="emergency-contact">
                                <div class="contact-name">Crisis Text Line</div>
                                <a href="sms:741741" class="contact-detail">Text HOME to 112 or 999</a>
                                <div class="contact-hours">24/7 Free Support</div>
                            </div>
                            
                            <div class="emergency-contact">
                                <div class="contact-name">National Hotline</div>
                                <a href="tel:1-800-799-7233" class="contact-detail">1195</a>
                                <div class="contact-hours">24/7 Confidential</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Help Sections -->
    <section class="help-sections">
        <div class="container">
            <div class="help-card">
                <div class="help-icon counseling">
                    <i class="fas fa-comment-medical"></i>
                </div>
                <h3 class="help-title">Counseling & Emotional Support</h3>
                <p class="help-description">Connect with trained counselors who specialize in supporting survivors of digital harm and TF-GBV.</p>
                
                <ul class="help-list">
                    <li><i class="fas fa-check-circle"></i> Individual counseling sessions</li>
                    <li><i class="fas fa-check-circle"></i> Support groups for survivors</li>
                    <li><i class="fas fa-check-circle"></i> Trauma-informed care</li>
                    <li><i class="fas fa-check-circle"></i> Confidential and free services</li>
                </ul>
                
                <a href="#" class="help-action" id="scheduleCounseling">
                    <i class="fas fa-calendar-check"></i> Schedule Session
                </a>
            </div>
            
            <div class="help-card">
                <div class="help-icon support">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <h3 class="help-title">Advocacy & Case Management</h3>
                <p class="help-description">Get assistance navigating campus systems, academic accommodations, and legal processes.</p>
                
                <ul class="help-list">
                    <li><i class="fas fa-check-circle"></i> Academic accommodations</li>
                    <li><i class="fas fa-check-circle"></i> Housing adjustments</li>
                    <li><i class="fas fa-check-circle"></i> Safety planning</li>
                    <li><i class="fas fa-check-circle"></i> Campus reporting assistance</li>
                </ul>
                
                <a href="report.php" class="help-action">
                    <i class="fas fa-user-shield"></i> Connect with Advocate
                </a>
            </div>
            
            <div class="help-card">
                <div class="help-icon legal">
                    <i class="fas fa-balance-scale"></i>
                </div>
                <h3 class="help-title">Legal Support & Rights</h3>
                <p class="help-description">Understand your legal rights and options for protection orders, digital evidence, and legal proceedings.</p>
                
                <ul class="help-list">
                    <li><i class="fas fa-check-circle"></i> Legal consultation referrals</li>
                    <li><i class="fas fa-check-circle"></i> Protection order assistance</li>
                    <li><i class="fas fa-check-circle"></i> Digital evidence guidance</li>
                    <li><i class="fas fa-check-circle"></i> Title IX rights information</li>
                </ul>
                
                <a href="#" class="help-action" id="legalHelp">
                    <i class="fas fa-gavel"></i> Legal Resources
                </a>
            </div>
            
            <div class="help-card">
                <div class="help-icon tech">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <h3 class="help-title">Technical Support & Safety</h3>
                <p class="help-description">Get help securing your digital presence, removing harmful content, and enhancing online privacy.</p>
                
                <ul class="help-list">
                    <li><i class="fas fa-check-circle"></i> Account security assistance</li>
                    <li><i class="fas fa-check-circle"></i> Harmful content removal</li>
                    <li><i class="fas fa-check-circle"></i> Privacy settings optimization</li>
                    <li><i class="fas fa-check-circle"></i> Digital footprint management</li>
                </ul>
                
                <a href="resources.php#digital-safety" class="help-action">
                    <i class="fas fa-shield-alt"></i> Digital Safety Tools
                </a>
            </div>
        </div>
    </section>

    <!-- Live Chat - UPDATED WITH PROPER LINK -->
    <section class="live-chat-section">
        <div class="container">
            <div class="live-chat">
                <div class="chat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h2 class="chat-title">Live Chat Support</h2>
                <p class="chat-description">Connect instantly with a trained support specialist. Our chat is confidential, anonymous, and available 24/7 for immediate assistance.</p>
                
                <div class="availability" style="margin-bottom: 2rem; background: rgba(255,255,255,0.2); padding: 1rem; border-radius: 10px; display: inline-block;">
                    <p style="margin: 0; font-weight: 600;">
                        <i class="fas fa-circle" style="color: #10b981; margin-right: 0.5rem;"></i>
                        Online Now: Counselors Available
                    </p>
                </div>
                
                <br>
                <!-- UPDATED: Changed href from "#" to "chat.php" -->
                <a href="chat.php" class="btn-chat" id="startChat">
                    <i class="fas fa-comment-dots"></i> Start Confidential Chat
                </a>
                
                <p style="margin-top: 1.5rem; opacity: 0.8; font-size: 0.9rem;">
                    <i class="fas fa-lock"></i> Chat is encrypted and anonymous. No identifying information is required.
                </p>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <h2 class="section-title">Frequently Asked Questions</h2>
            
            <div class="faq-container">
                <div class="faq-item">
                    <div class="faq-question">
                        Is the help really confidential?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Yes. All support services through SafeCampus Digital Protection Suite are completely confidential. Your information is protected by strict privacy policies and encryption. The only exceptions are situations involving immediate danger to yourself or others, or as required by law.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        What if I'm not sure if what happened is "serious enough"?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>All experiences of digital harm are valid and deserving of support. You don't need to categorize or minimize your experience. Our services are available for any level of concern, from questions about digital safety to severe harassment. Trust your feelings - if something doesn't feel right, we're here to help.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        Do I have to report to get help?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Absolutely not. You can access counseling, support groups, safety planning, and all other services without making any formal report. We support your right to choose what's best for you, including whether or not to report to authorities.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        What kind of academic accommodations are available?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>We can help you access various accommodations including deadline extensions, flexible attendance, exam rescheduling, alternative assignments, and temporary course withdrawals. Our advocates work with professors and academic departments to ensure you can continue your education while prioritizing your wellbeing.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        How quickly can I get an appointment?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Crisis support is available immediately through our 24/7 chat and hotline. For ongoing counseling, we typically schedule initial appointments within 48-72 hours. Emergency situations are prioritized for same-day appointments.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        Is there a cost for these services?
                        <span class="faq-toggle">+</span>
                    </div>
                    <div class="faq-answer">
                        <p>All services through SafeCampus Digital Protection Suite are completely free for students. This includes counseling, advocacy, legal consultations, and technical support. The platform is funded through university partnerships and grants to ensure accessibility for all students.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Safety Planning -->
    <section class="safety-plan-section">
        <div class="container">
            <div class="safety-plan">
                <h2>Creating a Safety Plan</h2>
                
                <div class="safety-steps">
                    <div class="safety-step">
                        <div class="step-number">1</div>
                        <h3 class="step-title">Document Everything</h3>
                        <p class="step-description">Save screenshots, messages, and evidence. Note dates, times, and platforms.</p>
                    </div>
                    
                    <div class="safety-step">
                        <div class="step-number">2</div>
                        <h3 class="step-title">Secure Your Accounts</h3>
                        <p class="step-description">Update passwords, enable two-factor authentication, and review privacy settings.</p>
                    </div>
                    
                    <div class="safety-step">
                        <div class="step-number">3</div>
                        <h3 class="step-title">Identify Support People</h3>
                        <p class="step-description">Choose trusted friends, family, or professionals you can turn to for support.</p>
                    </div>
                    
                    <div class="safety-step">
                        <div class="step-number">4</div>
                        <h3 class="step-title">Know Your Resources</h3>
                        <p class="step-description">Save emergency contacts and familiarize yourself with available support services.</p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <a href="resources.php#safety-planning" class="help-action" style="display: inline-flex; align-items: center; gap: 10px;">
                        <i class="fas fa-download"></i> Download Complete Safety Plan Guide
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/main-footer.php'; ?>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            mobileMenuBtn.innerHTML = navLinks.classList.contains('active') 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
        
        // FAQ Toggle
        const faqQuestions = document.querySelectorAll('.faq-question');
        
        faqQuestions.forEach(question => {
            question.addEventListener('click', () => {
                const faqItem = question.parentElement;
                const answer = question.nextElementSibling;
                const toggle = question.querySelector('.faq-toggle');
                
                // Close other FAQ items
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (item !== faqItem) {
                        item.classList.remove('active');
                        item.querySelector('.faq-answer').classList.remove('active');
                        item.querySelector('.faq-toggle').textContent = '+';
                    }
                });
                
                // Toggle current item
                faqItem.classList.toggle('active');
                answer.classList.toggle('active');
                toggle.textContent = faqItem.classList.contains('active') ? '−' : '+';
            });
        });
        
        // Help action buttons
        document.getElementById('scheduleCounseling').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Counseling scheduling would connect you with our scheduling system. In a live platform, this would open a calendar interface or direct you to our counseling center.');
        });
        
        document.getElementById('legalHelp').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Legal resources page would display detailed information about legal options, protection orders, and referrals to legal aid services.');
        });
        
        // UPDATED: Remove the alert for chat button since it now properly links to chat.php
        // document.getElementById('startChat').addEventListener('click', function(e) {
        //     e.preventDefault();
        //     alert('Live chat simulation: In a live platform, this would open a secure chat interface with a trained support specialist. Chat features include:\n\n• End-to-end encryption\n• Anonymous option\n• File sharing for evidence\n• Resource sharing\n• Crisis intervention\n• Follow-up scheduling');
        // });
        
        // Check if user is logged in
        const isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
        if (isLoggedIn) {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            // Update navbar if needed
        }
    </script>
</body>
</html>