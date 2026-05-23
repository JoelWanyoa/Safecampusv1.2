<?php
// This file should be included in all counselor pages
// It provides consistent navigation across the counselor dashboard

// Check if user data is available
if (!isset($current_user) && isset($user)) {
    $current_user = $user;
}

if (!isset($current_user)) {
    // Try to get user from session
    require_once '../includes/session.php';
    require_once '../config/database.php';
    if (isLoggedIn()) {
        $database = new Database();
        $db = $database->getConnection();
        $current_user = getCurrentUser($db);
    }
}
?>
<nav class="navbar">
    <div class="container navbar-container">
        <a href="../index.php" class="logo">
            <div class="logo-icon">
    <img src="../assets/images/logo.png" alt="Logo" class="logo-img" width="80">
</div>
&nbsp; 
            <span class="logo-text">SCDPS Counselor - Samburu TVC Edition</span>
        </a>
        
        <div class="nav-links" id="navLinks">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="my-reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my-reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-tasks"></i> My Reports
            </a>
            <a href="available-reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'available-reports.php' ? 'active' : ''; ?>">
                <i class="fas fa-search"></i> Available Reports
            </a>
            <a href="calendar.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'calendar.php' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Calendar
            </a>
            <a href="case-notes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'case-notes.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-medical"></i> Case Notes
            </a>
            <a href="resources.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'resources.php' ? 'active' : ''; ?>">
                <i class="fas fa-life-ring"></i> Resources
            </a>
            <a href="profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i> Profile
            </a>
        </div>
        
        <div class="nav-actions" id="userMenu">
            <div class="user-menu">
                <div class="user-avatar" id="userAvatar">
                    <?php if (isset($current_user) && !empty($current_user['first_name']) && !empty($current_user['last_name'])): ?>
                        <?php
                        $initials = substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1);
                        echo strtoupper($initials);
                        ?>
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="user-info" style="margin-right: 1rem;">
                    <?php if (isset($current_user)): ?>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--primary);">
                            <?php 
                            $role_display = 'Counselor';
                            if (isset($current_user['role'])) {
                                if ($current_user['role'] == 'admin') {
                                    $role_display = 'Administrator';
                                } elseif ($current_user['role'] == 'counselor') {
                                    $role_display = 'Counselor';
                                } elseif ($current_user['role'] == 'student') {
                                    $role_display = 'Student';
                                }
                            }
                            echo $role_display;
                            ?>
                        </div>
                    <?php else: ?>
                        <div style="font-weight: 600;">Guest User</div>
                        <div style="font-size: 0.8rem; color: var(--primary);">Not logged in</div>
                    <?php endif; ?>
                </div>
                <a href="../api/logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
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
    
    // Initialize user avatar color
    document.addEventListener('DOMContentLoaded', function() {
        const avatar = document.getElementById('userAvatar');
        if (avatar) {
            avatar.style.background = 'var(--secondary)';
        }
    });
</script>