<footer class="footer">
    <div class="container footer-container">
        <div class="footer-top">
            <div>
                <div class="footer-logo">
                    <div class="footer-logo-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <span class="footer-logo-text">SCDPS - Samburu TVC Edition Admin Panel</span>
                </div>
                <p class="footer-description">Administrative interface for SafeCampus Digital Protection Suite</p>
            </div>
            
            <div>
                <h3 class="footer-title">Admin Links</h3>
                <ul class="footer-links">
                    <li><a href="dashboard.php" class="footer-link">Dashboard</a></li>
                    <li><a href="reports.php" class="footer-link">Report Management</a></li>
                    <li><a href="users.php" class="footer-link">User Management</a></li>
                    <li><a href="analytics.php" class="footer-link">Analytics</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="footer-title">System</h3>
                <ul class="footer-links">
                    <li><a href="system-logs.php" class="footer-link">System Logs</a></li>
                    <li><a href="backup.php" class="footer-link">Backup & Restore</a></li>
                    <li><a href="settings.php" class="footer-link">System Settings</a></li>
                    <li><a href="../help.php" class="footer-link">Help & Support</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="footer-title">Contact</h3>
                <ul class="footer-links">
                    <li><a href="mailto:info@samburutechnical.ac.ke" class="footer-link">info@samburutechnical.ac.ke</a></li>
                    <li><a href="tel:0115825172" class="footer-link">Admin Line: 0115825172</a></li>
                    <li><a href="../help.php" class="footer-link">Technical Support</a></li>
                    <li><a href="../help.php" class="footer-link">Emergency Contacts</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> SafeCampus Digital Protection Suite. Admin Panel v1.0 | 
               <span style="color: var(--success);">
                   <i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle;"></i> 
                   System Status: Operational
               </span>
            </p>
        </div>
    </div>
</footer>
<!-- Toast Notification Container -->
<div id="toastContainer"></div>