<?php if (!isset($user)) {
    require_once '../includes/session.php';
    require_once '../config/database.php';
    requireAdmin();
    $database = new Database();
    $db = $database->getConnection();
    $user = getCurrentUser($db);
} ?>
<nav class="navbar">
    <div class="container navbar-container">
        <a href="../index.php" class="logo">
            <div class="logo-icon">
    <img src="assets/images/logo.png" alt="Logo" class="logo-img" width="80">
</div>
&nbsp; 
            <span class="logo-text">SCDPS Admin - Samburu TVC Edition</span>
        </a>
        
        <div class="nav-links" id="navLinks">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-flag"></i> Reports
            </a>
            <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="counselors.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'counselors.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-md"></i> Counselors
            </a>
            <a href="analytics.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'analytics.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            <a href="settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
        </div>
        
        <div class="nav-actions" id="userMenu">
            <div class="user-menu">
                <div class="user-avatar" id="userAvatar">
                    <?php
                    $initials = substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1);
                    echo strtoupper($initials);
                    ?>
                </div>
                <div class="user-info" style="margin-right: 1rem;">
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                    <div style="font-size: 0.8rem; color: var(--primary);">Administrator</div>
                </div>
                <button id="logoutBtn" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>
        
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<script>
    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navLinks = document.getElementById('navLinks');
    
    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            mobileMenuBtn.innerHTML = navLinks.classList.contains('active') 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
    }
    
    // Logout functionality
    document.getElementById('logoutBtn').addEventListener('click', function() {
        if (confirm('Are you sure you want to log out?')) {
            fetch('../api/logout.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    localStorage.clear();
                    window.location.href = '../login.php';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                localStorage.clear();
                window.location.href = '../login.php';
            });
        }
    });
    
    // Initialize user avatar color
    document.addEventListener('DOMContentLoaded', function() {
        const avatar = document.getElementById('userAvatar');
        if (avatar) {
            avatar.style.background = 'var(--secondary)';
        }
    });
</script>