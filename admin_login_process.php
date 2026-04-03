<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include 'db_connect.php';

if (isset($_POST['admin_login'])) {
    if (!isset($conn)) {
        die("Database connection failed. Please check db_connect.php");
    }

    // 1. CSRF Protection Check (FIXED)
    // We now check if the session token exists first to prevent the fatal error
    if (!isset($_SESSION['csrf_token']) || empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Error: Invalid form submission. Please refresh the login page and try again.");
    }

    // 2. Google reCAPTCHA Verification
    $recaptcha_secret = '6LeA3qQsAAAAAH19S5Fi12fy13vzB3IoXHaBQFAa'; 
    if (isset($_POST['g-recaptcha-response'])) {
        $verify_response = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . $recaptcha_secret . '&response=' . $_POST['g-recaptcha-response']);
        $response_data = json_decode($verify_response);
        if (!$response_data->success) {
            echo "<script>alert('Command Error: reCAPTCHA verification failed.'); window.location='admin_login.php';</script>";
            exit();
        }
    }

    $username = trim($_POST['username']);
    $password = $_POST['password']; 

    // 3. Prevent SQL Injection with Prepared Statements
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // 4. Brute Force Protection (Account Lockout)
        $max_attempts = 3;
        $lockout_minutes = 15;
        
        if ($row['failed_attempts'] >= $max_attempts) {
            $last_failed = strtotime($row['last_failed_login']);
            $time_passed = (time() - $last_failed) / 60;
            
            if ($time_passed < $lockout_minutes) {
                $minutes_left = ceil($lockout_minutes - $time_passed);
                echo "<script>alert('Security Alert: Account locked due to multiple failed attempts. Try again in $minutes_left minutes.'); window.location='admin_login.php';</script>";
                exit();
            } else {
                $reset_stmt = $conn->prepare("UPDATE admins SET failed_attempts = 0 WHERE username = ?");
                $reset_stmt->bind_param("s", $username);
                $reset_stmt->execute();
            }
        }

        // Verify Password
        if (password_verify($password, $row['password'])) {
            
            $reset_stmt = $conn->prepare("UPDATE admins SET failed_attempts = 0, last_failed_login = NULL WHERE username = ?");
            $reset_stmt->bind_param("s", $username);
            $reset_stmt->execute();

            session_regenerate_id(true);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $row['admin_id'];
            $_SESSION['admin_username'] = $row['username'];
            $_SESSION['admin_role'] = $row['role'];

            $check_table = $conn->query("SHOW TABLES LIKE 'access_logs'");
            if($check_table->num_rows > 0) {
                $ip = $_SERVER['REMOTE_ADDR'];
                $admin_id = $row['admin_id'];
                $log_stmt = $conn->prepare("INSERT INTO access_logs (admin_id, username, ip_address, action, log_time) VALUES (?, ?, ?, 'Login Success', NOW())");
                $log_stmt->bind_param("iss", $admin_id, $username, $ip);
                $log_stmt->execute();
            }

            header("Location: dashboard.php");
            exit();

        } else {
            $fail_stmt = $conn->prepare("UPDATE admins SET failed_attempts = failed_attempts + 1, last_failed_login = NOW() WHERE username = ?");
            $fail_stmt->bind_param("s", $username);
            $fail_stmt->execute();

            echo "<script>
                alert('Command Error: Invalid Password credentials.');
                window.location='admin_login.php';
            </script>";
        }
    } else {
        echo "<script>
            alert('Command Error: Officer username not found in registry.');
            window.location='admin_login.php';
        </script>";
    }
} else {
    header("Location: admin_login.php");
    exit();
}
?>