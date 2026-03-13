<?php
session_start();
include 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']); // Using MD5 as requested
    
    $query = "SELECT * FROM admin WHERE (username = '$username' OR email = '$username') AND password = '$password'";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_name'] = $admin['fullname'];
        $_SESSION['admin_role'] = $admin['role'];
        
        // Update last login
        $conn->query("UPDATE admin SET last_login = NOW() WHERE id = {$admin['id']}");
        
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid username/email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PLASU Online Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5">
                <div class="text-center mb-4">
                    <h2 class="text-white fw-bold">PLASU Voting System</h2>
                    <p class="text-white-50">Plateau State University Bokkos</p>
                </div>
                
                <div class="card login-card">
                    <div class="card-body p-5">
                        <ul class="nav nav-tabs mb-4" id="loginTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin" type="button" role="tab">Admin Login</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="student-tab" data-bs-toggle="tab" data-bs-target="#student" type="button" role="tab">Student Login</button>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="loginTabContent">
                            <!-- Admin Login Tab -->
                            <div class="tab-pane fade show active" id="admin" role="tabpanel">
                                <?php if ($error): ?>
                                    <div class="alert alert-danger"><?= $error ?></div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Username or Email</label>
                                        <input type="text" name="username" class="form-control form-control-lg" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control form-control-lg" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg w-100">
                                        <i class="bi bi-shield-lock"></i> Admin Login
                                    </button>
                                </form>
                                
                                <div class="mt-3 text-center">
                                    <small class="text-muted">Demo: username: admin | password: admin123</small>
                                </div>
                            </div>
                            
                            <!-- Student Login Tab -->
                            <div class="tab-pane fade" id="student" role="tabpanel">
                                <form action="student_login.php" method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Matric Number</label>
                                        <input type="text" name="matric_number" class="form-control form-control-lg" placeholder="PLASU/SCI/CSC/2022/001" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control form-control-lg" required>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-lg w-100">
                                        <i class="bi bi-box-arrow-in-right"></i> Student Login
                                    </button>
                                </form>
                                <div class="mt-3 text-center">
                                    <a href="register.php" class="text-decoration-none">New Student? Register Here</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <a href="results.php" class="text-white">View Public Election Results</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>