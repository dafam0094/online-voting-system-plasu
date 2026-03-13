<?php
session_start();
include 'includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];
$admin_role = $_SESSION['admin_role'];

// Get statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$registered_voters = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_elections = $conn->query("SELECT COUNT(*) as count FROM elections")->fetch_assoc()['count'];
$active_elections = $conn->query("SELECT COUNT(*) as count FROM elections WHERE status = 'active'")->fetch_assoc()['count'];
$total_votes = $conn->query("SELECT COUNT(*) as count FROM votes")->fetch_assoc()['count'];

// Get recent elections
$recent_elections = $conn->query("
    SELECT e.*, c.name as category_name 
    FROM elections e 
    JOIN categories c ON e.category_id = c.id 
    ORDER BY e.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 10px 20px;
            display: block;
            transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            padding-left: 30px;
        }
        .sidebar i {
            margin-right: 10px;
        }
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-center">PLASU Voting</h4>
                    <hr class="bg-white">
                    <div class="mt-4">
                        <a href="admin_dashboard.php" class="active">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <a href="admin_students.php">
                            <i class="bi bi-people"></i> Manage Students
                        </a>
                        <a href="admin_elections.php">
                            <i class="bi bi-calendar-check"></i> Elections
                        </a>
                        <a href="admin_candidates.php">
                            <i class="bi bi-person-badge"></i> Candidates
                        </a>
                        <a href="admin_categories.php">
                            <i class="bi bi-tags"></i> Categories
                        </a>
                        <a href="admin_results.php">
                            <i class="bi bi-pie-chart"></i> Results
                        </a>
                        <a href="admin_admins.php">
                            <i class="bi bi-shield-lock"></i> Admins
                        </a>
                        <a href="admin_settings.php">
                            <i class="bi bi-gear"></i> Settings
                        </a>
                        <hr class="bg-white">
                        <a href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="welcome-banner d-flex justify-content-between align-items-center">
                    <div>
                        <h3>Welcome, <?= $admin_name ?>!</h3>
                        <p class="mb-0">Role: <?= ucfirst($admin_role) ?> | Last login: <?= date('M d, Y H:i') ?></p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark p-2">System Time: <?= date('M d, Y h:i A') ?></span>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Total Students</h6>
                                        <h2><?= $total_students ?></h2>
                                    </div>
                                    <i class="bi bi-people display-4"></i>
                                </div>
                                <small>Pre-loaded for voting</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Registered Voters</h6>
                                        <h2><?= $registered_voters ?></h2>
                                    </div>
                                    <i class="bi bi-person-check display-4"></i>
                                </div>
                                <small><?= round(($registered_voters/$total_students)*100) ?>% of students</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-dark">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Total Elections</h6>
                                        <h2><?= $total_elections ?></h2>
                                    </div>
                                    <i class="bi bi-calendar-check display-4"></i>
                                </div>
                                <small><?= $active_elections ?> currently active</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Total Votes Cast</h6>
                                        <h2><?= $total_votes ?></h2>
                                    </div>
                                    <i class="bi bi-balloon display-4"></i>
                                </div>
                                <small>Across all elections</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <a href="admin_add_students.php" class="btn btn-primary me-2">
                                    <i class="bi bi-person-plus"></i> Add Students
                                </a>
                                <a href="admin_create_election.php" class="btn btn-success me-2">
                                    <i class="bi bi-plus-circle"></i> Create Election
                                </a>
                                <a href="admin_add_candidates.php" class="btn btn-warning me-2">
                                    <i class="bi bi-person-badge"></i> Add Candidates
                                </a>
                                <a href="admin_monitor.php" class="btn btn-info me-2">
                                    <i class="bi bi-eye"></i> Monitor Voting
                                </a>
                                <a href="admin_reports.php" class="btn btn-secondary">
                                    <i class="bi bi-file-text"></i> Generate Report
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Elections -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0">Recent Elections</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Title</th>
                                                <th>Category</th>
                                                <th>Status</th>
                                                <th>Start Date</th>
                                                <th>End Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($election = $recent_elections->fetch_assoc()): ?>
                                            <tr>
                                                <td>#<?= $election['id'] ?></td>
                                                <td><?= $election['title'] ?></td>
                                                <td><?= $election['category_name'] ?></td>
                                                <td>
                                                    <?php
                                                    $status_colors = [
                                                        'pending' => 'secondary',
                                                        'active' => 'success',
                                                        'closed' => 'danger'
                                                    ];
                                                    $color = $status_colors[$election['status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?= $color ?>"><?= ucfirst($election['status']) ?></span>
                                                </td>
                                                <td><?= date('M d, Y', strtotime($election['start_date'])) ?></td>
                                                <td><?= date('M d, Y', strtotime($election['end_date'])) ?></td>
                                                <td>
                                                    <a href="admin_view_election.php?id=<?= $election['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="admin_edit_election.php?id=<?= $election['id'] ?>" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Admin Users List -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0">Admin Users</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $admins = $conn->query("SELECT * FROM admin ORDER BY role DESC LIMIT 5");
                                while($admin = $admins->fetch_assoc()):
                                ?>
                                <div class="d-flex align-items-center mb-3 p-2 border rounded">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <?= strtoupper(substr($admin['fullname'], 0, 1)) ?>
                                    </div>
                                    <div class="ms-3">
                                        <strong><?= $admin['fullname'] ?></strong>
                                        <br>
                                        <small class="text-muted"><?= $admin['username'] ?> | <?= ucfirst($admin['role']) ?></small>
                                    </div>
                                    <div class="ms-auto">
                                        <span class="badge bg-success">Online</span>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                                <a href="admin_admins.php" class="btn btn-sm btn-outline-primary w-100">Manage All Admins</a>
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