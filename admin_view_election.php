<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Check if election ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_elections.php");
    exit();
}

$election_id = (int)$_GET['id'];

// Get election details with all related information
$election = $conn->query("
    SELECT e.*, 
           c.name as category_name,
           c.description as category_description,
           a.username as created_by_name,
           a.fullname as created_by_fullname,
           (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as total_candidates,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as total_votes,
           (SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = e.id) as unique_voters,
           (SELECT COUNT(*) FROM users) as total_eligible_voters
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    JOIN admin a ON e.created_by = a.id
    WHERE e.id = $election_id
")->fetch_assoc();

if (!$election) {
    header("Location: admin_elections.php");
    exit();
}

// Get candidates with their vote counts
$candidates = $conn->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) as vote_count,
           (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) * 100.0 / 
           NULLIF((SELECT COUNT(*) FROM votes WHERE election_id = $election_id), 0) as percentage
    FROM candidates c
    WHERE c.election_id = $election_id
    ORDER BY vote_count DESC, c.position ASC
");

// Get recent votes (last 20)
$recent_votes = $conn->query("
    SELECT v.created_at, 
           u.fullname as voter_name,
           u.matric_number,
           u.faculty,
           u.department,
           c.fullname as candidate_name,
           c.position
    FROM votes v
    JOIN users u ON v.user_id = u.id
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.election_id = $election_id
    ORDER BY v.created_at DESC
    LIMIT 20
");

// Get voting statistics by faculty/department
$faculty_stats = $conn->query("
    SELECT u.faculty, 
           COUNT(DISTINCT u.id) as total_students,
           COUNT(DISTINCT v.user_id) as voted_count,
           COUNT(DISTINCT v.user_id) * 100.0 / COUNT(DISTINCT u.id) as turnout_percentage
    FROM users u
    LEFT JOIN votes v ON u.id = v.user_id AND v.election_id = $election_id
    WHERE u.faculty = '{$election['faculty']}' OR '{$election['category_name']}' = 'SUG'
    GROUP BY u.faculty
    ORDER BY turnout_percentage DESC
");

// Get hourly voting trend
$hourly_trend = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00') as hour,
           COUNT(*) as votes_per_hour
    FROM votes
    WHERE election_id = $election_id
    GROUP BY hour
    ORDER BY hour DESC
    LIMIT 24
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Election - <?= htmlspecialchars($election['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            padding: 20px;
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 40px; opacity: 0.2; position: absolute; right: 20px; top: 20px; }
        .winner-badge {
            background: gold;
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        .progress {
            height: 10px;
            border-radius: 5px;
        }
        .candidate-row {
            transition: background-color 0.3s;
        }
        .candidate-row:hover {
            background-color: #f8f9fa;
        }
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-closed { background: #f8d7da; color: #721c24; }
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
                        <a href="admin_elections.php" class="active"><i class="bi bi-calendar-check"></i> Elections</a>
                        <a href="admin_candidates.php"><i class="bi bi-person-badge"></i> Candidates</a>
                        <a href="admin_categories.php"><i class="bi bi-tags"></i> Categories</a>
                        <a href="admin_results.php"><i class="bi bi-pie-chart"></i> Results</a>
                        <a href="admin_admins.php"><i class="bi bi-shield-lock"></i> Admins</a>
                        <a href="admin_settings.php"><i class="bi bi-gear"></i> Settings</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-eye"></i> View Election Details</h2>
                        <p class="text-muted">
                            <a href="admin_elections.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Elections
                            </a>
                        </p>
                    </div>
                    <div>
                        <a href="admin_edit_election.php?id=<?= $election_id ?>" class="btn btn-warning me-2">
                            <i class="bi bi-pencil"></i> Edit Election
                        </a>
                        <a href="admin_candidates.php?election_id=<?= $election_id ?>" class="btn btn-info me-2">
                            <i class="bi bi-person-badge"></i> Manage Candidates
                        </a>
                        <a href="admin_results.php?election_id=<?= $election_id ?>" class="btn btn-success">
                            <i class="bi bi-pie-chart"></i> View Results
                        </a>
                    </div>
                </div>
                
                <!-- Election Status Banner -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3 class="mb-2"><?= htmlspecialchars($election['title']) ?></h3>
                                <p class="text-muted mb-2"><?= htmlspecialchars($election['description']) ?></p>
                                <div class="d-flex gap-3">
                                    <span class="badge bg-primary p-2"><?= htmlspecialchars($election['category_name']) ?></span>
                                    <span class="status-badge status-<?= $election['status'] ?> p-2">
                                        <?= strtoupper($election['status']) ?>
                                    </span>
                                    <?php if ($election['faculty']): ?>
                                        <span class="badge bg-secondary p-2"><?= htmlspecialchars($election['faculty']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($election['department']): ?>
                                        <span class="badge bg-info p-2"><?= htmlspecialchars($election['department']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <p class="mb-1"><i class="bi bi-calendar"></i> Start: <?= date('M d, Y h:i A', strtotime($election['start_date'])) ?></p>
                                <p class="mb-1"><i class="bi bi-calendar-check"></i> End: <?= date('M d, Y h:i A', strtotime($election['end_date'])) ?></p>
                                <p class="mb-0"><i class="bi bi-person"></i> Created by: <?= htmlspecialchars($election['created_by_fullname']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card bg-primary text-white position-relative">
                            <i class="bi bi-person-badge stat-icon"></i>
                            <h5>Total Candidates</h5>
                            <h2><?= $election['total_candidates'] ?></h2>
                            <small>Contesting in this election</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-success text-white position-relative">
                            <i class="bi bi-check-circle stat-icon"></i>
                            <h5>Total Votes</h5>
                            <h2><?= number_format($election['total_votes']) ?></h2>
                            <small>Votes cast</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-info text-white position-relative">
                            <i class="bi bi-people stat-icon"></i>
                            <h5>Unique Voters</h5>
                            <h2><?= number_format($election['unique_voters']) ?></h2>
                            <small>Out of <?= number_format($election['total_eligible_voters']) ?> eligible</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-warning text-dark position-relative">
                            <i class="bi bi-graph-up stat-icon"></i>
                            <h5>Turnout</h5>
                            <h2>
                                <?= $election['total_eligible_voters'] > 0 ? 
                                    round(($election['unique_voters'] / $election['total_eligible_voters']) * 100, 1) : 0 ?>%
                            </h2>
                            <small>Voter participation rate</small>
                        </div>
                    </div>
                </div>
                
                <!-- Two Column Layout -->
                <div class="row">
                    <!-- Left Column: Candidates List -->
                    <div class="col-md-7">
                        <div class="card mb-4">
                            <div class="card-header bg-dark text-white d-flex justify-content-between">
                                <h5 class="mb-0"><i class="bi bi-person-badge"></i> Candidates & Results</h5>
                                <a href="admin_candidates.php?election_id=<?= $election_id ?>" class="btn btn-sm btn-light">Manage</a>
                            </div>
                            <div class="card-body">
                                <?php if ($candidates && $candidates->num_rows > 0): 
                                    $winner_votes = 0;
                                    while($c = $candidates->fetch_assoc()) {
                                        if ($c['vote_count'] > $winner_votes) $winner_votes = $c['vote_count'];
                                    }
                                    $candidates->data_seek(0);
                                ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Candidate</th>
                                                    <th>Position</th>
                                                    <th>Votes</th>
                                                    <th>%</th>
                                                    <th>Progress</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($c = $candidates->fetch_assoc()): 
                                                    $is_winner = ($c['vote_count'] == $winner_votes && $winner_votes > 0);
                                                ?>
                                                <tr class="candidate-row <?= $is_winner ? 'table-success' : '' ?>">
                                                    <td>
                                                        <strong><?= htmlspecialchars($c['fullname']) ?></strong>
                                                        <?php if ($is_winner): ?>
                                                            <span class="winner-badge ms-2">🏆 WINNER</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($c['position']) ?></td>
                                                    <td><span class="badge bg-primary"><?= number_format($c['vote_count']) ?></span></td>
                                                    <td><?= round($c['percentage'], 1) ?>%</td>
                                                    <td style="width: 150px;">
                                                        <div class="progress">
                                                            <div class="progress-bar <?= $is_winner ? 'bg-success' : 'bg-info' ?>" 
                                                                 style="width: <?= $c['percentage'] ?>%"></div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info text-center py-4">
                                        <i class="bi bi-info-circle"></i> No candidates added yet.
                                        <a href="admin_add_candidates.php?election_id=<?= $election_id ?>" class="btn btn-sm btn-primary ms-3">
                                            Add Candidates
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Recent Votes -->
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Votes</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_votes && $recent_votes->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Time</th>
                                                    <th>Voter</th>
                                                    <th>Voted For</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($rv = $recent_votes->fetch_assoc()): ?>
                                                <tr>
                                                    <td><small><?= date('h:i A', strtotime($rv['created_at'])) ?></small></td>
                                                    <td>
                                                        <small><?= htmlspecialchars($rv['voter_name']) ?></small>
                                                        <br>
                                                        <small class="text-muted"><?= htmlspecialchars($rv['matric_number']) ?></small>
                                                    </td>
                                                    <td>
                                                        <small class="fw-bold"><?= htmlspecialchars($rv['candidate_name']) ?></small>
                                                        <br>
                                                        <small class="text-muted"><?= htmlspecialchars($rv['position']) ?></small>
                                                    </td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">No votes recorded yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column: Stats & Charts -->
                    <div class="col-md-5">
                        <!-- Turnout by Faculty -->
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-building"></i> Turnout by Faculty</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($faculty_stats && $faculty_stats->num_rows > 0): ?>
                                    <?php while($fs = $faculty_stats->fetch_assoc()): ?>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between">
                                                <span><?= htmlspecialchars($fs['faculty']) ?></span>
                                                <span class="fw-bold"><?= round($fs['turnout_percentage'], 1) ?>%</span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-success" 
                                                     style="width: <?= $fs['turnout_percentage'] ?>%"></div>
                                            </div>
                                            <small class="text-muted">
                                                <?= $fs['voted_count'] ?> of <?= $fs['total_students'] ?> voted
                                            </small>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-muted">No faculty data available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Voting Trend Chart -->
                        <div class="card mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Voting Trend (Last 24 Hours)</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="trendChart" height="200"></canvas>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="admin_candidates.php?election_id=<?= $election_id ?>" class="btn btn-outline-primary">
                                        <i class="bi bi-person-plus"></i> Add/Edit Candidates
                                    </a>
                                    <a href="admin_results.php?election_id=<?= $election_id ?>" class="btn btn-outline-success">
                                        <i class="bi bi-pie-chart"></i> View Full Results
                                    </a>
                                    <a href="admin_edit_election.php?id=<?= $election_id ?>" class="btn btn-outline-warning">
                                        <i class="bi bi-pencil"></i> Edit Election Details
                                    </a>
                                    <?php if ($election['status'] == 'pending'): ?>
                                        <a href="update_election_status.php?id=<?= $election_id ?>&status=active" 
                                           class="btn btn-success">
                                            <i class="bi bi-play"></i> Activate Election
                                        </a>
                                    <?php elseif ($election['status'] == 'active'): ?>
                                        <a href="update_election_status.php?id=<?= $election_id ?>&status=closed" 
                                           class="btn btn-danger">
                                            <i class="bi bi-stop"></i> Close Election
                                        </a>
                                    <?php endif; ?>
                                    <a href="export_results.php?id=<?= $election_id ?>" class="btn btn-outline-secondary">
                                        <i class="bi bi-download"></i> Export Results (CSV)
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Voting trend chart
        const ctx = document.getElementById('trendChart').getContext('2d');
        const hours = [];
        const votes = [];
        
        <?php 
        $hourly_trend->data_seek(0);
        while($ht = $hourly_trend->fetch_assoc()): 
        ?>
        hours.unshift('<?= date('H:00', strtotime($ht['hour'])) ?>');
        votes.unshift(<?= $ht['votes_per_hour'] ?>);
        <?php endwhile; ?>
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: hours,
                datasets: [{
                    label: 'Votes per Hour',
                    data: votes,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, stepSize: 1 }
                }
            }
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>