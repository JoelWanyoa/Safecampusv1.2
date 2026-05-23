<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user has specific role
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($role)) {
        return in_array($_SESSION['user_role'], $role);
    }
    
    return $_SESSION['user_role'] === $role;
}

// Check if user is admin
function isAdmin() {
    return hasRole('admin');
}

// Check if user is counselor or admin
function isCounselorOrAdmin() {
    return hasRole(['counselor', 'admin']);
}

// Check if user is regular user
function isRegularUser() {
    return hasRole('user');
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user role
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Get current user data
function getCurrentUser($db) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return null;
    }
}

// Initialize session variables if not set
function initSessionVariables() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = null;
    }
    if (!isset($_SESSION['user_name'])) {
        $_SESSION['user_name'] = null;
    }
    if (!isset($_SESSION['user_email'])) {
        $_SESSION['user_email'] = null;
    }
    if (!isset($_SESSION['user_role'])) {
        $_SESSION['user_role'] = 'guest';
    }
    if (!isset($_SESSION['user_specialization'])) {
        $_SESSION['user_specialization'] = null;
    }
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    }
}

// Call initSessionVariables to ensure all variables exist
initSessionVariables();

// Helper function to check if a table exists
function tableExists($db, $tableName) {
    try {
        $result = $db->query("SELECT 1 FROM $tableName LIMIT 1");
        return $result !== false;
    } catch (Exception $e) {
        return false;
    }
}

// Helper function to check if a column exists
function columnExists($db, $tableName, $columnName) {
    try {
        $stmt = $db->prepare("SHOW COLUMNS FROM $tableName LIKE ?");
        $stmt->execute([$columnName]);
        return $stmt->fetch() !== false;
    } catch (Exception $e) {
        return false;
    }
}

// Login function
function login($user_data) {
    $_SESSION['user_id'] = $user_data['id'];
    $_SESSION['user_name'] = $user_data['first_name'] . ' ' . $user_data['last_name'];
    $_SESSION['user_email'] = $user_data['email'];
    $_SESSION['user_role'] = $user_data['role'] ?? 'user';
    $_SESSION['user_specialization'] = $user_data['specialization'] ?? '';
    $_SESSION['last_activity'] = time();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

// Logout function
function logout() {
    // Clear all session variables
    $_SESSION = array();
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    // Also output JavaScript to clear local storage
    echo '<script>
        localStorage.removeItem("user");
        localStorage.removeItem("token");
        localStorage.removeItem("isLoggedIn");
        localStorage.removeItem("user_role");
        localStorage.removeItem("user_reports");
    </script>';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
    
    // Check session timeout (30 minutes)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        logout();
        header("Location: login.php?timeout=1");
        exit();
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

// Redirect if not authorized
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        header("Location: unauthorized.php");
        exit();
    }
}

// Require counselor or admin access
function requireCounselorOrAdmin() {
    requireLogin();
    
    if (!isCounselorOrAdmin()) {
        header("Location: unauthorized.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    requireRole('admin');
}

// Check if user can access a specific report
function canAccessReport($db, $report_id, $user_id, $user_role) {
    $query = "SELECT r.* FROM reports r 
              WHERE r.id = :report_id 
              AND (r.user_id = :user_id 
                   OR r.contact_email = (SELECT email FROM users WHERE id = :user_id) 
                   OR :user_role IN ('counselor', 'admin'))";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':report_id', $report_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_role', $user_role, PDO::PARAM_STR);
    $stmt->execute();
    
    return $stmt->rowCount() > 0;
}

// Log user activity
function logActivity($db, $user_id, $activity_type, $description, $resource_type = null, $resource_id = null) {
    if (!tableExists($db, 'activity_logs')) {
        return; // Silently skip if table doesn't exist
    }
    
    try {
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, activity_type, description, resource_type, resource_id, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt->execute([$user_id, $activity_type, $description, $resource_type, $resource_id, $ip_address]);
    } catch (Exception $e) {
        error_log("Error logging activity: " . $e->getMessage());
    }
}

// Check if user is assigned to a report
function isAssignedToReport($db, $report_id, $user_id) {
    if (!tableExists($db, 'counselor_assignments')) {
        return false;
    }
    
    try {
        $stmt = $db->prepare("
            SELECT * FROM counselor_assignments 
            WHERE report_id = ? AND counselor_id = ? AND status = 'active'
        ");
        $stmt->execute([$report_id, $user_id]);
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Error checking report assignment: " . $e->getMessage());
        return false;
    }
}

/**
 * Execute a prepared statement with LIMIT and OFFSET parameters
 * @param PDO $db Database connection
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for the WHERE clause
 * @param int $limit LIMIT value
 * @param int $offset OFFSET value
 * @return PDOStatement
 */
function executeQueryWithLimit($db, $sql, $params = [], $limit = 20, $offset = 0) {
    $stmt = $db->prepare($sql);
    
    // Add LIMIT and OFFSET as separate parameters with PDO::PARAM_INT
    $all_params = $params;
    $all_params[] = $limit;
    $all_params[] = $offset;
    
    // Bind parameters with proper types
    for ($i = 0; $i < count($all_params); $i++) {
        if ($i >= count($params)) {
            // These are the LIMIT and OFFSET parameters - bind as integers
            $stmt->bindValue($i + 1, $all_params[$i], PDO::PARAM_INT);
        } else {
            $stmt->bindValue($i + 1, $all_params[$i]);
        }
    }
    
    $stmt->execute();
    return $stmt;
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Get user's full name
function getUserFullName($db, $user_id) {
    try {
        $stmt = $db->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            return $user['first_name'] . ' ' . $user['last_name'];
        }
        return 'Unknown User';
    } catch (Exception $e) {
        error_log("Error getting user name: " . $e->getMessage());
        return 'Unknown User';
    }
}

// Check if user has permission to view report
function canViewReport($db, $report_id) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_id = getCurrentUserId();
    $user_role = getCurrentUserRole();
    
    return canAccessReport($db, $report_id, $user_id, $user_role);
}

// Redirect with message
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
    header("Location: $url");
    exit();
}

// Get flash message and clear it
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Display flash message
function displayFlashMessage() {
    $message = getFlashMessage();
    if ($message) {
        $type = $message['type'];
        $text = $message['message'];
        
        $alert_class = '';
        $icon = '';
        
        switch ($type) {
            case 'success':
                $alert_class = 'alert-success';
                $icon = 'check-circle';
                break;
            case 'error':
                $alert_class = 'alert-error';
                $icon = 'exclamation-circle';
                break;
            case 'warning':
                $alert_class = 'alert-warning';
                $icon = 'exclamation-triangle';
                break;
            case 'info':
                $alert_class = 'alert-info';
                $icon = 'info-circle';
                break;
        }
        
        echo '<div class="alert ' . $alert_class . '">';
        echo '<i class="fas fa-' . $icon . '"></i> ' . $text;
        echo '</div>';
    }
}
?>