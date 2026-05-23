<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get all counselors (including admins)
$counselors = $db->query("SELECT * FROM users WHERE role IN ('counselor', 'admin') ORDER BY created_at DESC")->fetchAll();

// Get counselor statistics
$stats = $db->query("
    SELECT 
        u.id,
        u.first_name,
        u.last_name,
        COUNT(DISTINCT r.id) as total_assigned,
        SUM(CASE WHEN r.status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN r.status IN ('submitted', 'under_review') THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN r.priority = 'high' THEN 1 ELSE 0 END) as high_priority_cases,
        COUNT(DISTINCT cr.id) as total_ratings,
        AVG(cr.rating) as avg_rating
    FROM users u
    LEFT JOIN reports r ON u.id = r.assigned_to
    LEFT JOIN counselor_ratings cr ON u.id = cr.counselor_id
    WHERE u.role IN ('counselor', 'admin')
    GROUP BY u.id
")->fetchAll();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_specialty'])) {
        $counselor_id = $_POST['counselor_id'];
        $specialization = $_POST['specialization'];
        $max_cases = $_POST['max_cases'];
        
        $stmt = $db->prepare("UPDATE users SET specialization = ?, max_cases = ? WHERE id = ?");
        $stmt->execute([$specialization, $max_cases, $counselor_id]);
        
        header("Location: counselors.php?updated=1");
        exit();
    }
    
    if (isset($_POST['toggle_status'])) {
        $counselor_id = $_POST['counselor_id'];
        $current_status = $_POST['current_status'];
        $new_status = $current_status ? 0 : 1;
        
        $stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$new_status, $counselor_id]);
        
        header("Location: counselors.php?status_updated=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counselor Management | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css">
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
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --hover-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .dashboard-content {
            padding: 2rem 0;
            background: #f8fafc;
            min-height: 100vh;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Header Styles */
        .page-header {
            background: white;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-title h1 {
            font-size: 1.8rem;
            color: var(--dark);
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-title h1 i {
            color: var(--primary);
            font-size: 2rem;
        }

        .header-title p {
            color: var(--gray);
            font-size: 0.95rem;
        }

        .header-actions {
            display: flex;
            gap: 0.75rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            box-shadow: 0 4px 6px rgba(79, 70, 229, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(79, 70, 229, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #16a34a 100%);
            color: white;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(16, 185, 129, 0.4);
        }

        .btn-light {
            background: white;
            color: var(--dark);
            border: 1px solid var(--border);
        }

        .btn-light:hover {
            background: var(--light);
            border-color: var(--primary);
        }

        /* Filters */
        .filters-section {
            background: white;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--dark);
        }

        .search-input, .select-input {
            padding: 0.625rem 0.875rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
            background: white;
            width: 100%;
        }

        .search-input:focus, .select-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            margin-bottom: 2rem;
        }

        /* Table Styles */
        .counselors-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .counselors-table thead {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }

        .counselors-table th {
            padding: 1.25rem 1.5rem;
            text-align: left;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .counselors-table th:first-child {
            padding-left: 1.5rem;
        }

        .counselors-table th:last-child {
            padding-right: 1.5rem;
        }

        .counselors-table tbody tr {
            border-bottom: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .counselors-table tbody tr:hover {
            background: linear-gradient(to right, #f8fafc, #f0f9ff);
            transform: translateX(2px);
        }

        .counselors-table tbody tr.expanded {
            background: #f0f9ff;
            border-left: 3px solid var(--primary);
        }

        .counselors-table td {
            padding: 1.25rem 1.5rem;
            color: var(--dark);
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .counselors-table td:first-child {
            padding-left: 1.5rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .counselors-table td:last-child {
            padding-right: 1.5rem;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        /* Counselor Info Cell */
        .counselor-info {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            min-width: 220px;
        }

        .counselor-avatar {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            font-weight: 600;
            flex-shrink: 0;
        }

        .counselor-details {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .counselor-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .counselor-email {
            font-size: 0.8rem;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        /* Role Badge */
        .role-badge {
            padding: 0.25rem 0.625rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            display: inline-block;
        }

        .role-admin {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }

        .role-counselor {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }

        .status-inactive {
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            color: #6b7280;
        }

        /* Case Statistics */
        .case-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
            min-width: 180px;
        }

        .case-stat {
            text-align: center;
            padding: 0.5rem;
            background: var(--light);
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        .case-stat-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.125rem;
        }

        .case-stat-label {
            font-size: 0.65rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Specialty Display */
        .specialty-cell {
            min-width: 140px;
        }

        .specialty-display {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.875rem;
            background: linear-gradient(135deg, #e0f2fe, #bae6fd);
            border-radius: 8px;
            font-weight: 500;
            color: #0369a1;
            border: 1px solid #7dd3fc;
            font-size: 0.8rem;
        }

        /* Workload Progress */
        .workload-cell {
            min-width: 150px;
        }

        .workload-progress {
            width: 100%;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.375rem;
        }

        .progress-label {
            font-size: 0.8rem;
            color: var(--gray);
        }

        .progress-value {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--dark);
        }

        .progress-bar {
            height: 6px;
            background: var(--border);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .progress-low { background: linear-gradient(90deg, var(--success), #22c55e); }
        .progress-medium { background: linear-gradient(90deg, var(--warning), #f59e0b); }
        .progress-high { background: linear-gradient(90deg, var(--danger), #ef4444); }

        /* Actions Cell */
        .actions-cell {
            min-width: 180px;
        }

        .actions-container {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-start;
        }

        .action-btn {
            padding: 0.5rem 0.875rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid var(--border);
            background: white;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .action-btn:hover {
            background: var(--light);
            border-color: var(--primary);
            color: var(--primary);
        }

        .action-btn.edit {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .action-btn.edit:hover {
            background: var(--primary-dark);
        }

        .action-btn.toggle {
            background: linear-gradient(135deg, var(--success), #16a34a);
            color: white;
            border-color: var(--success);
        }

        .action-btn.toggle.inactive {
            background: linear-gradient(135deg, var(--warning), #f59e0b);
        }

        /* Expandable Row */
        .expandable-row {
            display: none;
        }

        .expandable-row.active {
            display: table-row;
        }

        .expanded-content {
            background: #f8fafc;
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            color: var(--dark);
            font-weight: 600;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray);
            cursor: pointer;
            padding: 0.5rem;
            transition: color 0.3s ease;
        }

        .modal-close:hover {
            color: var(--danger);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }

        /* Table Footer */
        .table-footer {
            padding: 1.25rem 1.5rem;
            background: var(--light);
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .pagination {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .pagination-btn {
            padding: 0.5rem 0.875rem;
            border: 1px solid var(--border);
            background: white;
            color: var(--dark);
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .pagination-btn:hover {
            background: var(--light);
            border-color: var(--primary);
        }

        .pagination-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Empty State */
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border);
        }

        .empty-state h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .table-container {
                overflow-x: auto;
            }
            
            .counselors-table {
                min-width: 1200px;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .header-actions {
                justify-content: center;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Counselor Management -->
    <section class="dashboard-content">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <div class="header-title">
                        <h1><i class="ri-team-fill"></i> Counselor Management</h1>
                        <p>Manage counselor assignments, specialties, and case workloads</p>
                    </div>
                    <div class="header-actions">
                        <a href="add-counselor.php" class="btn btn-success">
                            <i class="ri-user-add-line"></i> Add Counselor
                        </a>
                        <button class="btn btn-light" onclick="exportData()">
                            <i class="ri-download-line"></i> Export
                        </button>
                    </div>
                </div>
            </div>

            <!-- Success Messages -->
            <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid #a7f3d0; display: flex; align-items: center; gap: 0.75rem;">
                <i class="ri-checkbox-circle-fill"></i>
                Counselor information updated successfully!
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['status_updated'])): ?>
            <div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid #a7f3d0; display: flex; align-items: center; gap: 0.75rem;">
                <i class="ri-checkbox-circle-fill"></i>
                Counselor status updated successfully!
            </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters-section">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label class="filter-label">Search Counselors</label>
                        <input type="text" class="search-input" placeholder="Search by name or email..." onkeyup="filterTable()" id="searchInput">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Filter by Status</label>
                        <select class="select-input" onchange="filterTable()" id="statusFilter">
                            <option value="all">All Status</option>
                            <option value="active">Active Only</option>
                            <option value="inactive">Inactive Only</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Filter by Role</label>
                        <select class="select-input" onchange="filterTable()" id="roleFilter">
                            <option value="all">All Roles</option>
                            <option value="admin">Admins</option>
                            <option value="counselor">Counselors</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Sort by</label>
                        <select class="select-input" onchange="sortTable()" id="sortSelect">
                            <option value="name_asc">Name A-Z</option>
                            <option value="name_desc">Name Z-A</option>
                            <option value="cases_desc">Most Cases</option>
                            <option value="cases_asc">Least Cases</option>
                            <option value="resolved_desc">Most Resolved</option>
                            <option value="newest">Newest First</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="table-container">
                <table class="counselors-table">
                    <thead>
                        <tr>
                            <th>Counselor</th>
                            <th>Role</th>
                            <th>Rating</th>
                            <th>Case Statistics</th>
                            <th>Specialty</th>
                            <th>Workload</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($counselors as $counselor): 
                            // Get stats for this counselor
                            $counselor_stats = null;
                            foreach ($stats as $stat) {
                                if ($stat['id'] == $counselor['id']) {
                                    $counselor_stats = $stat;
                                    break;
                                }
                            }
                            
                            $initials = strtoupper(substr($counselor['first_name'], 0, 1) . substr($counselor['last_name'], 0, 1));
                            $total_cases = $counselor_stats['total_assigned'] ?? 0;
                            $pending_cases = $counselor_stats['pending'] ?? 0;
                            $resolved_cases = $counselor_stats['resolved'] ?? 0;
                            $high_priority = $counselor_stats['high_priority_cases'] ?? 0;
                            $max_cases = $counselor['max_cases'] ?: 10;
                            $workload_percentage = $max_cases > 0 ? min(100, ($total_cases / $max_cases) * 100) : 0;
                        ?>
                        <tr data-id="<?php echo $counselor['id']; ?>" data-status="<?php echo $counselor['is_active'] ? 'active' : 'inactive'; ?>" data-role="<?php echo $counselor['role']; ?>" data-cases="<?php echo $total_cases; ?>">
                            <!-- Counselor Info -->
                            <td>
                                <div class="counselor-info">
                                    <div class="counselor-avatar">
                                        <?php echo $initials; ?>
                                    </div>
                                    <div class="counselor-details">
                                        <div class="counselor-name">
                                            <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                                        </div>
                                        <div class="counselor-email">
                                            <i class="ri-mail-line"></i>
                                            <?php echo htmlspecialchars($counselor['email']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Role -->
                            <td>
                                <span class="role-badge role-<?php echo $counselor['role']; ?>">
                                    <?php echo ucfirst($counselor['role']); ?>
                                </span>
                            </td>
                            
                            <!-- Rating -->
                            <td>
                                <?php 
                                $avg_rating = $counselor_stats['avg_rating'] ?? 0;
                                $total_ratings = $counselor_stats['total_ratings'] ?? 0;
                                if ($total_ratings > 0): 
                                ?>
                                    <div style="display: flex; align-items: center; gap: 0.25rem;">
                                        <i class="ri-star-fill" style="color: #f59e0b;"></i>
                                        <span style="font-weight: 600;"><?php echo number_format($avg_rating, 1); ?></span>
                                        <span style="color: var(--gray); font-size: 0.8rem;">(<?php echo $total_ratings; ?>)</span>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--gray); font-style: italic; font-size: 0.85rem;">No ratings</span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Case Statistics -->
                            <td>
                                <div class="case-stats">
                                    <div class="case-stat">
                                        <div class="case-stat-value"><?php echo $total_cases; ?></div>
                                        <div class="case-stat-label">Total</div>
                                    </div>
                                    <div class="case-stat">
                                        <div class="case-stat-value"><?php echo $pending_cases; ?></div>
                                        <div class="case-stat-label">Pending</div>
                                    </div>
                                    <div class="case-stat">
                                        <div class="case-stat-value"><?php echo $resolved_cases; ?></div>
                                        <div class="case-stat-label">Resolved</div>
                                    </div>
                                    <div class="case-stat">
                                        <div class="case-stat-value"><?php echo $high_priority; ?></div>
                                        <div class="case-stat-label">High</div>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Specialty -->
                            <td class="specialty-cell">
                                <?php if ($counselor['specialization']): 
                                    $icons = [
                                        'academic' => 'ri-graduation-cap-line',
                                        'mental_health' => 'ri-heart-line',
                                        'harassment' => 'ri-alarm-warning-line',
                                        'safety' => 'ri-shield-line',
                                        'discipline' => 'ri-scales-line',
                                        'general' => 'ri-chat-3-line'
                                    ];
                                    $icon = $icons[$counselor['specialization']] ?? 'ri-user-line';
                                ?>
                                <div class="specialty-display">
                                    <i class="<?php echo $icon; ?>"></i>
                                    <?php echo ucwords(str_replace('_', ' ', $counselor['specialization'])); ?>
                                </div>
                                <?php else: ?>
                                <div class="specialty-display" style="background: #f3f4f6; color: #6b7280; border-color: #d1d5db;">
                                    <i class="ri-question-line"></i>
                                    Not Set
                                </div>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Workload -->
                            <td class="workload-cell">
                                <div class="workload-progress">
                                    <div class="progress-header">
                                        <div class="progress-label">Capacity</div>
                                        <div class="progress-value"><?php echo $total_cases; ?>/<?php echo $max_cases; ?></div>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill 
                                            <?php echo $workload_percentage >= 90 ? 'progress-high' : ($workload_percentage >= 70 ? 'progress-medium' : 'progress-low'); ?>"
                                            style="width: <?php echo $workload_percentage; ?>%">
                                        </div>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Status -->
                            <td>
                                <span class="status-badge status-<?php echo $counselor['is_active'] ? 'active' : 'inactive'; ?>">
                                    <i class="ri-<?php echo $counselor['is_active'] ? 'checkbox-circle-fill' : 'close-circle-fill'; ?>"></i>
                                    <?php echo $counselor['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            
                            <!-- Actions -->
                            <td class="actions-cell">
                                <div class="actions-container">
                                    <button class="action-btn view" onclick="viewDetails(<?php echo $counselor['id']; ?>)">
                                        <i class="ri-eye-line"></i> View
                                    </button>
                                    <button class="action-btn edit" onclick="openEditModal(<?php echo $counselor['id']; ?>, '<?php echo $counselor['specialization']; ?>', <?php echo $counselor['max_cases'] ?: 10; ?>)">
                                        <i class="ri-edit-line"></i> Edit
                                    </button>
                                    <form method="POST" style="display: inline; margin: 0;">
                                        <input type="hidden" name="counselor_id" value="<?php echo $counselor['id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $counselor['is_active']; ?>">
                                        <button type="submit" name="toggle_status" class="action-btn toggle <?php echo $counselor['is_active'] ? '' : 'inactive'; ?>">
                                            <i class="ri-<?php echo $counselor['is_active'] ? 'pause-line' : 'play-line'; ?>"></i>
                                            <?php echo $counselor['is_active'] ? 'Pause' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($counselors)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="ri-team-line"></i>
                                    <h3>No Counselors Found</h3>
                                    <p>Add your first counselor to get started</p>
                                    <a href="add-counselor.php" class="btn btn-success" style="margin-top: 1rem;">
                                        <i class="ri-user-add-line"></i> Add Counselor
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- Table Footer -->
                <div class="table-footer">
                    <div class="showing-count">
                        Showing <strong><?php echo count($counselors); ?></strong> counselors
                    </div>
                    <div class="pagination">
                        <button class="pagination-btn">&laquo;</button>
                        <button class="pagination-btn active">1</button>
                        <button class="pagination-btn">&raquo;</button>
                    </div>
                </div>
            </div>
            
            <!-- Summary Statistics -->
            <div class="summary-grid" style="margin-top: 2rem;">
                <?php
                $total_counselors = count($counselors);
                $active_counselors = array_filter($counselors, function($c) { return $c['is_active']; });
                $active_count = count($active_counselors);
                $total_assigned = array_sum(array_column($stats, 'total_assigned'));
                $total_resolved = array_sum(array_column($stats, 'resolved'));
                $resolution_rate = $total_assigned > 0 ? round(($total_resolved / $total_assigned) * 100, 1) : 0;
                ?>
                <div style="background: white; border-radius: 12px; padding: 1rem; border: 1px solid var(--border);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; display: flex; align-items: center; justify-content: center;">
                            <i class="ri-team-line"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--gray);">Total Counselors</div>
                            <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);"><?php echo $total_counselors; ?></div>
                        </div>
                    </div>
                </div>
                
                <div style="background: white; border-radius: 12px; padding: 1rem; border: 1px solid var(--border);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #10b981, #059669); color: white; display: flex; align-items: center; justify-content: center;">
                            <i class="ri-user-star-line"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--gray);">Active Counselors</div>
                            <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);"><?php echo $active_count; ?></div>
                        </div>
                    </div>
                </div>
                
                <div style="background: white; border-radius: 12px; padding: 1rem; border: 1px solid var(--border);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; display: flex; align-items: center; justify-content: center;">
                            <i class="ri-file-list-line"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--gray);">Total Cases</div>
                            <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);"><?php echo $total_assigned; ?></div>
                        </div>
                    </div>
                </div>
                
                <div style="background: white; border-radius: 12px; padding: 1rem; border: 1px solid var(--border);">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #f59e0b, #d97706); color: white; display: flex; align-items: center; justify-content: center;">
                            <i class="ri-speed-up-line"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--gray);">Resolution Rate</div>
                            <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark);"><?php echo $resolution_rate; ?>%</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Edit Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Counselor</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="editForm">
                <input type="hidden" name="counselor_id" id="editCounselorId">
                <input type="hidden" name="update_specialty" value="1">
                
                <div class="form-group">
                    <label class="form-label">Specialty</label>
                    <select name="specialization" class="select-input" style="width: 100%;" required>
                        <option value="">Select Specialty</option>
                        <option value="academic">Academic</option>
                        <option value="mental_health">Mental Health</option>
                        <option value="harassment">Harassment</option>
                        <option value="safety">Campus Safety</option>
                        <option value="discipline">Disciplinary</option>
                        <option value="general">General</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Maximum Cases</label>
                    <input type="number" name="max_cases" id="editMaxCases" class="search-input" style="width: 100%;" min="1" max="50" required>
                    <small style="color: var(--gray); font-size: 0.875rem;">Maximum number of cases this counselor can handle simultaneously</small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="ri-save-line"></i> Save Changes
                    </button>
                    <button type="button" class="btn btn-light" style="flex: 1;" onclick="closeModal()">
                        <i class="ri-close-line"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Modal Functions
        function openEditModal(id, specialty, maxCases) {
            document.getElementById('editModal').classList.add('active');
            document.getElementById('editCounselorId').value = id;
            document.getElementById('editMaxCases').value = maxCases;
            
            // Set selected specialty
            const select = document.querySelector('#editForm select[name="specialization"]');
            select.value = specialty || '';
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        function viewDetails(id) {
            window.location.href = `counselor-details.php?id=${id}`;
        }

        // Filter Table
        function filterTable() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const status = document.getElementById('statusFilter').value;
            const role = document.getElementById('roleFilter').value;
            const rows = document.querySelectorAll('.counselors-table tbody tr[data-id]');
            
            let visibleCount = 0;
            
            rows.forEach(row => {
                const name = row.querySelector('.counselor-name').textContent.toLowerCase();
                const email = row.querySelector('.counselor-email').textContent.toLowerCase();
                const rowStatus = row.getAttribute('data-status');
                const rowRole = row.getAttribute('data-role');
                
                const matchesSearch = !search || name.includes(search) || email.includes(search);
                const matchesStatus = status === 'all' || rowStatus === status;
                const matchesRole = role === 'all' || rowRole === role;
                
                if (matchesSearch && matchesStatus && matchesRole) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Update showing count
            const showingElement = document.querySelector('.showing-count');
            if (showingElement) {
                showingElement.innerHTML = `Showing <strong>${visibleCount}</strong> counselors`;
            }
        }

        // Sort Table
        function sortTable() {
            const sortBy = document.getElementById('sortSelect').value;
            const tbody = document.querySelector('.counselors-table tbody');
            const rows = Array.from(document.querySelectorAll('.counselors-table tbody tr[data-id]'));
            
            rows.sort((a, b) => {
                switch(sortBy) {
                    case 'name_asc':
                        return a.querySelector('.counselor-name').textContent.localeCompare(
                            b.querySelector('.counselor-name').textContent
                        );
                    case 'name_desc':
                        return b.querySelector('.counselor-name').textContent.localeCompare(
                            a.querySelector('.counselor-name').textContent
                        );
                    case 'cases_desc':
                        return parseInt(b.getAttribute('data-cases')) - parseInt(a.getAttribute('data-cases'));
                    case 'cases_asc':
                        return parseInt(a.getAttribute('data-cases')) - parseInt(b.getAttribute('data-cases'));
                    case 'resolved_desc':
                        const aResolved = parseInt(a.querySelector('.case-stat:nth-child(3) .case-stat-value').textContent);
                        const bResolved = parseInt(b.querySelector('.case-stat:nth-child(3) .case-stat-value').textContent);
                        return bResolved - aResolved;
                    default:
                        return 0;
                }
            });
            
            // Reorder rows
            rows.forEach(row => tbody.appendChild(row));
        }

        // Export Function
        function exportData() {
            // In a real application, this would generate a CSV or PDF
            alert('Export functionality would generate a report in a real implementation.');
        }

        // Row hover effects
        document.addEventListener('DOMContentLoaded', () => {
            const rows = document.querySelectorAll('.counselors-table tbody tr[data-id]');
            rows.forEach(row => {
                row.addEventListener('click', (e) => {
                    if (!e.target.closest('.action-btn')) {
                        row.classList.toggle('expanded');
                    }
                });
            });
        });

        // Close modal on outside click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                closeModal();
            }
        });

        // Close modal on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            filterTable();
        });
    </script>
</body>
</html>