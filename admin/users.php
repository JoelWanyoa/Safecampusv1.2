<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filters
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$where = [];
$params = [];

if ($role_filter && $role_filter !== 'all') {
    $where[] = "role = ?";
    $params[] = $role_filter;
}

if ($status_filter && $status_filter !== 'all') {
    $where[] = "is_active = ?";
    $params[] = ($status_filter === 'active' ? 1 : 0);
}

if ($search) {
    $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_users = $stmt->fetch()['total'];
$total_pages = ceil($total_users / $limit);

// Get users
// Get users
$users_sql = "SELECT * FROM users $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($users_sql);

// Bind parameters with explicit types
$param_index = 1;
foreach ($params as $param) {
    $stmt->bindValue($param_index++, $param, is_numeric($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
}

// Bind LIMIT and OFFSET as integers
$stmt->bindValue($param_index++, $limit, PDO::PARAM_INT);
$stmt->bindValue($param_index++, $offset, PDO::PARAM_INT);

$stmt->execute();
$users = $stmt->fetchAll();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $user_id = $_POST['user_id'];
        $action = $_POST['action'];
        
        $new_status = $action === 'activate' ? 1 : 0;
        $stmt = $db->prepare("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        
        // Log the action
        $action_text = $action === 'activate' ? 'activated' : 'deactivated';
        $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
            ->execute([$user['id'], 'user_status_change', "User ID: $user_id, Action: $action_text"]);
        
        header("Location: users.php?updated=1");
        exit();
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Check if user has reports
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM reports WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $has_reports = $stmt->fetch()['count'] > 0;
        
        if ($has_reports) {
            header("Location: users.php?error=cannot_delete_user_with_reports");
            exit();
        }
        
        $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$user_id]);
        
        // Log the action
        $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
            ->execute([$user['id'], 'user_deleted', "User ID: $user_id deleted"]);
        
        header("Location: users.php?deleted=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .search-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .search-form {
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 1rem;
            align-items: end;
        }
        
        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
            }
        }
        
        .search-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .search-input {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
            width: 100%;
        }
        
        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--gradient-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .users-table th,
        .users-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .users-table th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .user-email {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-small {
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .btn-edit {
            background: var(--primary);
            color: white;
        }
        
        .btn-deactivate {
            background: var(--warning);
            color: white;
        }
        
        .btn-activate {
            background: var(--success);
            color: white;
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
        }
        
        .btn-add-user {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.5rem;
            background: var(--success);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            float: right;
            margin-bottom: 1rem;
        }
        
        .btn-add-user:hover {
            background: var(--success);
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Users Management -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-users"></i> User Management</h1>
                <p>Manage system users, roles, and permissions</p>
            </div>
            
            <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                User status updated successfully!
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                User deleted successfully!
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?php if ($_GET['error'] === 'cannot_delete_user_with_reports'): ?>
                Cannot delete user with existing reports. Please reassign or delete reports first.
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Search and Filters -->
            <div class="search-section">
                <form method="GET" action="" class="search-form">
                    <div class="search-group">
                        <label for="search">Search Users</label>
                        <input type="text" name="search" id="search" 
                               placeholder="Search by name or email..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="search-input">
                    </div>
                    
                    <div class="search-group">
                        <label for="role">Role</label>
                        <select name="role" id="role" class="search-input">
                            <option value="all">All Roles</option>
                            <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                            <option value="faculty" <?php echo $role_filter === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                            <option value="counselor" <?php echo $role_filter === 'counselor' ? 'selected' : ''; ?>>Counselor</option>
                            <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <div class="search-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="search-input">
                            <option value="all">All Status</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="search-group">
                        <button type="submit" class="btn-filter  btn btn-info">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Add User Button -->
            <a href="add-user.php" class="btn-add-user">
                <i class="fas fa-user-plus"></i> Add New User
            </a>
            
            <!-- Users Table -->
            <div class="dashboard-card">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user_row): 
                            $initials = substr($user_row['first_name'], 0, 1) . substr($user_row['last_name'], 0, 1);
                        ?>
                        <tr>
                            <td>
                                <div class="user-info-cell">
                                    <div class="user-avatar-small">
                                        <?php echo strtoupper($initials); ?>
                                    </div>
                                    <div class="user-details">
                                        <div class="user-name">
                                            <?php echo htmlspecialchars($user_row['first_name'] . ' ' . $user_row['last_name']); ?>
                                        </div>
                                        <div class="user-email">
                                            <?php echo htmlspecialchars($user_row['email']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-badge role-<?php echo $user_row['role']; ?>">
                                    <?php echo ucfirst($user_row['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user_row['is_active']): ?>
                                    <span class="status-active">Active</span>
                                <?php else: ?>
                                    <span class="status-inactive">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user_row['last_login']): ?>
                                    <?php echo date('M d, Y', strtotime($user_row['last_login'])); ?>
                                <?php else: ?>
                                    <span style="color: var(--gray);">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit-user.php?id=<?php echo $user_row['id']; ?>" 
                                       class="btn-small btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <?php if ($user_row['role'] !== 'admin'): ?>
                                        <?php if ($user_row['is_active']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user_row['id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" name="toggle_status" 
                                                    class="btn-small btn-deactivate"
                                                    onclick="return confirm('Deactivate this user?')">
                                                <i class="fas fa-user-slash"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user_row['id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" name="toggle_status" 
                                                    class="btn-small btn-activate"
                                                    onclick="return confirm('Activate this user?')">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($user_row['role'] !== 'admin'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user_row['id']; ?>">
                                            <button type="submit" name="delete_user" 
                                                    class="btn-small btn-delete"
                                                    onclick="return confirm('Delete this user? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                       class="page-link">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                       class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>