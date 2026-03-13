<?php
include 'includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Check if super admin
$admin_id = $_SESSION['admin_id'];
$current_admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();
$is_super = ($current_admin['role'] == 'super_admin');

$message = '';
$error = '';

// Handle add admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    if (!$is_super) {
        $error = "Only super admin can add new admins!";
    } else {
        $username = $conn->real_escape_string($_POST['username']);
        $email = $conn->real_escape_string($_POST['email']);
        $password = md5($_POST['password']); // Using MD5 as requested
        $fullname = $conn->real_escape_string($_POST['fullname']);
        $role = $_POST['role'];
        
        $check = $conn->query("SELECT id FROM admin WHERE username = '$username' OR email = '$email'");
        if ($check->num_rows > 0) {
            $error = "Username or email already exists!";
        } else {
            $insert = $conn->query("INSERT INTO admin (username, email, password, fullname, role) 
                                    VALUES ('$username', '$email', '$password', '$fullname', '$role')");
            if ($insert) {
                $message = "Admin added successfully!";
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Handle delete admin
if (isset($_GET['delete'])) {
    if (!$is_super) {
        $error = "Only super admin can delete admins!";
    } else {
        $id = (int)$_GET['delete'];
        if ($id != $admin_id) { // Can't delete yourself
            $conn->query("DELETE FROM admin WHERE id = $id");
            $message = "Admin deleted successfully!";
        } else {
            $error = "You cannot delete your own account!";
        }
    }
}

// Get all admins
$admins = $conn->query("SELECT * FROM admin ORDER BY role DESC, created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - PLASU Voting System</title>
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
                        <a href="admin_elections.php"><i class="bi bi-calendar-check"></i> Elections</a>
                        <a href="admin_candidates.php"><i class="bi bi-person-badge"></i> Candidates</a>
                        <a href="admin_results.php"><i class="bi bi-pie-chart"></i> Results</a>
                        <a href="admin_admins.php" class="active"><i class="bi bi-shield-lock"></i> Admins</a>
                        <hr class="bg-white">
                        <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-shield-lock"></i> Manage Administrators</h2>
                    <?php if ($is_super): ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                            <i class="bi bi-plus-circle"></i> Add New Admin
                        </button>
                    <?php endif; ?>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success"><?= $message ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <?php if (!$is_super): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> You have read-only access. Contact super admin for changes.
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Administrator Accounts</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Full Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Last Login</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($admin = $admins->fetch_assoc()): ?>
                                    <tr class="<?= $admin['id'] == $admin_id ? 'table-primary' : '' ?>">
                                        <td>#<?= $admin['id'] ?></td>
                                        <td><strong><?= $admin['fullname'] ?></strong></td>
                                        <td><?= $admin['username'] ?></td>
                                        <td><?= $admin['email'] ?></td>
                                        <td>
                                            <?php if ($admin['role'] == 'super_admin'): ?>
                                                <span class="badge bg-danger">SUPER ADMIN</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">Admin</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $admin['last_login'] ? date('M d, H:i', strtotime($admin['last_login'])) : 'Never' ?></td>
                                        <td><?= date('M d, Y', strtotime($admin['created_at'])) ?></td>
                                        <td>
                                            <?php if ($is_super && $admin['id'] != $admin_id): ?>
                                                <a href="?delete=<?= $admin['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this admin?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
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
    
    <!-- Add Admin Modal -->
    <div class="modal fade" id="addAdminModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Administrator</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_admin" class="btn btn-primary">Add Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>