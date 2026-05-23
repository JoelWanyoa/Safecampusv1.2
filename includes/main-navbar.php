
<nav class="navbar">
    <div class="container navbar-container">
        <a href="index.php" class="logo">
            <div class="logo-icon">
    <img src="assets/images/logo.png" alt="Logo" class="logo-img" width="80">
</div>
&nbsp; 
            <span class="logo-text">SCDPS - Samburu TVC Edition</span>
        </a>
        
        <div class="nav-links" id="navLinks">
            <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">Home</a>
            <!-- <a href="detection.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'detection.php' ? 'active' : ''; ?>">CampusSafeAI</a>
            <a href="report.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'report.php' ? 'active' : ''; ?>">SafeLine247</a> -->
            <a href="help.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'help.php' ? 'active' : ''; ?>">Get Help</a>
            <a href="resources.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'resources.php' ? 'active' : ''; ?>">Resources</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <?php endif; ?>
        </div>
        
        <div class="nav-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php
                        $initials = '';
                        if (isset($_SESSION['first_name']) && isset($_SESSION['last_name'])) {
                            $initials = substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1);
                            echo strtoupper($initials);
                        }
                        ?>
                    </div>
                    <a href="api/logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="signup.php" class="btn-signup">
                    <i class="fas fa-user-plus"></i> Sign Up
                </a>
            <?php endif; ?>
        </div>
        
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<script>
// Mobile menu toggle for main navbar
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navLinks = document.getElementById('navLinks');
    
    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.style.display = navLinks.style.display === 'flex' ? 'none' : 'flex';
            mobileMenuBtn.innerHTML = navLinks.style.display === 'flex' 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
        
        // Close menu when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && 
                !navLinks.contains(e.target) && 
                !mobileMenuBtn.contains(e.target) &&
                navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
                mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
            }
        });
    }
    
    // Initialize user avatar color
    const avatar = document.querySelector('.user-avatar');
    if (avatar) {
        const colors = [
            '#0d9488', // primary
            '#7c3aed', // secondary
            '#10b981', // success
            '#f59e0b'  // warning
        ];
        const initials = avatar.textContent.trim();
        if (initials) {
            const hash = Array.from(initials).reduce((acc, char) => acc + char.charCodeAt(0), 0);
            const colorIndex = hash % colors.length;
            avatar.style.background = colors[colorIndex];
            avatar.style.color = 'white';
        }
    }
});
</script>