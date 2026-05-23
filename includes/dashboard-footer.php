<footer class="dashboard-footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <i class="fas fa-shield-alt"></i>
                    <span>SCDPS Dashboard</span>
                </div>
                <p class="footer-description">
                    Your personal safety and reporting dashboard. All data is encrypted and confidential.
                </p>
            </div>
            
            <div class="footer-section">
                <h4>Quick Actions</h4>
                <ul class="footer-links">
                    <li><a href="dashboard.php">Dashboard Home</a></li>
                    <li><a href="../report.php">Make New Report</a></li>
                    <li><a href="../detection.php">Analyze Content</a></li>
                    <li><a href="reports.php">View My Reports</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Support</h4>
                <ul class="footer-links">
                    <li><a href="../help.php">Emergency Help</a></li>
                    <li><a href="../help.php#counseling">Crisis Counseling</a></li>
                    <li><a href="../help.php#live-chat">Live Chat Support</a></li>
                    <li><a href="../help.php#faq">FAQ</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Legal & Privacy</h4>
                <ul class="footer-links">
                    <li><a href="../privacy.php">Privacy Policy</a></li>
                    <li><a href="../terms.php">Terms of Service</a></li>
                    <li><a href="../confidentiality.php">Confidentiality</a></li>
                    <li><a href="../data-protection.php">Data Protection</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> SafeCampus Digital Protection Suite. User dashboard v1.0</p>
            <p class="footer-note">
                <i class="fas fa-lock"></i> Secure Connection • 
                <i class="fas fa-user-shield"></i> Encrypted Data • 
                <i class="fas fa-history"></i> Last Login: <?php echo date('M d, Y H:i'); ?>
            </p>
        </div>
    </div>
</footer>

<style>
.dashboard-footer {
    background: var(--dark);
    color: white;
    padding: 3rem 0 2rem;
    margin-top: 4rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.footer-section .footer-logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
    font-weight: 700;
    font-size: 1.2rem;
}

.footer-section .footer-logo i {
    color: var(--primary);
    font-size: 1.5rem;
}

.footer-description {
    color: #cbd5e1;
    font-size: 0.9rem;
    line-height: 1.5;
}

.footer-section h4 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 1rem;
    color: white;
}

.footer-section ul {
    list-style: none;
}

.footer-section ul li {
    margin-bottom: 0.5rem;
}

.footer-section ul li a {
    color: #cbd5e1;
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.3s ease;
}

.footer-section ul li a:hover {
    color: white;
    text-decoration: underline;
}

.footer-bottom {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 2rem;
    text-align: center;
    color: #94a3b8;
    font-size: 0.9rem;
}

.footer-note {
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
    font-size: 0.85rem;
}

.footer-note i {
    color: var(--primary);
}

@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .footer-note {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>