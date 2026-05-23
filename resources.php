<?php
// Start session at the very beginning
require_once 'includes/session-init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">Safety Resources & Guides</h1>
            <p class="page-subtitle">Comprehensive resources, guides, and tools to help you navigate digital safety, understand your rights, and access support services.</p>
            
            <div class="resource-categories">
                <button class="category-btn active" data-category="all">
                    <i class="fas fa-th"></i> All Resources
                </button>
                <button class="category-btn" data-category="digital-safety">
                    <i class="fas fa-lock"></i> Digital Safety
                </button>
                <button class="category-btn" data-category="rights-policies">
                    <i class="fas fa-balance-scale"></i> Rights & Policies
                </button>
                <button class="category-btn" data-category="support-services">
                    <i class="fas fa-hands-helping"></i> Support Services
                </button>
                <button class="category-btn" data-category="educational">
                    <i class="fas fa-graduation-cap"></i> Educational
                </button>
            </div>
        </div>
    </section>

    <!-- Digital Safety Resources -->
    <section class="resource-section" id="digital-safety">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-lock"></i>
                </div>
                <h2 class="section-title">Digital Safety & Privacy</h2>
            </div>
            
            <div class="resource-grid">
                <div class="resource-card" data-category="digital-safety">
                    <span class="resource-type">Guide</span>
                    <h3 class="resource-title">Complete Digital Safety Checklist</h3>
                    <p class="resource-description">Step-by-step guide to securing all your online accounts, from social media to banking. Includes password management, two-factor authentication, and privacy settings for major platforms.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="far fa-clock"></i> 15 min read</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-book-open"></i> Read Guide
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="digital-safety">
                    <span class="resource-type">Tool</span>
                    <h3 class="resource-title">Social Media Privacy Auditor</h3>
                    <p class="resource-description">Interactive tool that guides you through privacy settings on Facebook, Instagram, Twitter, TikTok, and other platforms. Get personalized recommendations based on your safety needs.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="fas fa-tools"></i> Interactive</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-external-link-alt"></i> Launch Tool
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="digital-safety">
                    <span class="resource-type">Video Series</span>
                    <h3 class="resource-title">Digital Self-Defense Workshop</h3>
                    <p class="resource-description">Six-part video series covering digital footprint management, recognizing phishing attempts, secure communication tools, and protecting against doxing and harassment.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="fas fa-play-circle"></i> 6 videos</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-video"></i> Watch Series
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Rights & Policies -->
    <section class="resource-section" id="rights-policies">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-balance-scale"></i>
                </div>
                <h2 class="section-title">Your Rights & Campus Policies</h2>
            </div>
            
            <div class="resource-grid">
                <div class="resource-card" data-category="rights-policies">
                    <span class="resource-type">Policy Guide</span>
                    <h3 class="resource-title">Title IX & Digital Harassment</h3>
                    <p class="resource-description">Comprehensive guide explaining how Title IX protections extend to digital spaces. Learn about your rights, reporting options, and what accommodations you can request.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="far fa-file-pdf"></i> PDF Download</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-download"></i> Download
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="rights-policies">
                    <span class="resource-type">Legal Resource</span>
                    <h3 class="resource-title">Understanding Protection Orders in Digital Context</h3>
                    <p class="resource-description">Guide to obtaining and enforcing protection orders that cover digital harassment, cyberstalking, and online threats. Includes state-specific information and template letters.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="far fa-clock"></i> 20 min read</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-gavel"></i> Learn More
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="rights-policies">
                    <span class="resource-type">Interactive</span>
                    <h3 class="resource-title">Campus Policy Navigator</h3>
                    <p class="resource-description">Interactive tool that helps you understand which campus policies apply to your situation and guides you through the reporting process step-by-step.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="fas fa-tools"></i> Interactive</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-compass"></i> Navigate
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="policy-links">
                <a href="#" class="policy-link">
                    <i class="fas fa-file-contract"></i> Full Title IX Policy
                </a>
                <a href="#" class="policy-link">
                    <i class="fas fa-user-shield"></i> Student Code of Conduct
                </a>
                <a href="#" class="policy-link">
                    <i class="fas fa-network-wired"></i> Acceptable Use Policy
                </a>
                <a href="#" class="policy-link">
                    <i class="fas fa-laptop-house"></i> Remote Learning Safety Guidelines
                </a>
            </div>
        </div>
    </section>

    <!-- Support Services -->
    <section class="resource-section" id="support-services">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <h2 class="section-title">Support Services Directory</h2>
            </div>
            
            <div class="downloadables">
                <h3 style="margin-bottom: 1rem; color: var(--dark);">Quick Access Resources</h3>
                <p style="color: var(--gray); margin-bottom: 1.5rem;">Downloadable guides and tools for immediate support</p>
                
                <div class="download-grid">
                    <a href="#" class="download-item">
                        <div class="download-icon">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <div class="download-info">
                            <h4>Safety Planning Workbook</h4>
                            <p>Interactive PDF for creating personalized safety plans</p>
                        </div>
                    </a>
                    
                    <a href="#" class="download-item">
                        <div class="download-icon">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                        <div class="download-info">
                            <h4>Mental Health Resources Directory</h4>
                            <p>Campus and community mental health services</p>
                        </div>
                    </a>
                    
                    <a href="#" class="download-item">
                        <div class="download-icon">
                            <i class="fas fa-ambulance"></i>
                        </div>
                        <div class="download-info">
                            <h4>Emergency Contact Card</h4>
                            <p>Printable card with all emergency contacts</p>
                        </div>
                    </a>
                    
                    <a href="#" class="download-item">
                        <div class="download-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="download-info">
                            <h4>Support Appointment Tracker</h4>
                            <p>Tool for tracking counseling and advocacy appointments</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics -->
    <section class="statistics">
        <div class="container">
            <h2 class="stats-title">Understanding TF-GBV on Campus</h2>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>65%</h3>
                    <p>of college students experience some form of technology-facilitated harassment</p>
                </div>
                
                <div class="stat-item">
                    <h3>1 in 4</h3>
                    <p>students report experiencing severe online harassment including threats of violence</p>
                </div>
                
                <div class="stat-item">
                    <h3>80%</h3>
                    <p>of TF-GBV incidents go unreported to campus authorities</p>
                </div>
                
                <div class="stat-item">
                    <h3>92%</h3>
                    <p>of students feel more secure knowing confidential reporting options exist</p>
                </div>
            </div>
            
            <p style="margin-top: 2rem; opacity: 0.8; font-size: 0.9rem;">
                <i class="fas fa-info-circle"></i> Based on 2023 Campus Digital Safety Survey of 5,000+ students across 50 institutions
            </p>
        </div>
    </section>

    <!-- Educational Resources -->
    <section class="resource-section" id="educational">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h2 class="section-title">Educational Materials</h2>
            </div>
            
            <div class="resource-grid">
                <div class="resource-card" data-category="educational">
                    <span class="resource-type">Training Module</span>
                    <h3 class="resource-title">Bystander Intervention Online</h3>
                    <p class="resource-description">Learn how to safely intervene when you witness digital harassment. This interactive module teaches practical strategies for supporting peers and disrupting harmful behavior online.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="fas fa-certificate"></i> Certificate Available</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-play"></i> Start Training
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="educational">
                    <span class="resource-type">Faculty Guide</span>
                    <h3 class="resource-title">Supporting Students Experiencing TF-GBV</h3>
                    <p class="resource-description">Resource for faculty and staff on recognizing signs of digital harm, responding appropriately, and connecting students with support services while maintaining boundaries.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="far fa-file-pdf"></i> PDF Download</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-download"></i> Download Guide
                        </a>
                    </div>
                </div>
                
                <div class="resource-card" data-category="educational">
                    <span class="resource-type">Research Brief</span>
                    <h3 class="resource-title">Emerging Trends in TF-GBV</h3>
                    <p class="resource-description">Latest research on new forms of digital harm, including AI-facilitated abuse, deepfakes, and emerging platform risks. Updated quarterly with current data.</p>
                    <div class="resource-details">
                        <span class="resource-length"><i class="far fa-clock"></i> Quarterly Updates</span>
                        <a href="#" class="btn-resource">
                            <i class="fas fa-chart-line"></i> View Research
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- External Resources -->
    <section class="external-resources">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-external-link-alt"></i>
                </div>
                <h2 class="section-title">External Resources & Partners</h2>
            </div>
            
            <div class="external-grid">
                <div class="external-card">
                    <h4>Cyber Civil Rights Initiative</h4>
                    <p>National organization providing crisis assistance and advocacy for victims of non-consensual pornography and online harassment.</p>
                    <a href="https://www.cybercivilrights.org" target="_blank" class="external-link">
                        <i class="fas fa-external-link-alt"></i> Visit Website
                    </a>
                </div>
                
                <div class="external-card">
                    <h4>Without My Consent</h4>
                    <p>Legal resources and information for victims of online harassment, including state-by-state legal guides and attorney referrals.</p>
                    <a href="https://www.withoutmyconsent.org" target="_blank" class="external-link">
                        <i class="fas fa-external-link-alt"></i> Visit Website
                    </a>
                </div>
                
                <div class="external-card">
                    <h4>HeartMob</h4>
                    <p>Platform that provides real-time support to people experiencing online harassment through a community of allies.</p>
                    <a href="https://iheartmob.org" target="_blank" class="external-link">
                        <i class="fas fa-external-link-alt"></i> Visit Website
                    </a>
                </div>
                
                <div class="external-card">
                    <h4>Crash Override Network</h4>
                    <p>Resource center for victims of online harassment, including toolkits, advocacy, and crisis assistance.</p>
                    <a href="https://www.crashoverridenetwork.com" target="_blank" class="external-link">
                        <i class="fas fa-external-link-alt"></i> Visit Website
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
        
        // Category filtering
        const categoryBtns = document.querySelectorAll('.category-btn');
        const resourceCards = document.querySelectorAll('.resource-card');
        
        categoryBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Update active button
                categoryBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                const category = btn.getAttribute('data-category');
                
                // Filter resources
                resourceCards.forEach(card => {
                    if (category === 'all') {
                        card.style.display = 'flex';
                    } else {
                        const cardCategory = card.getAttribute('data-category');
                        if (cardCategory === category) {
                            card.style.display = 'flex';
                        } else {
                            card.style.display = 'none';
                        }
                    }
                });
                
                // Scroll to relevant section
                if (category !== 'all') {
                    const section = document.getElementById(category);
                    if (section) {
                        section.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
        
        // Resource button actions
        document.querySelectorAll('.btn-resource').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const action = this.textContent.trim();
                
                if (action.includes('Read') || action.includes('Watch') || action.includes('Learn')) {
                    alert('This would open the full resource in a new window or expand the content in-place. In a live platform, resources would include full text, videos, or interactive modules.');
                } else if (action.includes('Download')) {
                    alert('Download simulation: This would initiate a file download. In a live platform, this would download PDF guides, workbooks, or other resources.');
                } else if (action.includes('Launch') || action.includes('Navigate') || action.includes('Start')) {
                    alert('Tool/Module simulation: This would launch an interactive tool or training module. In a live platform, this would open interactive assessments, planners, or training courses.');
                }
            });
        });
        
        // Download item actions
        document.querySelectorAll('.download-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const title = this.querySelector('h4').textContent;
                alert(`Download simulation: "${title}" would download to your device. In a live platform, this would be a PDF, worksheet, or other downloadable resource.`);
            });
        });
        
        // External link confirmation
        document.querySelectorAll('.external-link').forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('You are about to leave SafeCampus Digital Protection Suite and visit an external website. Continue?')) {
                    e.preventDefault();
                }
            });
        });
        
        // Policy link actions
        document.querySelectorAll('.policy-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const policyName = this.textContent.trim();
                alert(`Policy simulation: "${policyName}" would open the full policy document. In a live platform, this would display the complete campus policy with search and navigation features.`);
            });
        });
        
        // Check if user is logged in
        const isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
        if (isLoggedIn) {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            // Update navbar if needed
        }
    </script>
</body>
</html>