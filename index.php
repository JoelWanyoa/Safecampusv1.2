<?php
// Start session at the very beginning
require_once 'includes/session-init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeCampus Digital Protection Suite  | Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-container">
            <div class="hero-content">
                <h1 class="hero-title">Protecting Students from <span>Digital Harm</span></h1>
                <p class="hero-description">A confidential platform to detect, report, and get support for technology-facilitated gender-based violence.</p>
                
                <div class="hero-buttons">
                    <a href="detection.php" class="btn btn-primary">
                        <i class="fas fa-shield-alt"></i>
                        Start Detection
                    </a>
                    <a href="report.php" class="btn btn-secondary">
                        <i class="fas fa-user-secret"></i>
                        Report Anonymously
                    </a>
                </div>
                
                <div class="hero-stats">
                    <div style="display: flex; gap: 2rem; flex-wrap: wrap;">
                        <div>
                            <h3 style="font-size: 2rem; font-weight: 700; color: var(--primary); margin-bottom: 0.2rem;">2,500+</h3>
                            <p style="color: var(--gray);">Students Protected</p>
                        </div>
                        <div>
                            <h3 style="font-size: 2rem; font-weight: 700; color: var(--secondary); margin-bottom: 0.2rem;">98%</h3>
                            <p style="color: var(--gray);">Anonymity Rate</p>
                        </div>
                        <div>
                            <h3 style="font-size: 2rem; font-weight: 700; color: var(--success); margin-bottom: 0.2rem;">24/7</h3>
                            <p style="color: var(--gray);">Support Available</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80" alt="Digital Protection" class="hero-img">
            </div>
        </div>
    </section>

    <!-- Feature Cards -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Our Protection Suite</h2>
            
            <div class="features-grid">
                <!-- Feature 1 -->
                <div class="feature-card">
                    <div class="feature-icon teal">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3 class="feature-title">CampusSafeAI</h3>
                    <p class="feature-description">Intelligent detection engine that analyzes messages, posts, or screenshots to detect potential TF-GBV incidents and provides safety guidance.</p>
                    <a href="detection.php" class="feature-link">
                        Try detection tool
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <!-- Feature 2 -->
                <div class="feature-card">
                    <div class="feature-icon purple">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3 class="feature-title">SafeLine247</h3>
                    <p class="feature-description">Secure confidential reporting system that allows anonymous submission of reports with evidence and connects to support services.</p>
                    <a href="report.php" class="feature-link">
                        Report an incident
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Help Section -->
    <section class="quick-help">
        <div class="container">
            <div class="help-card">
                <div class="help-content">
                    <div class="help-text">
                        <h2 class="help-title">Need Immediate Help?</h2>
                        <p class="help-description">Our trained counselors are available 24/7 to provide confidential support. You're not alone - reach out now.</p>
                    </div>
                    <a href="help.php" class="help-btn">
                        <i class="fas fa-comment-medical"></i>
                        Get Help Now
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
        const navActions = document.getElementById('navActions');
        
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            navActions.classList.toggle('active');
            mobileMenuBtn.innerHTML = navLinks.classList.contains('active') 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
        
        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('active');
                navActions.classList.remove('active');
                mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
            });
        });
        
        // Add animation to feature cards on scroll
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
        
        // Observe feature cards
        document.querySelectorAll('.feature-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(card);
        });
        
        // Observe hero content
        const heroContent = document.querySelector('.hero-content');
        heroContent.style.opacity = '0';
        heroContent.style.transform = 'translateY(20px)';
        heroContent.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
        
        setTimeout(() => {
            heroContent.style.opacity = '1';
            heroContent.style.transform = 'translateY(0)';
        }, 300);
        
        // Check if user is logged in
        const isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
        if (isLoggedIn) {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            const navActions = document.getElementById('navActions');
            if (navActions) {
                navActions.innerHTML = `
                    <div class="user-menu">
                        <span style="color: var(--primary); font-weight: 500;">Hi, ${user.name || 'User'}</span>
                        <a href="dashboard.php" class="btn-login" style="margin-left: 1rem;">Dashboard</a>
                        <button id="logoutBtn" class="btn-signup" style="padding: 0.4rem 1rem; font-size: 0.9rem;">Logout</button>
                    </div>
                `;
                
                document.getElementById('logoutBtn')?.addEventListener('click', () => {
                    localStorage.removeItem('isLoggedIn');
                    localStorage.removeItem('user');
                    window.location.href = 'index.php';
                });
            }
        }
    </script>
</body>
</html>