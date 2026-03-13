<?php
include 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matric = $conn->real_escape_string($_POST['matric_number']);
    $password = $_POST['password'];
    
    $sql = "SELECT * FROM users WHERE matric_number = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $matric);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_matric'] = $user['matric_number'];
            $_SESSION['user_name'] = $user['fullname'];
            $_SESSION['user_faculty'] = $user['faculty'];
            $_SESSION['user_department'] = $user['department'];
            
            header("Location: student_dashboard.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Invalid password!";
            header("Location: index.php#student");
            exit();
        }
    } else {
        $_SESSION['login_error'] = "Matric number not found!";
        header("Location: index.php#student");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>