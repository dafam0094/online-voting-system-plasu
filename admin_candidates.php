<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Get election details
$election = $conn->query("SELECT e.*, c.name as category_name FROM elections e JOIN categories c ON e.category_id = c.id WHERE e.id = $election_id")->fetch_assoc();

if (!$election) {
    header("Location: admin_elections.php");
    exit();
}

// Get candidates
$candidates = $conn->query("SELECT * FROM candidates WHERE election_id = $election_id ORDER BY position, fullname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidates - <?= $election['title'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover { background: rgba(255,255,255,0.1); color: white; }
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
                        <a href="admin_candidates.php" class="active"><i class="bi bi-person-badge"></i> Candidates</a>
                        <a href="admin_categories.php"><i class="bi bi-tags"></i> Categories</a>
                        <a href="admin_results.php"><i class="bi bi-pie-chart"></i> Results</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-person-badge"></i> Candidates</h2>
                        <h5><?= $election['title'] ?> (<?= $election['category_name'] ?>)</h5>
                    </div>
                    <div>
                        <a href="admin_add_candidates.php?election_id=<?= $election_id ?>" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Candidate
                        </a>
                        <a href="admin_elections.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Candidate List</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($candidates->num_rows > 0): ?>
                            <div class="row">
                                <?php while($c = $candidates->fetch_assoc()): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title"><?= $c['fullname'] ?></h5>
                                            <h6 class="card-subtitle mb-2 text-muted"><?= $c['position'] ?></h6>
                                            <p class="card-text small"><?= substr($c['manifesto'], 0, 100) ?>...</p>
                                            <div class="btn-group btn-group-sm">
                                                <a href="admin_edit_candidate.php?id=<?= $c['id'] ?>" class="btn btn-outline-warning">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="admin_delete_candidate.php?id=<?= $c['id'] ?>&election_id=<?= $election_id ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this candidate?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-center py-4">No candidates added yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>