<?php
include 'includes/config.php';

// Add results_published column if it doesn't exist
$check_column = $conn->query("SHOW COLUMNS FROM elections LIKE 'results_published'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE elections ADD COLUMN results_published TINYINT DEFAULT 0 AFTER status");
}

// Get all elections that should show results (closed OR published active elections)
$elections_query = "
    SELECT e.*, c.name as category_name,
           (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as total_votes,
           (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as total_candidates
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE (e.status = 'closed' OR (e.status = 'active' AND e.results_published = 1))
    ORDER BY e.end_date DESC
";

$elections = $conn->query($elections_query);

if (!$elections) {
    die("Error fetching elections: " . $conn->error);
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
    <style>
        body { background: #f8f9fa; }
        .results-header { 
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%); 
            color: white; 
            padding: 60px 0; 
            margin-bottom: 40px; 
        }
        .election-card { 
            margin-bottom: 30px; 
            border: none; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-radius: 15px;
            overflow: hidden;
        }
        .candidate-progress { 
            height: 30px; 
            font-size: 14px; 
        }
        .winner-badge {
            background: gold;
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        .category-tag {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .category-tag.sug { background: #667eea; color: white; }
        .category-tag.faculty { background: #f5576c; color: white; }
        .category-tag.department { background: #4facfe; color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shield-check"></i> PLASU Voting System
            </a>
            <div class="navbar-nav ms-auto">
                <a href="index.php" class="nav-link">Home</a>
                <a href="student_dashboard.php" class="nav-link">Dashboard</a>
                <a href="results.php" class="nav-link active">Results</a>
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <a href="admin_dashboard.php" class="nav-link">Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <div class="results-header">
        <div class="container text-center">
            <h1 class="display-4">📊 Election Results</h1>
            <p class="lead">Official results of PLASU elections</p>
            <div class="mt-3">
                <span class="badge bg-light text-dark p-2">
                    <i class="bi bi-calendar"></i> <?= date('F j, Y') ?>
                </span>
            </div>
        </div>
    </div>
    
    <div class="container mb-5">
        <?php if ($elections && $elections->num_rows > 0): ?>
            <!-- Filter buttons -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="btn-group" role="group">
                        <button class="btn btn-outline-primary active" onclick="filterResults('all')">All</button>
                        <button class="btn btn-outline-primary" onclick="filterResults('SUG')">SUG</button>
                        <button class="btn btn-outline-primary" onclick="filterResults('Faculty')">Faculty</button>
                        <button class="btn btn-outline-primary" onclick="filterResults('Department')">Department</button>
                    </div>
                </div>
            </div>
            
            <?php while($election = $elections->fetch_assoc()): 
                // Get candidates with vote counts
                $candidates_query = "
                    SELECT c.*, 
                           (SELECT COUNT(*) FROM votes WHERE candidate_id = c.id) as vote_count
                    FROM candidates c
                    WHERE c.election_id = {$election['id']}
                    ORDER BY vote_count DESC
                ";
                
                $candidates = $conn->query($candidates_query);
                
                if (!$candidates) {
                    echo "<div class='alert alert-warning'>Error loading candidates for election {$election['id']}</div>";
                    continue;
                }
                
                $total = $election['total_votes'] ?: 0;
                
                // Determine category class for styling
                $category_class = 'sug';
                if ($election['category_name'] == 'Faculty') $category_class = 'faculty';
                if ($election['category_name'] == 'Department') $category_class = 'department';
            ?>
            
            <div class="card election-card <?= $category_class ?>-card" data-category="<?= $election['category_name'] ?>">
                <div class="card-header bg-dark text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= htmlspecialchars($election['title']) ?></h4>
                            <div class="mt-2">
                                <span class="category-tag <?= $category_class ?>">
                                    <?= htmlspecialchars($election['category_name']) ?>
                                </span>
                                <?php if ($election['faculty']): ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($election['faculty']) ?></span>
                                <?php endif; ?>
                                <?php if ($election['department']): ?>
                                    <span class="badge bg-info"><?= htmlspecialchars($election['department']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-info p-2">Total Votes: <?= number_format($total) ?></span>
                            <?php if ($election['status'] == 'active'): ?>
                                <span class="badge bg-warning text-dark p-2">Live Results</span>
                            <?php else: ?>
                                <span class="badge bg-secondary p-2">Final Results</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($candidates && $candidates->num_rows > 0): 
                        $winner_votes = 0;
                        $winner_name = '';
                        
                        // Find winner
                        while($cand = $candidates->fetch_assoc()) {
                            if ($cand['vote_count'] > $winner_votes) {
                                $winner_votes = $cand['vote_count'];
                                $winner_name = $cand['fullname'];
                            }
                        }
                        
                        // Reset pointer
                        $candidates->data_seek(0);
                    ?>
                    
                        <!-- Winner Announcement -->
                        <?php if ($winner_votes > 0): ?>
                        <div class="alert alert-success text-center mb-4">
                            <i class="bi bi-trophy-fill"></i> 
                            <strong>Current Winner:</strong> <?= htmlspecialchars($winner_name) ?> 
                            (<?= $winner_votes ?> votes, <?= $total > 0 ? round(($winner_votes/$total)*100, 1) : 0 ?>%)
                        </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <?php while($cand = $candidates->fetch_assoc()): 
                                $percentage = $total > 0 ? round(($cand['vote_count'] / $total) * 100, 1) : 0;
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="card h-100 <?= $cand['vote_count'] == $winner_votes && $winner_votes > 0 ? 'border-warning' : '' ?>">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php if ($cand['photo'] && file_exists($cand['photo'])): ?>
                                                <img src="<?= $cand['photo'] ?>" class="rounded-circle me-3" 
                                                     style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 50px; height: 50px;">
                                                    <?= strtoupper(substr($cand['fullname'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h5 class="mb-0"><?= htmlspecialchars($cand['fullname']) ?></h5>
                                                <small class="text-muted"><?= htmlspecialchars($cand['position']) ?></small>
                                            </div>
                                            <?php if ($cand['vote_count'] == $winner_votes && $winner_votes > 0): ?>
                                                <span class="ms-auto winner-badge">🏆</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between">
                                                <span class="fw-bold"><?= number_format($cand['vote_count']) ?> votes</span>
                                                <span class="text-primary"><?= $percentage ?>%</span>
                                            </div>
                                            <div class="progress candidate-progress">
                                                <div class="progress-bar progress-bar-striped <?= $percentage > 50 ? 'bg-success' : 'bg-info' ?>" 
                                                     role="progressbar" 
                                                     style="width: <?= $percentage ?>%;" 
                                                     aria-valuenow="<?= $percentage ?>" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if ($cand['manifesto']): ?>
                                            <div class="small text-muted mt-2">
                                                <i class="bi bi-quote"></i> 
                                                <?= htmlspecialchars(substr($cand['manifesto'], 0, 100)) ?>...
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="text-center mt-3 pt-3 border-top">
                            <p class="mb-0 text-muted">
                                <i class="bi bi-people"></i> Total Voter Turnout: 
                                <strong><?= number_format($total) ?></strong> votes cast
                                <?php if ($election['total_candidates'] > 0): ?>
                                    | <i class="bi bi-person-badge"></i> 
                                    <?= $election['total_candidates'] ?> candidates contested
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center py-4">
                            <i class="bi bi-info-circle display-4 d-block mb-3"></i>
                            <h5>No Candidates Found</h5>
                            <p class="mb-0">This election has no candidates yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
            
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-bar-chart display-1 text-muted mb-4"></i>
                <h3>📭 No Published Results Yet</h3>
                <p class="text-muted lead">Check back later for official election results.</p>
                
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <div class="mt-4">
                        <a href="admin_elections.php" class="btn btn-primary btn-lg">
                            <i class="bi bi-gear"></i> Manage Elections
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mt-4">
                        <a href="index.php" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-house"></i> Return Home
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">Plateau State University Bokkos - Online Voting System</p>
            <small class="text-muted">Official Election Results • <?= date('Y') ?></small>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter results by category
        function filterResults(category) {
            // Update active button
            document.querySelectorAll('.btn-group .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter cards
            const cards = document.querySelectorAll('.election-card');
            cards.forEach(card => {
                if (category === 'all' || card.dataset.category === category) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        // Auto-refresh every 5 minutes for live results
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>