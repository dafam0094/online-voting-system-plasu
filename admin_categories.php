<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$message = '';
$error = '';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $check = $conn->query("SELECT id FROM categories WHERE name = '$name'");
    if ($check->num_rows > 0) {
        $error = "Category '$name' already exists!";
    } else {
        $insert = $conn->query("INSERT INTO categories (name, description) VALUES ('$name', '$description')");
        if ($insert) {
            $message = "Category added successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Handle Edit Category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_category'])) {
    $id = (int)$_POST['id'];
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    $check = $conn->query("SELECT id FROM categories WHERE name = '$name' AND id != $id");
    if ($check->num_rows > 0) {
        $error = "Category '$name' already exists!";
    } else {
        $update = $conn->query("UPDATE categories SET name = '$name', description = '$description' WHERE id = $id");
        if ($update) {
            $message = "Category updated successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Handle Delete Category
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if category is being used in elections
    $check = $conn->query("SELECT id FROM elections WHERE category_id = $id LIMIT 1");
    if ($check->num_rows > 0) {
        $error = "Cannot delete category because it has elections associated with it!";
    } else {
        $delete = $conn->query("DELETE FROM categories WHERE id = $id");
        if ($delete) {
            $message = "Category deleted successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Get all categories with statistics
$categories = $conn->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM elections WHERE category_id = c.id) as election_count,
           (SELECT COUNT(*) FROM elections e 
            JOIN votes v ON e.id = v.election_id 
            WHERE e.category_id = c.id) as total_votes
    FROM categories c
    ORDER BY c.id ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 10px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
        .category-badge { background: #e9ecef; color: #495057; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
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
                        <a href="admin_categories.php" class="active"><i class="bi bi-tags"></i> Categories</a>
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
                    <h2><i class="bi bi-tags"></i> Manage Election Categories</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-plus-circle"></i> Add New Category
                    </button>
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
                
                <!-- Categories List -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">All Categories</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Category Name</th>
                                        <th>Description</th>
                                        <th>Elections</th>
                                        <th>Total Votes</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($categories && $categories->num_rows > 0): ?>
                                        <?php while($cat = $categories->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?= $cat['id'] ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($cat['name']) ?></strong>
                                                <?php if ($cat['name'] == 'SUG'): ?>
                                                    <span class="category-badge">All Students</span>
                                                <?php elseif ($cat['name'] == 'Faculty'): ?>
                                                    <span class="category-badge">Faculty Level</span>
                                                <?php elseif ($cat['name'] == 'Department'): ?>
                                                    <span class="category-badge">Department Level</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($cat['description'] ?: 'No description') ?></td>
                                            <td>
                                                <span class="badge bg-info"><?= $cat['election_count'] ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?= number_format($cat['total_votes']) ?></span>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($cat['created_at'] ?? date('Y-m-d'))) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-warning" 
                                                        onclick="editCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name']) ?>', '<?= htmlspecialchars($cat['description']) ?>')"
                                                        data-bs-toggle="modal" data-bs-target="#editCategoryModal">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if ($cat['election_count'] == 0): ?>
                                                    <a href="?delete=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('Delete this category? This action cannot be undone.')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Cannot delete - has elections">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <i class="bi bi-tags display-4 d-block text-muted mb-3"></i>
                                                <h5>No Categories Found</h5>
                                                <p class="text-muted">Click the "Add New Category" button to create your first category.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Category Info Cards -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">SUG Elections</h6>
                                        <h3><?= $conn->query("SELECT COUNT(*) FROM elections e JOIN categories c ON e.category_id = c.id WHERE c.name = 'SUG'")->fetch_row()[0] ?></h3>
                                        <small>All students participate</small>
                                    </div>
                                    <i class="bi bi-people display-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">Faculty Elections</h6>
                                        <h3><?= $conn->query("SELECT COUNT(*) FROM elections e JOIN categories c ON e.category_id = c.id WHERE c.name = 'Faculty'")->fetch_row()[0] ?></h3>
                                        <small>Per faculty voting</small>
                                    </div>
                                    <i class="bi bi-building display-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-white-50">Department Elections</h6>
                                        <h3><?= $conn->query("SELECT COUNT(*) FROM elections e JOIN categories c ON e.category_id = c.id WHERE c.name = 'Department'")->fetch_row()[0] ?></h3>
                                        <small>Per department voting</small>
                                    </div>
                                    <i class="bi bi-diagram-3 display-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add New Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" name="name" class="form-control" required 
                                   placeholder="e.g., SUG, Faculty, Department">
                            <small class="text-muted">Choose a descriptive name for the election category</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description (Optional)</label>
                            <textarea name="description" class="form-control" rows="3" 
                                      placeholder="Explain what this category represents..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Note:</strong> Categories help organize elections. Examples:
                            <ul class="mb-0 mt-2">
                                <li><strong>SUG</strong> - Student Union Government (all students)</li>
                                <li><strong>Faculty</strong> - Faculty-level positions</li>
                                <li><strong>Department</strong> - Department-level positions</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Category Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_category" class="btn btn-warning">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    function editCategory(id, name, description) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_description').value = description;
    }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>