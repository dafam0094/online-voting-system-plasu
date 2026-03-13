<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$categories = $conn->query("SELECT * FROM categories");
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = (int)$_POST['category_id'];
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $faculty = $_POST['faculty'] ? $conn->real_escape_string($_POST['faculty']) : NULL;
    $department = $_POST['department'] ? $conn->real_escape_string($_POST['department']) : NULL;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $created_by = $_SESSION['admin_id'];
    
    $sql = "INSERT INTO elections (category_id, title, description, faculty, department, start_date, end_date, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi", $category_id, $title, $description, $faculty, $department, $start_date, $end_date, $created_by);
    
    if ($stmt->execute()) {
        header("Location: admin_elections.php?msg=created");
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Election - PLASU Voting System</title>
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
                    <h2><i class="bi bi-plus-circle"></i> Create New Election</h2>
                    <a href="admin_elections.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Elections
                    </a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Election Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="electionForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Election Category</label>
                                    <select name="category_id" class="form-select" required id="categorySelect">
                                        <option value="">Select Category</option>
                                        <?php while($cat = $categories->fetch_assoc()): ?>
                                            <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Election Title</label>
                                    <input type="text" name="title" class="form-control" required placeholder="e.g., SUG President Election 2026">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Brief description of the election"></textarea>
                            </div>
                            
                            <div class="row" id="facultyRow" style="display: none;">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Faculty</label>
                                    <input type="text" name="faculty" class="form-control" placeholder="e.g., Faculty of Science">
                                </div>
                            </div>
                            
                            <div class="row" id="departmentRow" style="display: none;">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Department</label>
                                    <input type="text" name="department" class="form-control" placeholder="e.g., Computer Science">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Start Date & Time</label>
                                    <input type="datetime-local" name="start_date" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">End Date & Time</label>
                                    <input type="datetime-local" name="end_date" class="form-control" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Create Election
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    document.getElementById('categorySelect').addEventListener('change', function() {
        let category = this.options[this.selectedIndex].text;
        let facultyRow = document.getElementById('facultyRow');
        let departmentRow = document.getElementById('departmentRow');
        
        if (category === 'Faculty') {
            facultyRow.style.display = 'flex';
            departmentRow.style.display = 'none';
            document.querySelector('[name="faculty"]').required = true;
            document.querySelector('[name="department"]').required = false;
        } else if (category === 'Department') {
            facultyRow.style.display = 'flex';
            departmentRow.style.display = 'flex';
            document.querySelector('[name="faculty"]').required = true;
            document.querySelector('[name="department"]').required = true;
        } else {
            facultyRow.style.display = 'none';
            departmentRow.style.display = 'none';
            document.querySelector('[name="faculty"]').required = false;
            document.querySelector('[name="department"]').required = false;
        }
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>