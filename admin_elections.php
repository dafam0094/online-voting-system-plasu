<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Handle status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = $conn->real_escape_string($_GET['status']);
    $conn->query("UPDATE elections SET status = '$status' WHERE id = $id");
    header("Location: admin_elections.php?msg=updated");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM elections WHERE id = $id");
    header("Location: admin_elections.php?msg=deleted");
    exit();
}

// Get all elections
$elections = $conn->query("
    SELECT e.*, c.name as category_name, a.username as created_by_name,
           (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as candidate_count,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as vote_count
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    JOIN admin a ON e.created_by = a.id
    ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Elections - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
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
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-calendar-check"></i> Manage Elections</h2>
                    <a href="admin_create_election.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Create New Election
                    </a>
                </div>
                
                <?php if (isset($_GET['msg'])): ?>
                    <?php if ($_GET['msg'] == 'created'): ?>
                        <div class="alert alert-success">Election created successfully!</div>
                    <?php elseif ($_GET['msg'] == 'updated'): ?>
                        <div class="alert alert-success">Election updated successfully!</div>
                    <?php elseif ($_GET['msg'] == 'deleted'): ?>
                        <div class="alert alert-success">Election deleted successfully!</div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">All Elections</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Category</th>
                                        <th>Faculty/Dept</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Candidates</th>
                                        <th>Votes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($e = $elections->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?= $e['id'] ?></td>
                                        <td><strong><?= $e['title'] ?></strong></td>
                                        <td><?= $e['category_name'] ?></td>
                                        <td>
                                            <?php if ($e['faculty']): ?>
                                                <small><?= $e['faculty'] ?></small>
                                                <?php if ($e['department']): ?>
                                                    <br><small class="text-muted"><?= $e['department'] ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <small class="text-muted">All Students</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= date('M d, H:i', strtotime($e['start_date'])) ?></small><br>
                                            <small>to <?= date('M d, H:i', strtotime($e['end_date'])) ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $status_colors = ['pending' => 'secondary', 'active' => 'success', 'closed' => 'danger'];
                                            $color = $status_colors[$e['status']];
                                            ?>
                                            <span class="badge bg-<?= $color ?>"><?= ucfirst($e['status']) ?></span>
                                        </td>
                                        <td><span class="badge bg-info"><?= $e['candidate_count'] ?></span></td>
                                        <td><span class="badge bg-warning text-dark"><?= $e['vote_count'] ?></span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="admin_candidates.php?election_id=<?= $e['id'] ?>" class="btn btn-outline-info" title="View Candidates">
                                                    <i class="bi bi-people"></i>
                                                </a>
                                                <a href="admin_edit_election.php?id=<?= $e['id'] ?>" class="btn btn-outline-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                        Status
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" href="?status=pending&id=<?= $e['id'] ?>">Pending</a></li>
                                                        <li><a class="dropdown-item" href="?status=active&id=<?= $e['id'] ?>">Active</a></li>
                                                        <li><a class="dropdown-item" href="?status=closed&id=<?= $e['id'] ?>">Closed</a></li>
                                                    </ul>
                                                </div>
                                                <a href="?delete=<?= $e['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this election? This will also delete all associated candidates and votes.')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>