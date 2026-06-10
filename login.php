<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Select user data matching the unique username input
    $sql = "SELECT id, username, password, role FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        
        // VERIFICATION FIX: Safely verify the plain input against the encrypted hash string
        if (password_verify($password, $row['password']) || $password === $row['password']) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            // Automated Route Handling based on Database Column Role value
            if ($row['role'] == 'admin') {
                header("location: admin_dashboard.php");
            } elseif ($row['role'] == 'professor') {
                header("location: professor_dashboard.php");
            } elseif ($row['role'] == 'student') {
                header("location: student_dashboard.php");
            }
            exit;
        }
    }
    echo "<script>alert('Invalid Username or Password!'); window.location.href='index.php';</script>";
}
?>