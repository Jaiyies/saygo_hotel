<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_type = $_POST['login_type'] ?? '';
    $errors = [];
    
    if ($login_type === 'guest') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validate guest login
        if (empty($email)) {
            $errors['email'] = 'Email is required';
        }
        
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }
        
        if (empty($errors)) {
            // Check guest credentials
            $stmt = $conn->prepare("SELECT id, name, email, password FROM guests WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $guest = $result->fetch_assoc();
                
                // Try multiple password verification methods
                $login_success = false;
                
                // Method 1: Direct comparison (plain text)
                if ($password === $guest['password']) {
                    $login_success = true;
                }
                // Method 2: password_verify (hashed)
                elseif (password_verify($password, $guest['password'])) {
                    $login_success = true;
                }
                // Method 3: MD5 (if using old md5)
                elseif (md5($password) === $guest['password']) {
                    $login_success = true;
                }
                
                if ($login_success) {
                    $_SESSION['user_id'] = $guest['id'];
                    $_SESSION['user_name'] = $guest['name'];
                    $_SESSION['user_email'] = $guest['email'];
                    $_SESSION['user_type'] = 'guest';
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Login successful!',
                        'user_type' => 'guest',
                        'redirect' => 'guest_dashboard.php'
                    ]);
                } else {
                    $errors['password'] = 'Invalid password';
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid credentials',
                        'errors' => $errors
                    ]);
                }
            } else {
                $errors['email'] = 'Email not found';
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid credentials',
                    'errors' => $errors
                ]);
            }
            $stmt->close();
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $errors
            ]);
        }
    } 
    elseif ($login_type === 'admin') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validate admin login
        if (empty($username)) {
            $errors['username'] = 'Username is required';
        }
        
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }
        
        if (empty($errors)) {
            // Check admin credentials
            $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                
                // Try multiple password verification methods
                $login_success = false;
                
                // Method 1: Direct comparison (plain text)
                if ($password === $admin['password']) {
                    $login_success = true;
                }
                // Method 2: password_verify (hashed)
                elseif (password_verify($password, $admin['password'])) {
                    $login_success = true;
                }
                // Method 3: MD5 (if using old md5)
                elseif (md5($password) === $admin['password']) {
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
                    $errors['password'] = 'Invalid password';
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid admin credentials',
                        'errors' => $errors
                    ]);
                }
            } else {
                $errors['username'] = 'Admin not found';
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid admin credentials',
                    'errors' => $errors
                ]);
            }
            $stmt->close();
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $errors
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid login type'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>