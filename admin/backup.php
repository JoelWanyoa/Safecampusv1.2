<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Handle backup creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_backup'])) {
    $backup_name = $_POST['backup_name'] ?: 'backup_' . date('Y-m-d_H-i-s');
    
    // Create backup directory if it doesn't exist
    $backup_dir = '../backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    // Generate backup file
    $backup_file = $backup_dir . $backup_name . '.sql';
    
    // Get all tables
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    $backup_content = "-- SafeCampus Database Backup\n";
    $backup_content .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $backup_content .= "-- Database: safecampus\n\n";
    
    foreach ($tables as $table) {
        // Get table structure
        $create_table = $db->query("SHOW CREATE TABLE `$table`")->fetch();
        $backup_content .= "\n-- Table structure for table `$table`\n";
        $backup_content .= "DROP TABLE IF EXISTS `$table`;\n";
        $backup_content .= $create_table['Create Table'] . ";\n\n";
        
        // Get table data
        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $backup_content .= "-- Dumping data for table `$table`\n";
            $backup_content .= "INSERT INTO `$table` VALUES\n";
            
            $inserts = [];
            foreach ($rows as $row) {
                $values = array_map(function($value) use ($db) {
                    if ($value === null) return 'NULL';
                    return $db->quote($value);
                }, $row);
                $inserts[] = "(" . implode(', ', $values) . ")";
            }
            
            $backup_content .= implode(",\n", $inserts) . ";\n";
        }
    }
    
    // Write backup file
    if (file_put_contents($backup_file, $backup_content)) {
        $success = "Backup created successfully: " . basename($backup_file);
        
        // Log the action
        $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
            ->execute([$user['id'], 'backup_created', "Backup: $backup_name"]);
    } else {
        $error = "Failed to create backup file";
    }
}

// Get existing backups
$backups = [];
$backup_dir = '../backups/';
if (is_dir($backup_dir)) {
    $files = glob($backup_dir . '*.sql');
    foreach ($files as $file) {
        $backups[] = [
            'name' => basename($file),
            'size' => filesize($file),
            'modified' => filemtime($file)
        ];
    }
}

// Sort backups by modification time (newest first)
usort($backups, function($a, $b) {
    return $b['modified'] - $a['modified'];
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup & Restore | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .backup-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .backup-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .backup-list {
            max-height: 400px;
            overflow-y: auto;
            margin-top: 1rem;
        }
        
        .backup-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .backup-info {
            flex: 1;
        }
        
        .backup-name {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        
        .backup-meta {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .backup-actions-btns {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-download {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
        }
        
        .btn-restore {
            background: var(--warning);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
        }
        
        .btn-delete {
            background: var(--danger);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
        }
        
        .create-backup-form {
            background: var(--light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        
        .restore-form {
            background: var(--light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-database"></i> Backup & Restore</h1>
                <p>Manage database backups and restoration</p>
            </div>
            
            <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <div class="backup-actions">
                <!-- Create Backup -->
                <div class="backup-card">
                    <h3>Create New Backup</h3>
                    <p>Create a manual backup of the entire database.</p>
                    
                    <form method="POST" class="create-backup-form">
                        <div class="form-group">
                            <label for="backup_name">Backup Name</label>
                            <input type="text" id="backup_name" name="backup_name" 
                                   placeholder="backup_<?php echo date('Y-m-d_H-i-s'); ?>"
                                   class="form-control">
                            <div class="help-text">Leave empty for auto-generated name</div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="create_backup" class="btn-primary">
                                <i class="fas fa-save"></i> Create Backup
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Restore Backup -->
                <div class="backup-card">
                    <h3>Restore from Backup</h3>
                    <p>Restore the database from a previous backup.</p>
                    
                    <form method="POST" action="restore-backup.php" class="restore-form">
                        <div class="form-group">
                            <label for="restore_file">Select Backup File</label>
                            <select id="restore_file" name="restore_file" class="form-control" required>
                                <option value="">Select a backup...</option>
                                <?php foreach ($backups as $backup): ?>
                                <option value="<?php echo htmlspecialchars($backup['name']); ?>">
                                    <?php echo htmlspecialchars($backup['name']); ?>
                                    (<?php echo date('Y-m-d H:i', $backup['modified']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="confirm_restore" name="confirm_restore" value="1" required>
                            <label for="confirm_restore">
                                I understand this will overwrite current data
                            </label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-warning">
                                <i class="fas fa-undo"></i> Restore Backup
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Backup List -->
            <div class="backup-card">
                <h3>Available Backups (<?php echo count($backups); ?>)</h3>
                <p>List of all database backups.</p>
                
                <?php if (empty($backups)): ?>
                <div class="no-logs">
                    <i class="fas fa-inbox" style="font-size: 3rem; color: #d1d5db; margin-bottom: 1rem;"></i>
                    <h3>No backups found</h3>
                    <p>Create your first backup to get started.</p>
                </div>
                <?php else: ?>
                <div class="backup-list">
                    <?php foreach ($backups as $backup): 
                        $size_kb = round($backup['size'] / 1024, 2);
                    ?>
                    <div class="backup-item">
                        <div class="backup-info">
                            <div class="backup-name"><?php echo htmlspecialchars($backup['name']); ?></div>
                            <div class="backup-meta">
                                Created: <?php echo date('Y-m-d H:i:s', $backup['modified']); ?> | 
                                Size: <?php echo $size_kb; ?> KB
                            </div>
                        </div>
                        
                        <div class="backup-actions-btns">
                            <a href="download-backup.php?file=<?php echo urlencode($backup['name']); ?>" 
                               class="btn-download">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <a href="delete-backup.php?file=<?php echo urlencode($backup['name']); ?>" 
                               class="btn-delete"
                               onclick="return confirm('Delete this backup?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Backup Settings -->
            <div class="backup-card">
                <h3>Backup Settings</h3>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="auto_backup">Auto Backup</label>
                            <select id="auto_backup" name="auto_backup" class="form-control">
                                <option value="disabled">Disabled</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                            <div class="help-text">Automatically create backups on schedule</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="keep_backups">Keep Backups (days)</label>
                            <input type="number" id="keep_backups" name="keep_backups" 
                                   value="30" min="1" max="365" class="form-control">
                            <div class="help-text">Automatically delete backups older than X days</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="backup_location">Backup Location</label>
                            <input type="text" id="backup_location" name="backup_location" 
                                   value="../backups/" class="form-control">
                            <div class="help-text">Path to store backup files</div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="save_settings" class="btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>