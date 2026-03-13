<?php
include 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: student_dashboard.php");
    exit();
}

$step = isset($_SESSION['reg_step']) ? $_SESSION['reg_step'] : 1;
$error = '';
$success = '';

// Step 1: Verify Matric Number
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify'])) {
    $matric = strtoupper(trim($_POST['matric_number']));
    
    // Check if matric exists in students table and not registered
    $check = $conn->prepare("SELECT * FROM students WHERE matric_number = ? AND is_registered = FALSE");
    $check->bind_param("s", $matric);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['temp_matric'] = $matric;
        $_SESSION['reg_step'] = 2;
        header("Location: register.php");
        exit();
    } else {
        // Check if already registered
        $registered = $conn->prepare("SELECT * FROM users WHERE matric_number = ?");
        $registered->bind_param("s", $matric);
        $registered->execute();
        if ($registered->get_result()->num_rows > 0) {
            $error = "This matric number is already registered. Please login.";
        } else {
            $error = "Invalid matric number or not eligible to register.";
        }
    }
}

// Step 2: Complete Registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    if (!isset($_SESSION['temp_matric'])) {
        $_SESSION['reg_step'] = 1;
        header("Location: register.php");
        exit();
    }
    
    $matric = $_SESSION['temp_matric'];
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $email = $conn->real_escape_string($_POST['email']);
    $faculty = $conn->real_escape_string($_POST['faculty']);
    $department = $conn->real_escape_string($_POST['department']);
    $level = $conn->real_escape_string($_POST['level']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Check if email already used
    $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    if ($check_email->get_result()->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $sql = "INSERT INTO users (matric_number, fullname, email, faculty, department, level, password) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $matric, $fullname, $email, $faculty, $department, $level, $password);
        
        if ($stmt->execute()) {
            // Update students table
            $conn->query("UPDATE students SET is_registered = TRUE WHERE matric_number = '$matric'");
            
            // Clear session
            unset($_SESSION['temp_matric']);
            unset($_SESSION['reg_step']);
            
            $success = "Registration successful! You can now login.";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Reset registration
if (isset($_GET['reset'])) {
    unset($_SESSION['temp_matric']);
    unset($_SESSION['reg_step']);
    header("Location: register.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - PLASU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .register-card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .step-indicator { display: flex; justify-content: center; margin-bottom: 30px; }
        .step { width: 40px; height: 40px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; font-weight: bold; margin: 0 15px; position: relative; }
        .step.active { background: #667eea; color: white; }
        .step.completed { background: #28a745; color: white; }
        .step:not(:last-child):after { content: ''; position: absolute; width: 60px; height: 2px; background: #e9ecef; left: 40px; top: 50%; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="text-center mb-4">
                    <h2 class="text-white">PLASU Voting System</h2>
                    <p class="text-white-50">Student Registration</p>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                    <div class="text-center">
                        <a href="index.php" class="btn btn-primary">Go to Login</a>
                    </div>
                <?php else: ?>
                
                <div class="card register-card">
                    <div class="card-body p-5">
                        <!-- Step Indicator -->
                        <div class="step-indicator">
                            <div class="step <?= $step >= 1 ? 'active' : '' ?>">1</div>
                            <div class="step <?= $step >= 2 ? 'active' : '' ?>">2</div>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <?php if ($step == 1): ?>
                            <!-- Step 1: Matric Verification -->
                            <h4 class="text-center mb-4">Verify Matric Number</h4>
                            <p class="text-muted text-center mb-4">Enter your matric number to begin registration</p>
                            
                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label">Matric Number</label>
                                    <input type="text" name="matric_number" class="form-control form-control-lg" 
                                           placeholder="PLASU/SCI/CSC/2022/001" required>
                                </div>
                                <button type="submit" name="verify" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-arrow-right"></i> Verify & Continue
                                </button>
                            </form>
                            
                        <?php else: ?>
                            <!-- Step 2: Complete Registration -->
                            <h4 class="text-center mb-4">Complete Your Registration</h4>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Matric Number</label>
                                    <input type="text" class="form-control" value="<?= $_SESSION['temp_matric'] ?>" readonly disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="fullname" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Faculty</label>
                                    <select name="faculty" class="form-select" required>
                                        <option value="">Select Faculty</option>
                                        <option>Faculty of Science</option>
                                        <option>Faculty of Arts</option>
                                        <option>Faculty of Law</option>
                                        <option>Faculty of Education</option>
                                        <option>Faculty of Social Sciences</option>
                                        <option>Faculty of Engineering</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <input type="text" name="department" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Level</label>
                                    <select name="level" class="form-select" required>
                                        <option value="">Select Level</option>
                                        <option>100 Level</option>
                                        <option>200 Level</option>
                                        <option>300 Level</option>
                                        <option>400 Level</option>
                                        <option>500 Level</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" name="register" class="btn btn-success btn-lg">
                                        <i class="bi bi-check-circle"></i> Complete Registration
                                    </button>
                                    <a href="?reset=1" class="btn btn-outline-secondary">Start Over</a>
                                </div>
                            </form>
                        <?php endif; ?>
                        
                        <hr class="my-4">
                        <div class="text-center">
                            Already have an account? <a href="index.php">Login here</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>