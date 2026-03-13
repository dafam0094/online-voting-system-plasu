<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$message = '';
$error = '';

// Check if election ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_elections.php");
    exit();
}

$election_id = (int)$_GET['id'];

// Get election details
$election = $conn->query("
    SELECT e.*, c.name as category_name 
    FROM elections e
    JOIN categories c ON e.category_id = c.id
    WHERE e.id = $election_id
")->fetch_assoc();

if (!$election) {
    header("Location: admin_elections.php");
    exit();
}

// Get all categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = (int)$_POST['category_id'];
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $faculty = !empty($_POST['faculty']) ? $conn->real_escape_string($_POST['faculty']) : null;
    $department = !empty($_POST['department']) ? $conn->real_escape_string($_POST['department']) : null;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $conn->real_escape_string($_POST['status']);
    
    // Validation
    if (strtotime($end_date) <= strtotime($start_date)) {
        $error = "End date must be after start date!";
    } else {
        $update = $conn->prepare("
            UPDATE elections 
            SET category_id = ?, title = ?, description = ?, faculty = ?, 
                department = ?, start_date = ?, end_date = ?, status = ?
            WHERE id = ?
        ");
        $update->bind_param("isssssssi", $category_id, $title, $description, 
                           $faculty, $department, $start_date, $end_date, $status, $election_id);
        
        if ($update->execute()) {
            $message = "Election updated successfully!";
            // Refresh election data
            $election = $conn->query("
                SELECT e.*, c.name as category_name 
                FROM elections e
                JOIN categories c ON e.category_id = c.id
                WHERE e.id = $election_id
            ")->fetch_assoc();
        } else {
            $error = "Error updating election: " . $conn->error;
        }
    }
}

// Get category name for display
$current_category = $conn->query("SELECT name FROM categories WHERE id = {$election['category_id']}")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Election - <?= htmlspecialchars($election['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="bi bi-pencil-square"></i> Edit Election</h2>
                        <p class="text-muted">
                            <a href="admin_elections.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Elections
                            </a>
                            | 
                            <a href="admin_view_election.php?id=<?= $election_id ?>" class="text-decoration-none">
                                <i class="bi bi-eye"></i> View Election
                            </a>
                        </p>
                    </div>
                    <div>
                        <span class="status-badge status-<?= $election['status'] ?> p-3">
                            Current Status: <?= strtoupper($election['status']) ?>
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
                
                <form method="POST" id="electionForm">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h5 class="mb-3"><i class="bi bi-info-circle"></i> Basic Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Election Title</label>
                                <input type="text" name="title" class="form-control form-control-lg" 
                                       value="<?= htmlspecialchars($election['title']) ?>" required>
                                <small class="text-muted">Clear, descriptive title for the election</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Category</label>
                                <select name="category_id" class="form-select form-select-lg" required id="categorySelect">
                                    <option value="">Select Category</option>
                                    <?php while($cat = $categories->fetch_assoc()): ?>
                                        <option value="<?= $cat['id'] ?>" 
                                            <?= $cat['id'] == $election['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <small class="text-muted">Determines who can vote in this election</small>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($election['description']) ?></textarea>
                                <small class="text-muted">Explain the purpose and details of this election</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Scope Selection (Faculty/Department) -->
                    <div class="form-section" id="scopeSection" 
                         style="<?= $election['category_name'] == 'SUG' ? 'display: none;' : '' ?>">
                        <h5 class="mb-3"><i class="bi bi-geo-alt"></i> Election Scope</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Faculty</label>
                                <select name="faculty" class="form-select" id="facultySelect">
                                    <option value="">-- Select Faculty --</option>
                                    <option value="Faculty of Science" <?= $election['faculty'] == 'Faculty of Science' ? 'selected' : '' ?>>Faculty of Science</option>
                                    <option value="Faculty of Arts" <?= $election['faculty'] == 'Faculty of Arts' ? 'selected' : '' ?>>Faculty of Arts</option>
                                    <option value="Faculty of Law" <?= $election['faculty'] == 'Faculty of Law' ? 'selected' : '' ?>>Faculty of Law</option>
                                    <option value="Faculty of Education" <?= $election['faculty'] == 'Faculty of Education' ? 'selected' : '' ?>>Faculty of Education</option>
                                    <option value="Faculty of Social Sciences" <?= $election['faculty'] == 'Faculty of Social Sciences' ? 'selected' : '' ?>>Faculty of Social Sciences</option>
                                    <option value="Faculty of Engineering" <?= $election['faculty'] == 'Faculty of Engineering' ? 'selected' : '' ?>>Faculty of Engineering</option>
                                </select>
                                <small class="text-muted">Required for Faculty and Department elections</small>
                            </div>
                            
                            <div class="col-md-6 mb-3" id="departmentField">
                                <label class="form-label fw-bold">Department</label>
                                <input type="text" name="department" class="form-control" 
                                       value="<?= htmlspecialchars($election['department'] ?? '') ?>" 
                                       placeholder="e.g., Computer Science">
                                <small class="text-muted">Required only for Department elections</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Date and Time -->
                    <div class="form-section">
                        <h5 class="mb-3"><i class="bi bi-calendar"></i> Election Period</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Start Date & Time</label>
                                <input type="datetime-local" name="start_date" class="form-control form-control-lg" 
                                       value="<?= date('Y-m-d\TH:i', strtotime($election['start_date'])) ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">End Date & Time</label>
                                <input type="datetime-local" name="end_date" class="form-control form-control-lg" 
                                       value="<?= date('Y-m-d\TH:i', strtotime($election['end_date'])) ?>" required>
                            </div>
                        </div>
                        <div class="alert alert-info mt-2">
                            <i class="bi bi-info-circle"></i> 
                            Current server time: <strong><?= date('Y-m-d H:i:s') ?></strong>
                        </div>
                    </div>
                    
                    <!-- Status and Additional Options -->
                    <div class="form-section">
                        <h5 class="mb-3"><i class="bi bi-gear"></i> Status & Options</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Election Status</label>
                                <select name="status" class="form-select form-select-lg">
                                    <option value="pending" <?= $election['status'] == 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                    <option value="active" <?= $election['status'] == 'active' ? 'selected' : '' ?>>✅ Active</option>
                                    <option value="closed" <?= $election['status'] == 'closed' ? 'selected' : '' ?>>🔒 Closed</option>
                                </select>
                                <small class="text-muted">
                                    Pending: Not started | Active: Voting open | Closed: Voting ended
                                </small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Additional Options</label>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="notify_voters" id="notifyVoters">
                                    <label class="form-check-label" for="notifyVoters">
                                        Send notification to voters about changes
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="reset_results" id="resetResults">
                                    <label class="form-check-label text-warning" for="resetResults">
                                        Reset all votes (if changing candidates)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Statistics Summary -->
                    <div class="form-section bg-light">
                        <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Current Statistics</h5>
                        <?php
                        $stats = $conn->query("
                            SELECT 
                                (SELECT COUNT(*) FROM candidates WHERE election_id = $election_id) as total_candidates,
                                (SELECT COUNT(*) FROM votes WHERE election_id = $election_id) as total_votes,
                                (SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = $election_id) as unique_voters
                        ")->fetch_assoc();
                        ?>
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-white">
                                    <h3 class="text-primary"><?= $stats['total_candidates'] ?></h3>
                                    <small>Candidates</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-white">
                                    <h3 class="text-success"><?= number_format($stats['total_votes']) ?></h3>
                                    <small>Total Votes</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-white">
                                    <h3 class="text-info"><?= $stats['unique_voters'] ?></h3>
                                    <small>Unique Voters</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between mt-4">
                        <a href="admin_elections.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                        <div>
                            <button type="button" class="btn btn-info btn-lg me-2" onclick="previewChanges()">
                                <i class="bi bi-eye"></i> Preview
                            </button>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-save"></i> Update Election
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="bi bi-eye"></i> Preview Changes</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="card">
                        <div class="card-body">
                            <h4 id="previewTitle"></h4>
                            <p id="previewDescription" class="text-muted"></p>
                            
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <p><strong>Category:</strong> <span id="previewCategory"></span></p>
                                    <p><strong>Status:</strong> <span id="previewStatus"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Start:</strong> <span id="previewStart"></span></p>
                                    <p><strong>End:</strong> <span id="previewEnd"></span></p>
                                </div>
                            </div>
                            
                            <div id="previewScope" class="alert alert-secondary"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Category change handler
        document.getElementById('categorySelect').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const categoryText = selectedOption.text;
            const scopeSection = document.getElementById('scopeSection');
            const departmentField = document.getElementById('departmentField');
            
            if (categoryText === 'SUG') {
                scopeSection.style.display = 'none';
                document.querySelector('[name="faculty"]').required = false;
                document.querySelector('[name="department"]').required = false;
            } else {
                scopeSection.style.display = 'block';
                document.querySelector('[name="faculty"]').required = true;
                
                if (categoryText === 'Department') {
                    departmentField.style.display = 'block';
                    document.querySelector('[name="department"]').required = true;
                } else {
                    departmentField.style.display = 'none';
                    document.querySelector('[name="department"]').required = false;
                }
            }
        });
        
        // Preview function
        function previewChanges() {
            const title = document.querySelector('[name="title"]').value;
            const description = document.querySelector('[name="description"]').value;
            const categorySelect = document.querySelector('[name="category_id"]');
            const category = categorySelect.options[categorySelect.selectedIndex].text;
            const status = document.querySelector('[name="status"]').value;
            const start = document.querySelector('[name="start_date"]').value;
            const end = document.querySelector('[name="end_date"]').value;
            const faculty = document.querySelector('[name="faculty"]').value;
            const department = document.querySelector('[name="department"]').value;
            
            document.getElementById('previewTitle').textContent = title;
            document.getElementById('previewDescription').textContent = description;
            document.getElementById('previewCategory').textContent = category;
            document.getElementById('previewStatus').textContent = status.toUpperCase();
            document.getElementById('previewStart').textContent = start.replace('T', ' ');
            document.getElementById('previewEnd').textContent = end.replace('T', ' ');
            
            let scopeText = '';
            if (category === 'SUG') {
                scopeText = 'All students can vote in this election.';
            } else if (category === 'Faculty') {
                scopeText = `Only students in ${faculty} can vote.`;
            } else if (category === 'Department') {
                scopeText = `Only students in ${faculty}, ${department} department can vote.`;
            }
            document.getElementById('previewScope').textContent = scopeText;
            
            new bootstrap.Modal(document.getElementById('previewModal')).show();
        }
        
        // Confirm before leave if changes made
        let formChanged = false;
        document.getElementById('electionForm').addEventListener('input', function() {
            formChanged = true;
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
        
        // Date validation
        document.querySelector('[name="end_date"]').addEventListener('change', function() {
            const start = new Date(document.querySelector('[name="start_date"]').value);
            const end = new Date(this.value);
            
            if (end <= start) {
                alert('End date must be after start date!');
                this.value = '';
            }
        });
    </script>
</body>
</html>