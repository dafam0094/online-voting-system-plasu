<?php
include 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$faculty = $_SESSION['user_faculty'];
$department = $_SESSION['user_department'];
$user_name = $_SESSION['user_name'];

// Debug: Check what's in session
// echo "Faculty: $faculty, Department: $department"; // Uncomment to debug

// Generate voting code if not exists or expired
$code = $conn->query("
    SELECT * FROM voting_codes 
    WHERE user_id = $user_id AND is_used = FALSE AND expires_at > NOW()
    ORDER BY created_at DESC LIMIT 1
");

if ($code->num_rows == 0) {
    // Generate new code
    $new_code = strtoupper(substr(md5(uniqid()), 0, 4) . '-' . 
                           substr(md5(uniqid()), 0, 4) . '-' . 
                           substr(md5(uniqid()), 0, 4) . '-' . 
                           substr(md5(uniqid()), 0, 4));
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    $conn->query("INSERT INTO voting_codes (user_id, code, expires_at) 
                  VALUES ($user_id, '$new_code', '$expires')");
    $current_code = ['code' => $new_code, 'expires_at' => $expires];
} else {
    $current_code = $code->fetch_assoc();
}

// Get active filter from URL (default to 'all')
$active_filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// DEBUG: First, let's see what elections exist in the database
$debug_elections = $conn->query("
    SELECT e.*, c.name as category_name 
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active'
");
// echo "<div class='alert alert-info'>Total active elections: " . $debug_elections->num_rows . "</div>";

// FIXED QUERY: Properly handle faculty and department matching
$base_query = "
    SELECT e.*, c.name as category_name,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id AND user_id = $user_id) as has_voted,
           (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as total_candidates
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active'
";

// Add filter conditions based on selection
if ($active_filter == 'sug') {
    $filter_condition = " AND c.name = 'SUG'";
} 
elseif ($active_filter == 'faculty') {
    // IMPORTANT: Use TRIM to remove any extra spaces
    $filter_condition = " AND c.name = 'Faculty' AND TRIM(e.faculty) = TRIM('$faculty')";
} 
elseif ($active_filter == 'department') {
    // Department elections must match both faculty AND department
    $filter_condition = " AND c.name = 'Department' 
                          AND TRIM(e.faculty) = TRIM('$faculty') 
                          AND TRIM(e.department) = TRIM('$department')";
} 
else {
    // ALL elections user can vote in
    $filter_condition = " AND (
        (c.name = 'SUG') OR
        (c.name = 'Faculty' AND TRIM(e.faculty) = TRIM('$faculty')) OR
        (c.name = 'Department' AND TRIM(e.faculty) = TRIM('$faculty') AND TRIM(e.department) = TRIM('$department'))
    )";
}

// Get filtered elections
$sql = $base_query . $filter_condition . " ORDER BY e.end_date ASC";
$elections = $conn->query($sql);

// DEBUG: Uncomment to see the actual SQL query
// echo "<div class='alert alert-secondary'><small>SQL: " . htmlspecialchars($sql) . "</small></div>";

// Get counts for each category with proper matching
$sug_count = $conn->query("
    SELECT COUNT(*) as count FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active' AND c.name = 'SUG'
")->fetch_assoc()['count'];

$faculty_count = $conn->query("
    SELECT COUNT(*) as count FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active' AND c.name = 'Faculty' 
    AND TRIM(e.faculty) = TRIM('$faculty')
")->fetch_assoc()['count'];

$dept_count = $conn->query("
    SELECT COUNT(*) as count FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'active' AND c.name = 'Department' 
    AND TRIM(e.faculty) = TRIM('$faculty') 
    AND TRIM(e.department) = TRIM('$department')
")->fetch_assoc()['count'];

// Get voted elections
$voted = $conn->query("
    SELECT e.title, v.created_at, c.name as category_name
    FROM votes v
    JOIN elections e ON v.election_id = e.id
    JOIN categories c ON e.category_id = c.id
    WHERE v.user_id = $user_id
    ORDER BY v.created_at DESC
    LIMIT 10
");

// Get upcoming elections
$upcoming = $conn->query("
    SELECT e.*, c.name as category_name
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'pending' AND e.start_date > NOW()
    AND e.start_date < DATE_ADD(NOW(), INTERVAL 7 DAY)
    AND (
        (c.name = 'SUG') OR
        (c.name = 'Faculty' AND TRIM(e.faculty) = TRIM('$faculty')) OR
        (c.name = 'Department' AND TRIM(e.faculty) = TRIM('$faculty') AND TRIM(e.department) = TRIM('$department'))
    )
    ORDER BY e.start_date ASC
    LIMIT 5
");
?>

<!-- Add this temporary debug section at the top of your page (remove after fixing) -->
<?php if (isset($_GET['debug'])): ?>
<div class="container mt-3">
    <div class="card bg-light">
        <div class="card-header bg-warning">
            <h5>Debug Information</h5>
        </div>
        <div class="card-body">
            <p><strong>Your Details:</strong></p>
            <ul>
                <li>Faculty: <strong><?= $faculty ?></strong></li>
                <li>Department: <strong><?= $department ?></strong></li>
            </ul>
            
            <p><strong>Active Elections in Database:</strong></p>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Faculty</th>
                        <th>Department</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $all_elec = $conn->query("
                        SELECT e.*, c.name as cat_name 
                        FROM elections e 
                        JOIN categories c ON e.category_id = c.id 
                        WHERE e.status = 'active'
                    ");
                    while($ae = $all_elec->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?= $ae['id'] ?></td>
                        <td><?= $ae['title'] ?></td>
                        <td><?= $ae['cat_name'] ?></td>
                        <td><?= $ae['faculty'] ?: 'NULL' ?></td>
                        <td><?= $ae['department'] ?: 'NULL' ?></td>
                        <td><?= $ae['status'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <p><strong>Your Query:</strong></p>
            <pre><?= htmlspecialchars($sql) ?></pre>
            
            <p><strong>Results:</strong> <?= $elections->num_rows ?> elections found</p>
        </div>
    </div>
</div>
<?php endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .welcome-banner { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            border-radius: 15px; 
            padding: 30px; 
            margin-bottom: 30px; 
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        .voting-code { 
            background: #fff3cd; 
            border: 2px dashed #ffc107; 
            padding: 20px; 
            border-radius: 10px; 
            text-align: center; 
            font-size: 28px; 
            font-family: 'Courier New', monospace; 
            letter-spacing: 5px;
            font-weight: bold;
        }
        .category-btn {
            padding: 15px 25px;
            border-radius: 10px;
            transition: all 0.3s;
            text-align: center;
            cursor: pointer;
            border: none;
            width: 100%;
            font-weight: 600;
        }
        .category-btn.active {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .category-btn.sug { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .category-btn.faculty { background: linear-gradient(135deg, #f093fb, #f5576c); color: white; }
        .category-btn.department { background: linear-gradient(135deg, #4facfe, #00f2fe); color: white; }
        .category-btn.all { background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; }
        
        .election-card { 
            transition: transform 0.3s, box-shadow 0.3s; 
            border: none; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            height: 100%;
            border-radius: 15px;
            overflow: hidden;
        }
        .election-card:hover { 
            transform: translateY(-10px); 
            box-shadow: 0 20px 30px rgba(0,0,0,0.15);
        }
        .election-card.sug { border-top: 5px solid #667eea; }
        .election-card.faculty { border-top: 5px solid #f5576c; }
        .election-card.department { border-top: 5px solid #4facfe; }
        
        .category-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .category-badge.sug { background: #e6e9ff; color: #667eea; }
        .category-badge.faculty { background: #ffe6e9; color: #f5576c; }
        .category-badge.department { background: #e6f3ff; color: #4facfe; }
        
        .countdown-timer {
            font-size: 14px;
            font-weight: bold;
            color: #dc3545;
            background: #ffe6e8;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        .candidate-count {
            background: #e9ecef;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 13px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-shield-check"></i> PLASU Voting System
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link text-white">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($user_name) ?>
                </span>
                <a href="logout.php" class="nav-link">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <!-- Welcome Banner with Stats -->
        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2 class="display-6 fw-bold">Welcome back, <?= explode(' ', $user_name)[0] ?>! 👋</h2>
                    <p class="lead mb-0">Faculty of <?= htmlspecialchars($faculty) ?></p>
                    <p class="mb-0">Department of <?= htmlspecialchars($department) ?></p>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-4">
                            <div class="stat-card">
                                <div class="stat-value"><?= $sug_count ?></div>
                                <small>SUG Elections</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-card">
                                <div class="stat-value"><?= $faculty_count ?></div>
                                <small>Faculty Elections</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-card">
                                <div class="stat-value"><?= $dept_count ?></div>
                                <small>Dept Elections</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Voting Code Section -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-key-fill"></i> Your One-Time Voting Code</h5>
                    </div>
                    <div class="card-body">
                        <div class="voting-code">
                            <span class="text-warning">🔐</span> <?= $current_code['code'] ?> <span class="text-warning">🔐</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <i class="bi bi-info-circle-fill text-info"></i>
                                <small class="text-muted"> Use this code to cast your vote. One code per election.</small>
                            </div>
                            <div class="countdown-timer">
                                <i class="bi bi-hourglass-split"></i> 
                                Expires: <?= date('M d, Y H:i', strtotime($current_code['expires_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Category Filter Buttons -->
        <div class="row mb-4">
            <div class="col-md-3 mb-2">
                <a href="?filter=all" class="text-decoration-none">
                    <div class="category-btn all <?= $active_filter == 'all' ? 'active' : '' ?>">
                        <i class="bi bi-grid-3x3-gap-fill"></i> All Elections
                        <br><small>View everything</small>
                    </div>
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="?filter=sug" class="text-decoration-none">
                    <div class="category-btn sug <?= $active_filter == 'sug' ? 'active' : '' ?>">
                        <i class="bi bi-people-fill"></i> SUG Elections
                        <br><small><?= $sug_count ?> available</small>
                    </div>
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="?filter=faculty" class="text-decoration-none">
                    <div class="category-btn faculty <?= $active_filter == 'faculty' ? 'active' : '' ?>">
                        <i class="bi bi-building"></i> Faculty Elections
                        <br><small><?= $faculty_count ?> in <?= htmlspecialchars($faculty) ?></small>
                    </div>
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="?filter=department" class="text-decoration-none">
                    <div class="category-btn department <?= $active_filter == 'department' ? 'active' : '' ?>">
                        <i class="bi bi-diagram-3-fill"></i> Department Elections
                        <br><small><?= $dept_count ?> in <?= htmlspecialchars($department) ?></small>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- Active Elections Display -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">
                <i class="bi bi-calendar-check-fill text-primary"></i> 
                <?php 
                if ($active_filter == 'sug') echo "SUG Elections";
                elseif ($active_filter == 'faculty') echo "Faculty of $faculty Elections";
                elseif ($active_filter == 'department') echo "Department of $department Elections";
                else echo "All Available Elections";
                ?>
            </h4>
            <span class="badge bg-primary p-2"><?= $elections->num_rows ?> Active</span>
        </div>
        
        <div class="row">
            <?php if ($elections && $elections->num_rows > 0): ?>
                <?php while($election = $elections->fetch_assoc()): 
                    $card_class = '';
                    if ($election['category_name'] == 'SUG') $card_class = 'sug';
                    elseif ($election['category_name'] == 'Faculty') $card_class = 'faculty';
                    elseif ($election['category_name'] == 'Department') $card_class = 'department';
                ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card election-card <?= $card_class ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="category-badge <?= $card_class ?>">
                                    <?php 
                                    if ($election['category_name'] == 'SUG') echo '<i class="bi bi-people-fill"></i> SUG';
                                    elseif ($election['category_name'] == 'Faculty') echo '<i class="bi bi-building"></i> Faculty';
                                    else echo '<i class="bi bi-diagram-3-fill"></i> Department';
                                    ?>
                                </span>
                                <span class="candidate-count">
                                    <i class="bi bi-person-badge"></i> <?= $election['total_candidates'] ?> Candidates
                                </span>
                            </div>
                            
                            <h5 class="card-title fw-bold mt-2"><?= htmlspecialchars($election['title']) ?></h5>
                            
                            <?php if ($election['category_name'] != 'SUG'): ?>
                                <p class="small text-muted mb-2">
                                    <i class="bi bi-geo-alt-fill"></i> 
                                    <?= htmlspecialchars($election['faculty']) ?>
                                    <?php if ($election['department']): ?>
                                        <br><i class="bi bi-arrow-right-short"></i> <?= htmlspecialchars($election['department']) ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                            
                            <p class="card-text small text-muted mb-3">
                                <?= htmlspecialchars(substr($election['description'] ?? 'No description', 0, 100)) ?>...
                            </p>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span><i class="bi bi-calendar"></i> Ends:</span>
                                    <span class="fw-bold"><?= date('M d, Y \a\t h:i A', strtotime($election['end_date'])) ?></span>
                                </div>
                                <div class="progress" style="height: 5px;">
                                    <?php
                                    $start = strtotime($election['start_date']);
                                    $end = strtotime($election['end_date']);
                                    $now = time();
                                    $total = $end - $start;
                                    $elapsed = $now - $start;
                                    $percentage = ($elapsed / $total) * 100;
                                    if ($percentage > 100) $percentage = 100;
                                    ?>
                                    <div class="progress-bar bg-<?= $percentage > 80 ? 'danger' : ($percentage > 50 ? 'warning' : 'success') ?>" 
                                         style="width: <?= $percentage ?>%"></div>
                                </div>
                            </div>
                            
                            <?php if ($election['has_voted'] > 0): ?>
                                <div class="alert alert-success py-2 mb-0 text-center">
                                    <i class="bi bi-check-circle-fill"></i> 
                                    <strong>You have voted in this election</strong>
                                </div>
                            <?php else: ?>
                                <a href="vote.php?election_id=<?= $election['id'] ?>" class="btn btn-primary w-100 py-2">
                                    <i class="bi bi-box-arrow-in-right"></i> Cast Your Vote Now
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center py-5">
                        <i class="bi bi-calendar-x display-1 d-block mb-3"></i>
                        <h4>No Active Elections</h4>
                        <p class="mb-3">There are no elections available for voting at this time.</p>
                        <a href="results.php" class="btn btn-outline-primary">
                            <i class="bi bi-bar-chart"></i> View Past Results
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Upcoming Elections Section -->
        <?php if ($upcoming && $upcoming->num_rows > 0): ?>
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Upcoming Elections (Next 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php while($next = $upcoming->fetch_assoc()): ?>
                            <div class="col-md-4 mb-3">
                                <div class="border-start border-4 border-info ps-3">
                                    <h6 class="fw-bold"><?= htmlspecialchars($next['title']) ?></h6>
                                    <p class="small text-muted mb-1"><?= $next['category_name'] ?></p>
                                    <p class="small mb-0">
                                        <i class="bi bi-calendar-check"></i> 
                                        Starts: <?= date('M d, Y h:i A', strtotime($next['start_date'])) ?>
                                    </p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Voting History -->
        <?php if ($voted && $voted->num_rows > 0): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Voting History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Election</th>
                                        <th>Category</th>
                                        <th>Date Voted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($vote = $voted->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($vote['title']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $vote['category_name'] == 'SUG' ? 'primary' : 
                                                ($vote['category_name'] == 'Faculty' ? 'danger' : 'info') 
                                            ?>">
                                                <?= $vote['category_name'] ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y h:i A', strtotime($vote['created_at'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Showing last 10 votes</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Help Button -->
    <div class="position-fixed bottom-0 end-0 p-3">
        <button class="btn btn-info btn-lg rounded-circle" style="width: 60px; height: 60px;" 
                onclick="alert('Need help? Contact the electoral committee at election@plasu.edu.ng')">
            <i class="bi bi-question-lg"></i>
        </button>
    </div>
    
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">Plateau State University Bokkos - Online Voting System</p>
            <small class="text-muted">Your voice matters. Vote wisely.</small>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh page every 5 minutes to update election status
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>