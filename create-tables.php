<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    // Drop tables if they exist (for testing)
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    // List all tables to drop
    $tables = [
        'system_logs',
        'user_sessions',
        'reports',
        'report_files',
        'report_updates',
        'appointments',
        'appointment_reminders',
        'users',
        'system_settings',
        'counselor_assignments',
        'report_comments',
        'report_attachments',
        'notifications',
        'activity_logs',
        'report_evidence',
        'report_activity_log',
        'counselor_ratings'
    ];

    foreach ($tables as $table) {
        $db->exec("DROP TABLE IF EXISTS $table");
        echo "Dropped $table table<br>";
    }

    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<br>";

    // ========== CREATE TABLES ==========

    // 1. Create users table
    $db->exec("
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            student_id VARCHAR(50) UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('student', 'faculty', 'counselor', 'admin', 'user') DEFAULT 'user',
            specialization VARCHAR(100),
            qualifications TEXT,
            max_cases INT DEFAULT 10,
            phone VARCHAR(20),
            department VARCHAR(100),
            is_active BOOLEAN DEFAULT TRUE,
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            work_schedule JSON,
            default_session_duration INT DEFAULT 60,
            break_between_sessions INT DEFAULT 15,
            advance_booking_days INT DEFAULT 30,
            min_cancellation_hours INT DEFAULT 24,
            last_login DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_status (status)
        )
    ");
    echo "✓ Created users table<br>";

    // 2. Create reports table
    $db->exec("
        CREATE TABLE reports (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id VARCHAR(20) UNIQUE NOT NULL,
            user_id INT,
            anonymity_level ENUM('anonymous', 'partial', 'identified') DEFAULT 'anonymous',
            contact_name VARCHAR(100),
            contact_email VARCHAR(100),
            incident_type VARCHAR(100) NOT NULL,
            incident_date DATE,
            incident_description TEXT NOT NULL,
            impact_statement TEXT,
            location VARCHAR(200),
            priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
            status ENUM('submitted', 'under_review', 'in_progress', 'resolved', 'closed', 'escalated') DEFAULT 'submitted',
            support_needed VARCHAR(100),
            assigned_to INT,
            assignment_notes TEXT,
            assignment_date DATETIME,
            resolution_notes TEXT,
            resolution_date DATETIME,
            privacy_level ENUM('private', 'confidential', 'public') DEFAULT 'confidential',
            risk_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_report_id (report_id),
            INDEX idx_status (status),
            INDEX idx_priority (priority),
            INDEX idx_assigned_to (assigned_to),
            INDEX idx_created_at (created_at)
        )
    ");
    echo "✓ Created reports table<br>";

    // 3. Create report_attachments table
    $db->exec("
        CREATE TABLE report_attachments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(50),
            file_size INT,
            uploaded_by INT,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_report_id (report_id)
        )
    ");
    echo "✓ Created report_attachments table<br>";

    // 4. Create report_files table (for backward compatibility)
    $db->exec("
        CREATE TABLE IF NOT EXISTS report_files (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id VARCHAR(20) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(100),
            file_size INT,
            uploaded_by INT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
            INDEX idx_report_id (report_id)
        )
    ");
    echo "✓ Created report_files table<br>";

    // 5. Create report_updates table
    $db->exec("
        CREATE TABLE report_updates (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            update_type VARCHAR(50) NOT NULL,
            description TEXT NOT NULL,
            updated_by INT,
            is_internal BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_report_id (report_id),
            INDEX idx_created_at (created_at),
            INDEX idx_update_type (update_type)
        )
    ");
    echo "✓ Created report_updates table<br>";

    // 6. Create report_comments table
    $db->exec("
        CREATE TABLE report_comments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            user_id INT,
            comment TEXT NOT NULL,
            is_internal BOOLEAN DEFAULT FALSE,
            is_system_note BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_report_id (report_id),
            INDEX idx_created_at (created_at)
        )
    ");
    echo "✓ Created report_comments table<br>";

    // 7. Create counselor_assignments table
    $db->exec("
        CREATE TABLE counselor_assignments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            counselor_id INT NOT NULL,
            assigned_by INT,
            assignment_reason TEXT,
            status ENUM('active', 'transferred', 'completed') DEFAULT 'active',
            assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_counselor_id (counselor_id),
            INDEX idx_report_id (report_id),
            INDEX idx_status (status),
            UNIQUE KEY unique_active_assignment (report_id, counselor_id, status)
        )
    ");
    echo "✓ Created counselor_assignments table<br>";

    // 8. Create appointments table
    $db->exec("
        CREATE TABLE appointments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            counselor_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            appointment_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            client_name VARCHAR(100),
            client_email VARCHAR(100),
            client_phone VARCHAR(20),
            report_id INT,
            location VARCHAR(100) DEFAULT 'Virtual',
            meeting_link VARCHAR(500),
            status ENUM('scheduled', 'confirmed', 'cancelled', 'completed', 'no_show') DEFAULT 'scheduled',
            appointment_type ENUM('counseling', 'consultation', 'follow_up', 'assessment', 'emergency') DEFAULT 'counseling',
            notes TEXT,
            reminder_sent BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL,
            INDEX idx_counselor_date (counselor_id, appointment_date),
            INDEX idx_status (status),
            INDEX idx_client_email (client_email),
            INDEX idx_report_id (report_id)
        )
    ");
    echo "✓ Created appointments table<br>";

    // 9. Create appointment_reminders table
    $db->exec("
        CREATE TABLE appointment_reminders (
            id INT PRIMARY KEY AUTO_INCREMENT,
            appointment_id INT NOT NULL,
            reminder_type ENUM('email', 'sms', 'system') DEFAULT 'email',
            reminder_time DATETIME NOT NULL,
            sent_at DATETIME,
            sent_status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
            recipient_email VARCHAR(100),
            recipient_phone VARCHAR(20),
            message TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
            INDEX idx_appointment_id (appointment_id),
            INDEX idx_sent_status (sent_status),
            INDEX idx_reminder_time (reminder_time)
        )
    ");
    echo "✓ Created appointment_reminders table<br>";

    // 10. Create notifications table
    $db->exec("
        CREATE TABLE notifications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('report', 'assignment', 'message', 'system', 'alert') DEFAULT 'system',
            related_id INT,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            read_at DATETIME,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_is_read (is_read),
            INDEX idx_created_at (created_at)
        )
    ");
    echo "✓ Created notifications table<br>";

    // 11. Create system_logs table
    $db->exec("
        CREATE TABLE system_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            severity ENUM('info', 'warning', 'error', 'critical') DEFAULT 'info',
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_timestamp (timestamp),
            INDEX idx_severity (severity)
        )
    ");
    echo "✓ Created system_logs table<br>";

    // 12. Create activity_logs table
    $db->exec("
        CREATE TABLE activity_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            activity_type VARCHAR(50) NOT NULL,
            description TEXT,
            resource_type VARCHAR(50),
            resource_id INT,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_activity_type (activity_type),
            INDEX idx_created_at (created_at)
        )
    ");
    echo "✓ Created activity_logs table<br>";

    // 13. Create system_settings table
    $db->exec("
        CREATE TABLE system_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            setting_type ENUM('text', 'number', 'boolean', 'json', 'select') DEFAULT 'text',
            category VARCHAR(50),
            description TEXT,
            is_public BOOLEAN DEFAULT FALSE,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_setting_key (setting_key)
        )
    ");
    echo "✓ Created system_settings table<br>";


    $db->exec("
        CREATE TABLE report_evidence (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(50),
            file_size INT,
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    echo "✓ Created report_evidence table<br>";

    $db->exec("
        CREATE TABLE report_activity_log (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            user_id INT,
            action VARCHAR(50) NOT NULL,
            details TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    echo "✓ Created report_activity_log table<br>";

    $db->exec("
        CREATE TABLE IF NOT EXISTS counselor_ratings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            student_id INT NOT NULL,
            counselor_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            feedback TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_report_rating (report_id)
        )
    ");

    echo "✓ Created counselor_ratings table<br>";

    // 14. Create user_sessions table
    $db->exec("
        CREATE TABLE user_sessions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            session_id VARCHAR(100) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            logout_time DATETIME,
            is_active BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_session_id (session_id),
            INDEX idx_is_active (is_active)
        )
    ");
    echo "✓ Created user_sessions table<br>";

    echo "<br><strong>All tables created successfully!</strong><br><br>";

    // ========== INSERT DEFAULT DATA ==========

    // Insert default users
    $hashed_password = password_hash('Admin123!', PASSWORD_DEFAULT);
    $db->exec("
        INSERT INTO users (first_name, last_name, email, password, role, is_active, specialization) VALUES 
        ('Admin', 'User', 'admin@scdps.edu', '$hashed_password', 'admin', TRUE, 'System Administrator'),
        ('John', 'Doe', 'counselor@scdps.edu', '$hashed_password', 'counselor', TRUE, 'Mental Health Counseling'),
        ('Jane', 'Smith', 'student@scdps.edu', '$hashed_password', 'student', TRUE, 'Computer Science')
    ");
    echo "✓ Created default users (admin, counselor, student)<br>";

    // Insert system settings
    $settings = [
        ['site_name', 'SCDPS - Samburu TVC Edition', 'text', 'general', 'Display name of the application'],
        ['timezone', 'UTC', 'select', 'general', 'System timezone'],
        ['date_format', 'Y-m-d', 'select', 'general', 'Default date format'],
        ['items_per_page', '20', 'number', 'general', 'Number of items per page'],
        ['auto_assign', '0', 'boolean', 'reports', 'Auto-assign reports to available counselors'],
        ['default_priority', 'medium', 'select', 'reports', 'Default report priority'],
        ['auto_close_days', '30', 'number', 'reports', 'Auto-close resolved reports after days'],
        ['email_notifications', '1', 'boolean', 'notifications', 'Enable email notifications'],
        ['smtp_host', 'smtp.gmail.com', 'text', 'email', 'SMTP host for emails'],
        ['smtp_port', '587', 'number', 'email', 'SMTP port'],
        ['login_attempts', '5', 'number', 'security', 'Max login attempts before lockout'],
        ['session_timeout', '30', 'number', 'security', 'Session timeout in minutes'],
        ['report_prefix', 'SAFE', 'text', 'reports', 'Prefix for report IDs'],
        ['max_file_size', '25', 'number', 'uploads', 'Maximum file size in MB'],
        ['allowed_file_types', 'png,jpg,jpeg,pdf,doc,docx', 'text', 'uploads', 'Allowed file types for uploads'],
        ['emergency_contact', '555-123-4567', 'text', 'general', 'Emergency contact number'],
        ['crisis_line', '1-800-555-SAFE', 'text', 'general', '24/7 crisis line'],
        ['default_language', 'en', 'select', 'general', 'Default system language'],
        ['maintenance_mode', '0', 'boolean', 'general', 'Enable maintenance mode'],
        ['default_session_duration', '60', 'number', 'appointments', 'Default counseling session duration in minutes'],
        ['min_booking_notice', '2', 'number', 'appointments', 'Minimum hours notice required for booking'],
        ['max_booking_days', '30', 'number', 'appointments', 'Maximum days in advance for booking'],
        ['auto_reminder_hours', '24', 'number', 'appointments', 'Hours before appointment to send reminder'],
        ['cancellation_policy', '24', 'number', 'appointments', 'Hours notice required for cancellation'],
        ['appointment_buffer', '15', 'number', 'appointments', 'Buffer time between appointments in minutes'],
        ['emergency_slot_duration', '30', 'number', 'appointments', 'Duration of emergency appointment slots'],
        ['virtual_meeting_default', 'https://meet.google.com/new', 'text', 'appointments', 'Default virtual meeting link template']
    ];

    foreach ($settings as $setting) {
        $stmt = $db->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_type, category, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute($setting);
    }
    echo "✓ Created default system settings<br>";

    // ========== CREATE TRIGGERS ==========

    echo "<br><strong>Creating triggers...</strong><br>";

    // Drop triggers if they exist
    $db->exec("DROP TRIGGER IF EXISTS before_report_insert");
    $db->exec("DROP TRIGGER IF EXISTS after_report_insert");
    $db->exec("DROP TRIGGER IF EXISTS after_report_status_update");

    // Create trigger for automatic report ID generation
    $db->exec("
        CREATE TRIGGER before_report_insert 
        BEFORE INSERT ON reports 
        FOR EACH ROW 
        BEGIN
            DECLARE prefix VARCHAR(10);
            DECLARE year_num VARCHAR(4);
            DECLARE seq_num INT;
            
            -- Get prefix from settings or use default
            SELECT COALESCE((SELECT setting_value FROM system_settings WHERE setting_key = 'report_prefix'), 'SAFE') INTO prefix;
            
            -- Get current year
            SET year_num = DATE_FORMAT(NOW(), '%y');
            
            -- Get next sequence number for this year
            SELECT COALESCE(MAX(SUBSTRING(report_id, -6, 6)), 0) + 1 
            INTO seq_num 
            FROM reports 
            WHERE report_id LIKE CONCAT(prefix, '-', year_num, '%');
            
            -- Generate report ID
            SET NEW.report_id = CONCAT(prefix, '-', year_num, LPAD(seq_num, 6, '0'));
        END
    ");
    echo "✓ Created trigger for automatic report ID generation<br>";

    // We need to use a different approach for the AFTER INSERT trigger due to delimiter issues
    // Let's create a simple trigger first, then update it if needed

    // Create a simple after_insert trigger
    $db->exec("
        CREATE TRIGGER after_report_insert 
        AFTER INSERT ON reports 
        FOR EACH ROW 
        INSERT INTO report_updates (report_id, update_type, description, updated_by) 
        VALUES (NEW.id, 'Report Created', 'Report submitted via SafeLine247 system', NEW.user_id)
    ");
    echo "✓ Created trigger for initial report update<br>";

    // For the status update trigger, we'll create a simpler version
    $db->exec("
        CREATE TRIGGER after_report_status_update 
        AFTER UPDATE ON reports 
        FOR EACH ROW 
        BEGIN
            IF OLD.status != NEW.status THEN
                INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                VALUES (NEW.id, 'Status Updated', 
                        CONCAT('Status changed from ', OLD.status, ' to ', NEW.status), 
                        NEW.assigned_to);
            END IF;
            
            IF OLD.assigned_to IS NULL AND NEW.assigned_to IS NOT NULL THEN
                INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                VALUES (NEW.id, 'Assigned to Counselor', 
                        CONCAT('Report assigned to counselor ID: ', NEW.assigned_to), 
                        NEW.assigned_to);
            END IF;
        END
    ");

    echo "✓ Created trigger for status updates<br>";

    // ========== CREATE TEST DATA ==========

    // Create some test reports
    echo "<br><strong>Creating test data...</strong><br>";

    // Get user IDs
    $stmt = $db->query("SELECT id, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $admin_id = null;
    $counselor_id = null;
    $student_id = null;

    foreach ($users as $user) {
        if ($user['role'] == 'admin')
            $admin_id = $user['id'];
        if ($user['role'] == 'counselor')
            $counselor_id = $user['id'];
        if ($user['role'] == 'student')
            $student_id = $user['id'];
    }

    // Insert some test reports
    $test_reports = [
        [
            'user_id' => $student_id,
            'anonymity_level' => 'identified',
            'contact_name' => 'Jane Smith',
            'contact_email' => 'student@scdps.edu',
            'incident_type' => 'harassment',
            'incident_date' => date('Y-m-d', strtotime('-7 days')),
            'incident_description' => 'Received multiple threatening messages on social media from an anonymous account.',
            'impact_statement' => 'Feeling anxious and unsafe on campus. Difficulty concentrating on studies.',
            'priority' => 'medium',
            'status' => 'in_progress',
            'support_needed' => 'counseling',
            'assigned_to' => $counselor_id
        ],
        [
            'user_id' => $student_id,
            'anonymity_level' => 'anonymous',
            'incident_type' => 'bullying',
            'incident_date' => date('Y-m-d', strtotime('-3 days')),
            'incident_description' => 'Classmates sharing embarrassing photos in group chat without consent.',
            'impact_statement' => 'Feeling humiliated and isolated from peers.',
            'priority' => 'high',
            'status' => 'under_review',
            'support_needed' => 'tech'
        ],
        [
            'user_id' => null,
            'anonymity_level' => 'partial',
            'contact_name' => 'Anonymous User',
            'contact_email' => 'anonymous@example.com',
            'incident_type' => 'sextortion',
            'incident_date' => date('Y-m-d', strtotime('-1 day')),
            'incident_description' => 'Received threats to share private images unless money is sent.',
            'priority' => 'urgent',
            'status' => 'submitted',
            'support_needed' => 'security'
        ]
    ];

    foreach ($test_reports as $report) {
        $fields = implode(', ', array_keys($report));
        $placeholders = ':' . implode(', :', array_keys($report));

        $stmt = $db->prepare("INSERT INTO reports ($fields) VALUES ($placeholders)");
        $stmt->execute($report);
    }
    echo "✓ Created test reports<br>";

    // Create some test appointments
    $test_appointments = [
        [
            'counselor_id' => $counselor_id,
            'title' => 'Initial Counseling Session',
            'description' => 'Initial assessment and support planning for harassment case.',
            'appointment_date' => date('Y-m-d', strtotime('+2 days')),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'client_name' => 'Jane Smith',
            'client_email' => 'student@scdps.edu',
            'report_id' => 1,
            'status' => 'scheduled'
        ],
        [
            'counselor_id' => $counselor_id,
            'title' => 'Follow-up Session',
            'description' => 'Follow-up discussion on progress and additional support needed.',
            'appointment_date' => date('Y-m-d', strtotime('+7 days')),
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'client_name' => 'Jane Smith',
            'client_email' => 'student@scdps.edu',
            'report_id' => 1,
            'status' => 'scheduled'
        ]
    ];

    foreach ($test_appointments as $appointment) {
        $fields = implode(', ', array_keys($appointment));
        $placeholders = ':' . implode(', :', array_keys($appointment));

        $stmt = $db->prepare("INSERT INTO appointments ($fields) VALUES ($placeholders)");
        $stmt->execute($appointment);
    }
    echo "✓ Created test appointments<br>";

    // Create counselor assignments for the test reports
    $assignments = [
        [
            'report_id' => 1,
            'counselor_id' => $counselor_id,
            'assigned_by' => $admin_id,
            'assignment_reason' => 'Case matches counselor specialization',
            'status' => 'active'
        ]
    ];

    foreach ($assignments as $assignment) {
        $stmt = $db->prepare("
            INSERT INTO counselor_assignments (report_id, counselor_id, assigned_by, assignment_reason, status) 
            VALUES (:report_id, :counselor_id, :assigned_by, :assignment_reason, :status)
        ");
        $stmt->execute($assignment);
    }
    echo "✓ Created counselor assignments<br>";

    // ========== FINAL MESSAGE ==========

    echo "<br><h3 style='color: green; padding: 15px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 5px;'>✅ Database setup complete!</h3>";

    echo "<div style='background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin: 20px 0;'>";
    echo "<h4 style='margin-top: 0; color: var(--primary);'>Default Login Credentials:</h4>";
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #f8fafc;'>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #e2e8f0;'>Role</th>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #e2e8f0;'>Email</th>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #e2e8f0;'>Password</th>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'><strong>Administrator</strong></td>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'>admin@scdps.edu</td>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'>Admin123!</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'><strong>Counselor</strong></td>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'>counselor@scdps.edu</td>";
    echo "<td style='padding: 10px; border-bottom: 1px solid #e2e8f0;'>Admin123!</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td style='padding: 10px;'><strong>Student</strong></td>";
    echo "<td style='padding: 10px;'>student@scdps.edu</td>";
    echo "<td style='padding: 10px;'>Admin123!</td>";
    echo "</tr>";
    echo "</table>";
    echo "</div>";

    echo "<div style='background: #f0f9ff; padding: 15px; border-radius: 8px; border-left: 4px solid var(--primary); margin: 20px 0;'>";
    echo "<h4 style='margin-top: 0; color: var(--primary);'>What was created:</h4>";
    echo "<ul style='margin-bottom: 0;'>";
    echo "<li><strong>14 database tables</strong> with proper relationships</li>";
    echo "<li><strong>3 default users</strong> (admin, counselor, student)</li>";
    echo "<li><strong>27 system settings</strong> for configuration</li>";
    echo "<li><strong>3 test reports</strong> with different anonymity levels</li>";
    echo "<li><strong>2 test appointments</strong> for the counselor</li>";
    echo "<li><strong>Automatic triggers</strong> for report ID generation and timeline updates</li>";
    echo "</ul>";
    echo "</div>";

    echo "<div style='margin-top: 20px;'>";
    echo "<a href='../index.php' style='background: var(--primary); color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block; margin-right: 10px;'>Go to Homepage</a>";
    echo "<a href='../login.php' style='background: var(--success); color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block;'>Login to System</a>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='color: red; padding: 15px; background: #fee; border: 1px solid #fcc; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br>";
    echo "<strong>SQL Error Code:</strong> " . $e->getCode() . "<br>";
    echo "<strong>Error Info:</strong><br>";
    echo "<pre>" . htmlspecialchars(print_r($db->errorInfo(), true)) . "</pre>";
    echo "</div>";

    // Try to continue with other operations if possible
    if (strpos($e->getMessage(), 'trigger') !== false) {
        echo "<div style='color: orange; padding: 15px; background: #fffbeb; border: 1px solid #fbbf24; border-radius: 5px; margin: 20px 0;'>";
        echo "<strong>Note:</strong> Trigger creation failed. This might be due to MySQL permissions. Tables and data were created successfully.<br>";
        echo "You can manually create triggers or continue without them.";
        echo "</div>";
    }
}
?>