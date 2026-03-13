<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();
$is_super = ($admin['role'] == 'super_admin');

$message = '';
$error = '';

// Create settings table if not exists
$conn->query("
    CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
        description TEXT,
        updated_by INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES admin(id)
    )
");

// Create backup table if not exists
$conn->query("
    CREATE TABLE IF NOT EXISTS backup_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        filename VARCHAR(255) NOT NULL,
        file_size INT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES admin(id)
    )
");

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    if (!$is_super) {
        $error = "Only super admin can modify settings!";
    } else {
        $settings = $_POST['settings'];
        foreach ($settings as $key => $value) {
            $value = $conn->real_escape_string($value);
            $conn->query("
                INSERT INTO settings (setting_key, setting_value, updated_by) 
                VALUES ('$key', '$value', $admin_id)
                ON DUPLICATE KEY UPDATE 
                setting_value = '$value', updated_by = $admin_id
            ");
        }
        $message = "Settings updated successfully!";
    }
}

// Handle system backup
if (isset($_GET['backup'])) {
    if (!$is_super) {
        $error = "Only super admin can create backups!";
    } else {
        // Create backup directory
        $backup_dir = "backups/";
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0777, true);
        }
        
        $filename = $backup_dir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Get all tables
        $tables = [];
        $result = $conn->query("SHOW TABLES");
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }
        
        $sql_content = "-- PLASU Voting System Backup\n";
        $sql_content .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($tables as $table) {
            // Get create table syntax
            $create = $conn->query("SHOW CREATE TABLE $table")->fetch_assoc();
            $sql_content .= "\n\n" . $create['Create Table'] . ";\n\n";
            
            // Get data
            $data = $conn->query("SELECT * FROM $table");
            while ($row = $data->fetch_assoc()) {
                $columns = array_keys($row);
                $values = array_values($row);
                
                // Escape values
                foreach ($values as $k => $v) {
                    $values[$k] = "'" . $conn->real_escape_string($v) . "'";
                }
                
                $sql_content .= "INSERT INTO $table (" . implode(", ", $columns) . ") VALUES (" . implode(", ", $values) . ");\n";
            }
        }
        
        file_put_contents($filename, $sql_content);
        $file_size = filesize($filename);
        
        $conn->query("INSERT INTO backup_logs (filename, file_size, created_by) VALUES ('$filename', $file_size, $admin_id)");
        
        $message = "Backup created successfully!";
    }
}

// Handle backup download
if (isset($_GET['download_backup'])) {
    $id = (int)$_GET['download_backup'];
    $backup = $conn->query("SELECT * FROM backup_logs WHERE id = $id")->fetch_assoc();
    if ($backup && file_exists($backup['filename'])) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($backup['filename']) . '"');
        header('Content-Length: ' . $backup['file_size']);
        readfile($backup['filename']);
        exit();
    }
}

// Get current settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get backup history
$backups = $conn->query("SELECT b.*, a.username FROM backup_logs b LEFT JOIN admin a ON b.created_by = a.id ORDER BY b.created_at DESC LIMIT 10");

// Get system stats
$system_stats = [
    'php_version' => phpversion(),
    'mysql_version' => $conn->query("SELECT VERSION() as ver")->fetch_assoc()['ver'],
    'total_admins' => $conn->query("SELECT COUNT(*) FROM admin")->fetch_row()[0],
    'total_students' => $conn->query("SELECT COUNT(*) FROM students")->fetch_row()[0],
    'total_users' => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    'total_elections' => $conn->query("SELECT COUNT(*) FROM elections")->fetch_row()[0],
    'total_votes' => $conn->query("SELECT COUNT(*) FROM votes")->fetch_row()[0],
    'database_size' => round($conn->query("
        SELECT SUM(data_length + index_length) / 1024 / 1024 
        FROM information_schema.tables 
        WHERE table_schema = 'plasu_voting'
    ")->fetch_row()[0], 2)
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .settings-card { border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .stat-box { text-align: center; padding: 20px; background: #f8f9fa; border-radius: 10px; transition: transform 0.3s; }
        .stat-box:hover { transform: translateY(-5px); background: #e9ecef; }
        .stat-value { font-size: 32px; font-weight: bold; color: #667eea; }
        .stat-label { color: #6c757d; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-white text-center">PLASU Voting</h4>
                    <hr class="bg-white">
                    <div class="mt-4">
                        <a href="admin_dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="admin_students.php"><i class="bi bi-people"></i> Students</a>
                        <a href="admin_elections.php"><i class="bi bi-calendar-check"></i> Elections</a>
                        <a href="admin_candidates.php"><i class="bi bi-person-badge"></i> Candidates</a>
                        <a href="admin_results.php"><i class="bi bi-pie-chart"></i> Results</a>
                        <a href="admin_admins.php"><i class="bi bi-shield-lock"></i> Admins</a>
                        <a href="admin_settings.php" class="active"><i class="bi bi-gear"></i> Settings</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-gear"></i> System Settings</h2>
                    <div>
                        <a href="?backup=1" class="btn btn-success me-2" onclick="return confirm('Create new system backup?')">
                            <i class="bi bi-database"></i> Backup Now
                        </a>
                        <span class="badge bg-<?= $is_super ? 'success' : 'warning' ?> p-2">
                            <?= $is_super ? 'Super Admin' : 'Admin (Read Only)' ?>
                        </span>
                    </div>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- System Stats Row -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-value"><?= $system_stats['total_users'] ?></div>
                            <div class="stat-label">Registered Voters</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-value"><?= $system_stats['total_elections'] ?></div>
                            <div class="stat-label">Total Elections</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-value"><?= $system_stats['total_votes'] ?></div>
                            <div class="stat-label">Votes Cast</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-value"><?= $system_stats['database_size'] ?> MB</div>
                            <div class="stat-label">Database Size</div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="settingsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                            <i class="bi bi-sliders"></i> General Settings
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                            <i class="bi bi-shield"></i> Security
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="backup-tab" data-bs-toggle="tab" data-bs-target="#backup" type="button" role="tab">
                            <i class="bi bi-database"></i> Backup & Restore
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button" role="tab">
                            <i class="bi bi-info-circle"></i> System Info
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="settingsTabContent">
                    <!-- General Settings Tab -->
                    <div class="tab-pane fade show active" id="general" role="tabpanel">
                        <div class="card settings-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">General Configuration</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">System Name</label>
                                            <input type="text" name="settings[system_name]" class="form-control" 
                                                   value="<?= $settings['system_name'] ?? 'PLASU Voting System' ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                            <small class="text-muted">Name displayed on all pages</small>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Institution Name</label>
                                            <input type="text" name="settings[institution_name]" class="form-control" 
                                                   value="<?= $settings['institution_name'] ?? 'Plateau State University Bokkos' ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Admin Email</label>
                                            <input type="email" name="settings[admin_email]" class="form-control" 
                                                   value="<?= $settings['admin_email'] ?? 'admin@plasu.edu.ng' ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Time Zone</label>
                                            <select name="settings[timezone]" class="form-select" <?= !$is_super ? 'disabled' : '' ?>>
                                                <option value="Africa/Lagos" <?= ($settings['timezone'] ?? 'Africa/Lagos') == 'Africa/Lagos' ? 'selected' : '' ?>>Lagos (West Africa Time)</option>
                                                <option value="Africa/Cairo" <?= ($settings['timezone'] ?? '') == 'Africa/Cairo' ? 'selected' : '' ?>>Cairo</option>
                                                <option value="Africa/Johannesburg" <?= ($settings['timezone'] ?? '') == 'Africa/Johannesburg' ? 'selected' : '' ?>>Johannesburg</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <hr>
                                    
                                    <h6 class="mb-3">Election Rules</h6>
                                    
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Voting Code Expiry (hours)</label>
                                            <input type="number" name="settings[code_expiry]" class="form-control" 
                                                   value="<?= $settings['code_expiry'] ?? 24 ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Max Candidates per Election</label>
                                            <input type="number" name="settings[max_candidates]" class="form-control" 
                                                   value="<?= $settings['max_candidates'] ?? 50 ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Results Display</label>
                                            <select name="settings[results_display]" class="form-select" <?= !$is_super ? 'disabled' : '' ?>>
                                                <option value="percentage" <?= ($settings['results_display'] ?? 'percentage') == 'percentage' ? 'selected' : '' ?>>Show Percentages</option>
                                                <option value="count" <?= ($settings['results_display'] ?? '') == 'count' ? 'selected' : '' ?>>Show Vote Counts</option>
                                                <option value="both" <?= ($settings['results_display'] ?? '') == 'both' ? 'selected' : '' ?>>Show Both</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <?php if ($is_super): ?>
                                        <button type="submit" name="update_settings" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Save Settings
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security" role="tabpanel">
                        <div class="card settings-card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">Security Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Session Timeout (minutes)</label>
                                            <input type="number" name="settings[session_timeout]" class="form-control" 
                                                   value="<?= $settings['session_timeout'] ?? 30 ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Max Login Attempts</label>
                                            <input type="number" name="settings[max_login_attempts]" class="form-control" 
                                                   value="<?= $settings['max_login_attempts'] ?? 5 ?>"
                                                   <?= !$is_super ? 'disabled' : '' ?>>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-check-label">
                                                <input type="checkbox" name="settings[require_email_verification]" class="form-check-input" 
                                                       value="1" <?= ($settings['require_email_verification'] ?? 0) ? 'checked' : '' ?>
                                                       <?= !$is_super ? 'disabled' : '' ?>>
                                                Require Email Verification
                                            </label>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-check-label">
                                                <input type="checkbox" name="settings[enable_recaptcha]" class="form-check-input" 
                                                       value="1" <?= ($settings['enable_recaptcha'] ?? 0) ? 'checked' : '' ?>
                                                       <?= !$is_super ? 'disabled' : '' ?>>
                                                Enable reCAPTCHA on Login
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <?php if ($is_super): ?>
                                        <button type="submit" name="update_settings" class="btn btn-warning">
                                            <i class="bi bi-shield"></i> Update Security
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Backup Tab -->
                    <div class="tab-pane fade" id="backup" role="tabpanel">
                        <div class="card settings-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Backup History</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Filename</th>
                                                <th>Size</th>
                                                <th>Created By</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($backups->num_rows > 0): ?>
                                                <?php while($b = $backups->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= $b['id'] ?></td>
                                                    <td><?= basename($b['filename']) ?></td>
                                                    <td><?= round($b['file_size'] / 1024, 2) ?> KB</td>
                                                    <td><?= $b['username'] ?? 'System' ?></td>
                                                    <td><?= date('M d, Y H:i', strtotime($b['created_at'])) ?></td>
                                                    <td>
                                                        <a href="?download_backup=<?= $b['id'] ?>" class="btn btn-sm btn-success">
                                                            <i class="bi bi-download"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr><td colspan="6" class="text-center py-4">No backups yet</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- System Info Tab -->
                    <div class="tab-pane fade" id="system" role="tabpanel">
                        <div class="card settings-card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">System Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table">
                                    <tr>
                                        <th>PHP Version</th>
                                        <td><?= $system_stats['php_version'] ?></td>
                                    </tr>
                                    <tr>
                                        <th>MySQL Version</th>
                                        <td><?= $system_stats['mysql_version'] ?></td>
                                    </tr>
                                    <tr>
                                        <th>Server Software</th>
                                        <td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></td>
                                    </tr>
                                    <tr>
                                        <th>Database Name</th>
                                        <td>plasu_voting</td>
                                    </tr>
                                    <tr>
                                        <th>Total Tables</th>
                                        <td><?= $conn->query("SHOW TABLES")->num_rows ?></td>
                                    </tr>
                                    <tr>
                                        <th>Upload Max Size</th>
                                        <td><?= ini_get('upload_max_filesize') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Session Save Path</th>
                                        <td><?= session_save_path() ?: 'Default' ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>