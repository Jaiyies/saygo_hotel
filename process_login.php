<?php
// process_login.php - FIXED FOR GUEST LOGIN
session_start();
include 'db.php';

header('Content-Type: application/json');

// DEBUG: Check if session is working
error_log("=== LOGIN PROCESS STARTED ===");
error_log("Session ID: " . session_id());

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Not POST method");
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$login_type = $_POST['login_type'] ?? '';
error_log("Login type: " . $login_type);

if ($login_type === 'guest') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    error_log("Email: " . $email);
    error_log("Password received: " . (empty($password) ? 'EMPTY' : 'PROVIDED'));
    
    // Validate
    if (empty($email) || empty($password)) {
        error_log("Validation failed: empty fields");
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        exit;
    }
    
    // First, check what's in the database for this email
    $check_sql = "SELECT * FROM guests WHERE email = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if (!$check_stmt) {
        error_log("Prepare failed: " . $conn->error);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        error_log("No guest found with email: " . $email);
        echo json_encode(['success' => false, 'message' => 'Email not found']);
        $check_stmt->close();
        exit;
    }
    
    $guest = $check_result->fetch_assoc();
    $check_stmt->close();
    
    error_log("Guest found: " . $guest['name']);
    error_log("Stored password: " . $guest['password']);
    error_log("Stored password length: " . strlen($guest['password']));
    
    // Try different password methods
    $login_success = false;
    
    // Method 1: Plain text
    if ($password === $guest['password']) {
        error_log("Password matched: plain text");
        $login_success = true;
    }
    
    // Method 2: MD5
    elseif (md5($password) === $guest['password']) {
        error_log("Password matched: MD5");
        $login_success = true;
    }
    
    // Method 3: password_verify (for hashed passwords)
    elseif (password_verify($password, $guest['password'])) {
        error_log("Password matched: password_verify");
        $login_success = true;
    }
    
    // Method 4: Try with MD5 of the stored password (if it's already MD5)
    elseif (md5($password) === $guest['password']) {
        error_log("Password matched: MD5 comparison");
        $login_success = true;
    }
    
    if ($login_success) {
        // Set session variables
        $_SESSION['user_id'] = $guest['id'];
        $_SESSION['user_name'] = $guest['name'];
        $_SESSION['user_email'] = $guest['email'];
        $_SESSION['user_type'] = 'guest';
        
        error_log("Session variables set:");
        error_log("  user_id: " . $_SESSION['user_id']);
        error_log("  user_name: " . $_SESSION['user_name']);
        error_log("  user_type: " . $_SESSION['user_type']);
        
        // Verify session is set
        if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'guest') {
            error_log("SESSION VERIFIED - Redirecting to guest_dashboard.php");
            echo json_encode([
                'success' => true,
                'message' => 'Login successful!',
                'user_type' => 'guest',
                'redirect' => 'guest_dashboard.php'
            ]);
        } else {
            error_log("SESSION NOT SET PROPERLY");
            echo json_encode([
                'success' => false,
                'message' => 'Session error - please try again'
            ]);
        }
    } else {
        error_log("Password did not match any method");
        error_log("Input password: " . $password);
        error_log("MD5 of input: " . md5($password));
        echo json_encode([
            'success' => false,
            'message' => 'Invalid password'
        ]);
    }
} 
elseif ($login_type === 'admin') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Check admin table
    $sql = "SELECT id, username, password FROM admin WHERE username = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        
        $login_success = false;
        
        if ($password === $admin['password']) {
            $login_success = true;
        }
        elseif (md5($password) === $admin['password']) {
            $login_success = true;
        }
        elseif (password_verify($password, $admin['password'])) {
            $login_success = true;
        }
        
        if ($login_success) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['user_name'] = $admin['username'];
            $_SESSION['user_type'] = 'admin';
            
            echo json_encode([
                'success' => true,
                'message' => 'Admin login successful!',
                'user_type' => 'admin',
                'redirect' => 'admin_dashboard.php'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid admin password']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Admin not found']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid login type']);
}

$conn->close();

// Save debug log
$log_file = 'login_debug.txt';
$log_content = "=== LOGIN DEBUG ===\n";
$log_content .= "Time: " . date('Y-m-d H:i:s') . "\n";
$log_content .= "Login type: " . $login_type . "\n";
$log_content .= "Session ID: " . session_id() . "\n";
file_put_contents($log_file, $log_content, FILE_APPEND);
?>