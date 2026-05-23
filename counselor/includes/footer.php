<?php
// This file should be included in all counselor pages
// It provides consistent footer across the counselor dashboard
?>
<footer class="footer">
    <div class="container footer-container">
        <div class="footer-top">
            <div>
                <div class="footer-logo">
                    <div class="footer-logo-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <span class="footer-logo-text">SCDPS - Samburu TVC Edition Counselor Portal</span>
                </div>
                <p class="footer-description">Counselor interface for SafeCampus Digital Protection Suite</p>
            </div>
            
            <div>
                <h3 class="footer-title">Counselor Links</h3>
                <ul class="footer-links">
                    <li><a href="dashboard.php" class="footer-link">Dashboard</a></li>
                    <li><a href="my-reports.php" class="footer-link">My Reports</a></li>
                    <li><a href="available-reports.php" class="footer-link">Available Reports</a></li>
                    <li><a href="resources.php" class="footer-link">Counseling Resources</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="footer-title">Support</h3>
                <ul class="footer-links">
                    <li><a href="calendar.php" class="footer-link">Schedule Sessions</a></li>
                    <li><a href="case-notes.php" class="footer-link">Case Management</a></li>
                    <li><a href="profile.php" class="footer-link">My Profile</a></li>
                    <li><a href="../help.php" class="footer-link">Help & Training</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="footer-title">Emergency</h3>
                <ul class="footer-links">
                    <li><a href="tel:0115825172" class="footer-link">Emergency Line: 0115825172</a></li>
                    <li><a href="../help.php" class="footer-link">Campus Security</a></li>
                    <li><a href="mailto:info@samburutechnical.ac.ke" class="footer-link">Counselor Support</a></li>
                    <li><a href="../help.php" class="footer-link">Urgent Cases</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2023 SafeCampus Digital Protection Suite. Counselor Portal v1.0 | 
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