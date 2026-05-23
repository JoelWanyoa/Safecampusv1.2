<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get analytics data
$reports_by_type = $db->query("
    SELECT incident_type, COUNT(*) as count
    FROM reports 
    WHERE incident_type IS NOT NULL
    GROUP BY incident_type 
    ORDER BY count DESC
")->fetchAll();

$reports_by_status = $db->query("
    SELECT status, COUNT(*) as count
    FROM reports 
    GROUP BY status 
    ORDER BY count DESC
")->fetchAll();

$reports_by_month = $db->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM reports 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
")->fetchAll();

$counselor_performance = $db->query("
    SELECT 
        u.first_name,
        u.last_name,
        COUNT(r.id) as total_cases,
        COALESCE(AVG(TIMESTAMPDIFF(DAY, r.created_at, r.updated_at)), 0) as avg_resolution_time
    FROM users u
    LEFT JOIN reports r ON u.id = r.assigned_to AND r.status = 'resolved'
    WHERE u.role IN ('counselor', 'admin')
    GROUP BY u.id
    ORDER BY total_cases DESC
")->fetchAll();

// Get active users
$active_users = $db->query("
    SELECT COUNT(DISTINCT user_id) as count
    FROM user_sessions 
    WHERE last_activity >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
")->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .analytics-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }
        
        .analytics-card .card-title {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-box {
            text-align: center;
            padding: 1.5rem 1rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        .stat-box .value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stat-box .label {
            font-size: 0.875rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .data-table th,
        .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .data-table th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
        }
        
        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 4px;
        }
        
        .export-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }
        
        .date-range-selector {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .filter-select {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
        }
        
        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            background: var(--primary);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        
        .btn-export:hover {
            background: var(--primary-dark);
        }
        
        .dashboard-header {
            background: white;
            border-radius: 12px;
            padding: 1.5rem 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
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
        
        .admin-content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .admin-content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .export-controls {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Analytics Dashboard -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-chart-line"></i> Analytics Dashboard</h1>
                <p>System performance metrics and insights</p>
            </div>
            
            <!-- Export Controls -->
            <div class="export-controls">
                <div>
                    <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Performance Analytics</h3>
                    <p style="color: var(--gray); font-size: 0.9rem;">Real-time metrics and trend analysis</p>
                </div>
                <div class="date-range-selector">
                    <select id="dateRange" class="filter-select">
                        <option value="7">Last 7 Days</option>
                        <option value="30" selected>Last 30 Days</option>
                        <option value="90">Last 90 Days</option>
                        <option value="365">Last Year</option>
                    </select>
                    <a href="export-analytics.php" class="btn-export">
                        <i class="fas fa-download"></i> Export Data
                    </a>
                </div>
            </div>
            
            <!-- Key Metrics -->
            <div class="stats-grid">
                <?php
                // Get additional metrics with null-safe calculations
                $total_reports = $db->query("SELECT COUNT(*) as count FROM reports")->fetch()['count'] ?? 0;
                $resolved_reports = $db->query("SELECT COUNT(*) as count FROM reports WHERE status = 'resolved'")->fetch()['count'] ?? 0;
                $avg_resolution_result = $db->query("SELECT AVG(TIMESTAMPDIFF(DAY, created_at, updated_at)) as avg FROM reports WHERE status = 'resolved'")->fetch();
                $avg_resolution = $avg_resolution_result['avg'] ?? 0;
                $pending_reports = $db->query("SELECT COUNT(*) as count FROM reports WHERE status IN ('submitted', 'under_review')")->fetch()['count'] ?? 0;
                
                // Calculate percentages safely
                $resolution_rate = $total_reports > 0 ? round(($resolved_reports / $total_reports) * 100, 1) : 0;
                $pending_rate = $total_reports > 0 ? round(($pending_reports / $total_reports) * 100, 1) : 0;
                $avg_resolution_days = is_numeric($avg_resolution) ? round((float)$avg_resolution, 1) : 0;
                ?>
                <div class="stat-box">
                    <div class="value"><?php echo $active_users; ?></div>
                    <div class="label">Active Users Now</div>
                </div>
                <div class="stat-box">
                    <div class="value"><?php echo $total_reports; ?></div>
                    <div class="label">Total Reports</div>
                </div>
                <div class="stat-box">
                    <div class="value"><?php echo $resolution_rate; ?>%</div>
                    <div class="label">Resolution Rate</div>
                </div>
                <div class="stat-box">
                    <div class="value"><?php echo $avg_resolution_days; ?></div>
                    <div class="label">Avg. Resolution Days</div>
                </div>
            </div>
            
            <!-- Analytics Grid -->
            <div class="analytics-grid">
                <!-- Reports by Type -->
                <div class="analytics-card">
                    <h3 class="card-title">Reports by Incident Type</h3>
                    <div class="chart-container">
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>
                
                <!-- Reports by Status -->
                <div class="analytics-card">
                    <h3 class="card-title">Reports by Status</h3>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
                
                <!-- Monthly Trends -->
                <div class="analytics-card">
                    <h3 class="card-title">Monthly Report Trends</h3>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
                
                <!-- Counselor Performance -->
                <div class="analytics-card">
                    <h3 class="card-title">Counselor Performance</h3>
                    <div class="chart-container">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Data Tables -->
            <div class="admin-content-grid">
                <!-- Top Incident Types -->
                <div class="dashboard-card">
                    <h3 class="card-title">Top Incident Types</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Incident Type</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_reports_count = $total_reports;
                            foreach ($reports_by_type as $type): 
                                $percentage = $total_reports_count > 0 ? round(($type['count'] / $total_reports_count) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($type['incident_type']); ?></td>
                                <td><?php echo $type['count']; ?></td>
                                <td>
                                    <div><?php echo $percentage; ?>%</div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Counselor Efficiency -->
                <div class="dashboard-card">
                    <h3 class="card-title">Counselor Efficiency</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Counselor</th>
                                <th>Total Cases</th>
                                <th>Avg. Resolution Time (Days)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($counselor_performance as $counselor): 
                                $resolution_time = is_numeric($counselor['avg_resolution_time']) ? round((float)$counselor['avg_resolution_time'], 1) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?></td>
                                <td><?php echo $counselor['total_cases']; ?></td>
                                <td><?php echo $resolution_time; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Chart colors
        const colors = [
            '#4f46e5', '#7c3aed', '#10b981', '#f59e0b', '#ef4444',
            '#8b5cf6', '#06b6d4', '#84cc16', '#f97316', '#ec4899'
        ];
        
        // Reports by Type Chart
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        const typeChart = new Chart(typeCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($reports_by_type, 'incident_type')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($reports_by_type, 'count')); ?>,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: 'white'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                },
                cutout: '60%'
            }
        });
        
        // Reports by Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($reports_by_status, 'status')); ?>,
                datasets: [{
                    label: 'Number of Reports',
                    data: <?php echo json_encode(array_column($reports_by_status, 'count')); ?>,
                    backgroundColor: colors[0],
                    borderColor: colors[0],
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        },
                        grid: {
                            display: true,
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        
        // Monthly Trends Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($reports_by_month, 'month')); ?>,
                datasets: [{
                    label: 'Reports',
                    data: <?php echo json_encode(array_column($reports_by_month, 'count')); ?>,
                    borderColor: colors[1],
                    backgroundColor: 'rgba(124, 58, 237, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: colors[1],
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                }
            }
        });
        
        // Counselor Performance Chart
        const performanceCtx = document.getElementById('performanceChart').getContext('2d');
        <?php
        // Prepare counselor performance data
        $counselor_names = array_map(function($c) {
            return $c['first_name'] . ' ' . $c['last_name'];
        }, $counselor_performance);
        
        $case_data = array_map(function($c) {
            return $c['total_cases'];
        }, $counselor_performance);
        
        $time_data = array_map(function($c) {
            // Scale resolution time for better visualization
            return is_numeric($c['avg_resolution_time']) ? round($c['avg_resolution_time'] * 10, 0) : 0;
        }, $counselor_performance);
        ?>
        const performanceChart = new Chart(performanceCtx, {
            type: 'radar',
            data: {
                labels: <?php echo json_encode($counselor_names); ?>,
                datasets: [{
                    label: 'Total Cases',
                    data: <?php echo json_encode($case_data); ?>,
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    borderColor: colors[2],
                    borderWidth: 2,
                    pointBackgroundColor: colors[2]
                }, {
                    label: 'Resolution Time (Scaled)',
                    data: <?php echo json_encode($time_data); ?>,
                    backgroundColor: 'rgba(79, 70, 229, 0.2)',
                    borderColor: colors[0],
                    borderWidth: 2,
                    pointBackgroundColor: colors[0]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        beginAtZero: true,
                        ticks: {
                            display: false
                        },
                        pointLabels: {
                            font: {
                                size: 11
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Update charts on date range change
        document.getElementById('dateRange').addEventListener('change', function() {
            const days = this.value;
            // In a real application, you would fetch new data from the server
            console.log('Loading data for last', days, 'days');
        });
    </script>
</body>
</html>