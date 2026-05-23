<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$user_filter = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where = [];
$params = [];

if ($action_filter && $action_filter !== 'all') {
    $where[] = "l.action = :action";
    $params[':action'] = $action_filter;
}

if ($user_filter && $user_filter !== 'all') {
    $where[] = "l.user_id = :user_id";
    $params[':user_id'] = $user_filter;
}

if ($date_from) {
    $where[] = "DATE(l.timestamp) >= :date_from";
    $params[':date_from'] = $date_from;
}

if ($date_to) {
    $where[] = "DATE(l.timestamp) <= :date_to";
    $params[':date_to'] = $date_to;
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM system_logs l $where_sql";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_logs = $stmt->fetch()['total'] ?? 0;
$total_pages = ceil($total_logs / $limit);

// FIXED: Get logs with proper named parameter binding
$logs_sql = "SELECT l.*, u.first_name, u.last_name, u.email
             FROM system_logs l
             LEFT JOIN users u ON l.user_id = u.id
             $where_sql
             ORDER BY l.timestamp DESC
             LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($logs_sql);

// Bind all parameters (including LIMIT and OFFSET)
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// Bind LIMIT and OFFSET as integers
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$logs = $stmt->fetchAll();

// Get unique actions for filter
$actions = $db->query("SELECT DISTINCT action FROM system_logs WHERE action IS NOT NULL ORDER BY action")->fetchAll();

// Get users for filter
$users = $db->query("SELECT DISTINCT u.id, u.first_name, u.last_name FROM system_logs l JOIN users u ON l.user_id = u.id ORDER BY u.first_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --secondary: #7c3aed;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --border: #e2e8f0;
            --radius: 12px;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .dashboard-content {
            padding: 2rem 0;
            background: var(--light);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        
        .dashboard-header {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        
        .dashboard-header h1 {
            font-size: 1.8rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .dashboard-header p {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .logs-container {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        .logs-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .logs-table th {
            padding: 1.25rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            background: var(--light);
            border-bottom: 2px solid var(--border);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .logs-table td {
            padding: 1.25rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }
        
        .log-row {
            transition: background 0.2s ease;
        }
        
        .log-row:hover {
            background: #f8fafc;
        }
        
        .log-timestamp {
            color: var(--gray);
            font-family: 'SF Mono', 'Monaco', 'Inconsolata', monospace;
            font-size: 0.85rem;
            white-space: nowrap;
        }
        
        .log-action {
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .action-login { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .action-logout { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .action-create { background: rgba(79, 70, 229, 0.1); color: var(--primary); }
        .action-update { background: rgba(124, 58, 237, 0.1); color: var(--secondary); }
        .action-delete { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .action-error { background: var(--danger); color: white; font-weight: bold; }
        
        .log-user {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .log-details {
            max-width: 300px;
            word-wrap: break-word;
            line-height: 1.5;
        }
        
        .ip-address {
            font-family: 'SF Mono', 'Monaco', 'Inconsolata', monospace;
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .filters-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .filter-select, .filter-input {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
            background: white;
        }
        
        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .filter-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }
        
        .btn-reset {
            padding: 0.75rem 1.5rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-reset:hover {
            background: var(--light);
            border-color: var(--danger);
            color: var(--danger);
        }
        
        .btn-filter {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            background: var(--primary);
            color: white;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-filter:hover {
            background: var(--primary-dark);
        }
        
        .export-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .btn-export-logs {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--primary);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        
        .btn-export-logs:hover {
            background: var(--primary-dark);
        }
        
        .btn-clear-logs {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            background: var(--danger);
            color: white;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-clear-logs:hover {
            background: #dc2626;
        }
        
        .log-level {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .level-info { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .level-warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .level-error { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .level-critical { background: var(--danger); color: white; }
        
        .no-logs {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gray);
        }
        
        .no-logs i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }
        
        .no-logs h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            background: var(--light);
            border-top: 1px solid var(--border);
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: white;
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .page-link:hover {
            background: var(--light);
            border-color: var(--primary);
            color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .logs-table {
                display: block;
                overflow-x: auto;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .export-actions {
                flex-direction: column;
            }
            
            .pagination {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- System Logs -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-clipboard-list"></i> System Logs</h1>
                <p>Audit trail of system activities and events</p>
            </div>
            
            <!-- Export Actions -->
            <div class="export-actions">
                <a href="export-logs.php?<?php echo http_build_query($_GET); ?>" 
                   class="btn-export-logs" target="_blank">
                    <i class="fas fa-download"></i> Export Logs
                </a>
                <button type="button" class="btn-clear-logs" onclick="confirmClearLogs()">
                    <i class="fas fa-trash"></i> Clear Old Logs
                </button>
            </div>
            
            <!-- Filters -->
            <div class="filters-card">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="action">Action Type</label>
                            <select name="action" id="action" class="filter-select">
                                <option value="all">All Actions</option>
                                <?php foreach ($actions as $action): ?>
                                <option value="<?php echo htmlspecialchars($action['action']); ?>"
                                    <?php echo $action_filter === $action['action'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($action['action']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="user_id">User</label>
                            <select name="user_id" id="user_id" class="filter-select">
                                <option value="all">All Users</option>
                                <?php foreach ($users as $user_row): ?>
                                <option value="<?php echo $user_row['id']; ?>"
                                    <?php echo $user_filter == $user_row['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user_row['first_name'] . ' ' . $user_row['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_from">Date From</label>
                            <input type="date" name="date_from" id="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>" 
                                   class="filter-input">
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_to">Date To</label>
                            <input type="date" name="date_to" id="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>" 
                                   class="filter-input">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <a href="system-logs.php" class="btn-reset">Reset</a>
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Logs Table -->
            <div class="logs-container">
                <?php if (empty($logs)): ?>
                <div class="no-logs">
                    <i class="fas fa-inbox"></i>
                    <h3>No logs found</h3>
                    <p>No system logs match your filters.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="logs-table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Action</th>
                                <th>User</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Level</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                            <tr class="log-row">
                                <td class="log-timestamp">
                                    <?php echo date('Y-m-d H:i:s', strtotime($log['timestamp'])); ?>
                                </td>
                                <td>
                                    <?php 
                                    $action_prefix = explode('_', $log['action'])[0] ?? '';
                                    $action_class = '';
                                    if (strpos($log['action'], 'login') !== false) {
                                        $action_class = 'login';
                                    } elseif (strpos($log['action'], 'logout') !== false) {
                                        $action_class = 'logout';
                                    } elseif (strpos($log['action'], 'create') !== false || strpos($log['action'], 'insert') !== false) {
                                        $action_class = 'create';
                                    } elseif (strpos($log['action'], 'update') !== false || strpos($log['action'], 'edit') !== false) {
                                        $action_class = 'update';
                                    } elseif (strpos($log['action'], 'delete') !== false || strpos($log['action'], 'remove') !== false) {
                                        $action_class = 'delete';
                                    } elseif (strpos($log['action'], 'error') !== false || strpos($log['action'], 'fail') !== false) {
                                        $action_class = 'error';
                                    }
                                    ?>
                                    <span class="log-action action-<?php echo $action_class; ?>">
                                        <?php echo htmlspecialchars($log['action']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($log['first_name']): ?>
                                    <div class="log-user">
                                        <div class="user-avatar-small">
                                            <?php echo strtoupper(substr($log['first_name'] ?? '', 0, 1) . substr($log['last_name'] ?? '', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <?php echo htmlspecialchars(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')); ?>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span style="color: var(--gray);">System</span>
                                    <?php endif; ?>
                                </td>
                                <td class="log-details">
                                    <?php echo htmlspecialchars($log['details'] ?? 'No details'); ?>
                                </td>
                                <td>
                                    <span class="ip-address">
                                        <?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $level = 'info';
                                    $action_lower = strtolower($log['action'] ?? '');
                                    if (strpos($action_lower, 'error') !== false || strpos($action_lower, 'fail') !== false) {
                                        $level = strpos($action_lower, 'critical') !== false ? 'critical' : 'error';
                                    } elseif (strpos($action_lower, 'warning') !== false || strpos($action_lower, 'alert') !== false) {
                                        $level = 'warning';
                                    }
                                    ?>
                                    <span class="log-level level-<?php echo $level; ?>">
                                        <?php echo ucfirst($level); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                       class="page-link">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <?php else: ?>
                    <span></span>
                    <?php endif; ?>
                    
                    <span style="color: var(--gray); font-size: 0.9rem;">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        (<?php echo $total_logs; ?> total logs)
                    </span>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                       class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php else: ?>
                    <span></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        function confirmClearLogs() {
            if (confirm('Are you sure you want to clear logs older than 30 days?\nThis action cannot be undone.')) {
                window.location.href = 'clear-logs.php';
            }
        }
        
        // Set max date for date_to as today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateToInput = document.getElementById('date_to');
            if (dateToInput && !dateToInput.value) {
                dateToInput.value = today;
            }
        });
    </script>
</body>
</html>