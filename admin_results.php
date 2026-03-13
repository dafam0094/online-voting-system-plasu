<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get all elections with results
$elections = $conn->query("
    SELECT e.*, c.name as category_name,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as total_votes
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.status = 'closed' OR e.status = 'active'
    ORDER BY e.created_at DESC
");

// Handle publish/unpublish
if (isset($_GET['publish'])) {
    $id = (int)$_GET['publish'];
    $conn->query("UPDATE elections SET results_published = 1 WHERE id = $id");
    header("Location: admin_results.php?msg=published");
    exit();
}

if (isset($_GET['unpublish'])) {
    $id = (int)$_GET['unpublish'];
    $conn->query("UPDATE elections SET results_published = 0 WHERE id = $id");
    header("Location: admin_results.php?msg=unpublished");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .result-card { transition: transform 0.3s; }
        .result-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .winner-badge { background: gold; color: #000; padding: 5px 10px; border-radius: 20px; font-weight: bold; }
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
                        <a href="admin_results.php" class="active"><i class="bi bi-pie-chart"></i> Results</a>
                        <a href="admin_admins.php"><i class="bi bi-shield-lock"></i> Admins</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-4"><i class="bi bi-pie-chart"></i> Election Results Management</h2>
                
                <?php if (isset($_GET['msg'])): ?>
                    <?php if ($_GET['msg'] == 'published'): ?>
                        <div class="alert alert-success">Results published successfully!</div>
                    <?php elseif ($_GET['msg'] == 'unpublished'): ?>
                        <div class="alert alert-warning">Results unpublished.</div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php while($election = $elections->fetch_assoc()): 
                    // Get candidates with votes
                    $candidates = $conn->query("
                        SELECT c.*, 
                               (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) as vote_count
                        FROM candidates c
                        WHERE c.election_id = {$election['id']}
                        ORDER BY vote_count DESC
                    ");
                    
                    $total = $election['total_votes'];
                    $winner_votes = 0;
                    $winner_name = '';
                ?>
                
                <div class="card mb-4 result-card">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?= $election['title'] ?> (<?= $election['category_name'] ?>)</h5>
                        <div>
                            <span class="badge bg-<?= $election['status'] == 'active' ? 'success' : 'secondary' ?> me-2">
                                <?= ucfirst($election['status']) ?>
                            </span>
                            <span class="badge bg-info me-2">Total Votes: <?= $total ?></span>
                            
                            <?php if ($election['status'] == 'closed'): ?>
                                <?php if ($election['results_published'] ?? 0): ?>
                                    <a href="?unpublish=<?= $election['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-eye-slash"></i> Unpublish
                                    </a>
                                <?php else: ?>
                                    <a href="?publish=<?= $election['id'] ?>" class="btn btn-sm btn-success">
                                        <i class="bi bi-eye"></i> Publish Results
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <a href="admin_print_results.php?id=<?= $election['id'] ?>" class="btn btn-sm btn-light" target="_blank">
                                <i class="bi bi-printer"></i> Print
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($candidates->num_rows > 0): ?>
                            <div class="row">
                                <div class="col-md-8">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Candidate</th>
                                                <th>Position</th>
                                                <th>Votes</th>
                                                <th>Percentage</th>
                                                <th>Progress</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($cand = $candidates->fetch_assoc()): 
                                                $percentage = $total > 0 ? round(($cand['vote_count'] / $total) * 100, 1) : 0;
                                                if ($cand['vote_count'] > $winner_votes) {
                                                    $winner_votes = $cand['vote_count'];
                                                    $winner_name = $cand['fullname'];
                                                }
                                            ?>
                                            <tr>
                                                <td><strong><?= $cand['fullname'] ?></strong></td>
                                                <td><?= $cand['position'] ?></td>
                                                <td><span class="badge bg-primary"><?= $cand['vote_count'] ?></span></td>
                                                <td><?= $percentage ?>%</td>
                                                <td style="width: 200px;">
                                                    <div class="progress">
                                                        <div class="progress-bar bg-<?= $percentage > 50 ? 'success' : 'info' ?>" 
                                                             style="width: <?= $percentage ?>%">
                                                            <?= $percentage ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h6>Current Winner</h6>
                                            <h4 class="text-success"><?= $winner_name ?></h4>
                                            <p class="display-4"><?= $winner_votes ?></p>
                                            <p>votes</p>
                                            <?php if ($winner_votes > 0 && $total > 0): ?>
                                                <div class="winner-badge">
                                                    Leading by <?= round(($winner_votes/$total)*100, 1) ?>%
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-center py-3">No candidates in this election.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>