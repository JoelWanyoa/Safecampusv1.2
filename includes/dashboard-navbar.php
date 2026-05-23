<?php
// Start session if not already started
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// Only regular users should continue to this page
require_once 'config/database.php'; // Adjust path to your database config
require_once 'includes/session.php';

$database = new Database();
$db = $database->getConnection();


// Get current user from database
$user = getCurrentUser($db);

?>
<nav class="navbar">
    <div class="container navbar-container">
        <a href="dashboard.php" class="logo">
            <div class="logo-icon">
                <img src="assets/images/logo.png" alt="Logo" class="logo-img" width="80">
            </div>
            &nbsp; 
            <span class="logo-text">SCDPS Dashboard</span>
        </a>
        
        <div class="nav-links" id="navLinks">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="./detection.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'detection.php' ? 'active' : ''; ?>">
                <i class="fas fa-robot"></i> CampusSafeAI
            </a>
            <a href="./report.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'report.php' ? 'active' : ''; ?>">
                <i class="fas fa-flag"></i> SafeLine247
            </a>
            
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="admin/dashboard.php" class="nav-link">
                    <i class="fas fa-user-shield"></i> Admin Panel
                </a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'counselor'): ?>
                <a href="counselor/dashboard.php" class="nav-link">
                    <i class="fas fa-headset"></i> Counselor Panel
                </a>
            <?php endif; ?>
        </div>
        
        <div class="nav-actions">
            <div class="user-menu">
                <div class="user-avatar">
                    <?php
                    // Get initials from session data (now populated by getCurrentUser function)
                    $firstInitial = isset($user['first_name']) && !empty($user['first_name']) 
                        ? substr($user['first_name'], 0, 1) 
                        : 'U';
                    
                    $lastInitial = isset($user['last_name']) && !empty($user['last_name']) 
                        ? substr($user['last_name'], 0, 1) 
                        : '';
                    
                    $initials = $firstInitial . $lastInitial;
                    echo strtoupper($initials);
                    ?>
                </div>
                <div class="dropdown">
                    <button class="dropdown-toggle" id="userDropdown">
                        <span><?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-name">
                                    <?php 
                                    $fullName = '';
                                    if (isset($user['first_name']) && isset($user['last_name'])) {
                                        $fullName = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
                                    } elseif (isset($user['first_name'])) {
                                        $fullName = htmlspecialchars($user['first_name']);
                                    } else {
                                        $fullName = 'User';
                                    }
                                    echo $fullName;
                                    ?>
                                </div>
                                <div class="user-email"><?php echo htmlspecialchars($user['email'] ?? 'No email provided'); ?></div>
                            </div>
                        </div>
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="reports.php" class="dropdown-item">
                            <i class="fas fa-file-alt"></i> My Reports
                        </a>
                        <a href="settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="api/logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<style>
/* Dropdown Styles for Dashboard Navbar */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-toggle {
    background: none;
    border: none;
    color: var(--dark);
    font-family: inherit;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.dropdown-toggle:hover {
    background: rgba(13, 148, 136, 0.1);
}

.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    min-width: 250px;
    display: none;
    z-index: 1000;
    border: 1px solid #e2e8f0;
    margin-top: 0.5rem;
    overflow: hidden;
}

.dropdown-menu.show {
    display: block;
    animation: fadeIn 0.2s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.dropdown-header {
    padding: 1rem;
    background: var(--gradient-primary);
    color: white;
}

.user-info .user-name {
    font-weight: 600;
    margin-bottom: 0.2rem;
}

.user-info .user-email {
    font-size: 0.85rem;
    opacity: 0.9;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1rem;
    color: var(--dark);
    text-decoration: none;
    transition: all 0.3s ease;
    border-bottom: 1px solid #f1f5f9;
}

.dropdown-item:last-child {
    border-bottom: none;
}

.dropdown-item:hover {
    background: rgba(13, 148, 136, 0.05);
    color: var(--primary);
}

.dropdown-divider {
    height: 1px;
    background: #e2e8f0;
    margin: 0.5rem 0;
}

/* Mobile adjustments */
@media (max-width: 768px) {
    .dropdown-menu {
        position: fixed;
        top: auto;
        bottom: 0;
        left: 0;
        right: 0;
        width: 100%;
        border-radius: 20px 20px 0 0;
        max-height: 80vh;
        overflow-y: auto;
    }
    
    .dropdown-toggle span {
        display: none;
    }
    
    .dropdown-toggle {
        padding: 0.5rem;
        background: rgba(13, 148, 136, 0.1);
        border-radius: 8px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownToggle = document.getElementById('userDropdown');
    const dropdownMenu = document.getElementById('dropdownMenu');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navLinks = document.getElementById('navLinks');
    
    // User dropdown toggle
    if (dropdownToggle && dropdownMenu) {
        dropdownToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
            }
        });
        
        // Initialize user avatar color
        const avatar = document.querySelector('.user-avatar');
        if (avatar) {
            const colors = ['#0d9488', '#7c3aed', '#10b981', '#f59e0b'];
            const initials = avatar.textContent.trim();
            if (initials) {
                const hash = Array.from(initials).reduce((acc, char) => acc + char.charCodeAt(0), 0);
                const colorIndex = hash % colors.length;
                avatar.style.background = colors[colorIndex];
                avatar.style.color = 'white';
            }
        }
    }
    
    // Mobile menu toggle
    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.style.display = navLinks.style.display === 'flex' ? 'none' : 'flex';
            mobileMenuBtn.innerHTML = navLinks.style.display === 'flex' 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
            
            // Close dropdown if open
            if (dropdownMenu) {
                dropdownMenu.classList.remove('show');
            }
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
});
</script>