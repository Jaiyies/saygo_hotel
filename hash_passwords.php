<?php
session_start();
include 'db.php';

// Check if running in command line or via browser
$is_cli = php_sapi_name() === 'cli';

if (!$is_cli) {
    // For browser access, require admin login
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
        die("Access denied. Admin login required.");
    }
}

echo "Starting password hashing process...\n<br>";

// First, let's check current password format
echo "Checking existing passwords...\n<br>";

// Update guests passwords
$guests_query = "SELECT id, password FROM guests WHERE password IS NOT NULL AND password != ''";
$result = $conn->query($guests_query);

$guest_count = 0;
$guest_updated = 0;

if ($result->num_rows > 0) {
    echo "Found " . $result->num_rows . " guests with passwords\n<br>";
    
    while($guest = $result->fetch_assoc()) {
        $guest_count++;
        $password = $guest['password'];
        $guest_id = $guest['id'];
        
        // Check if password is already hashed
        // password_verify will fail for plain text
        // We can check if it looks like a hash (starts with $2y$ for bcrypt)
        if (preg_match('/^\$2[ayb]\$.{56}$/', $password)) {
            echo "Guest ID $guest_id: Password already hashed (skipping)\n<br>";
        } else {
            // Hash the plain text password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update the database
            $update_stmt = $conn->prepare("UPDATE guests SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $guest_id);
            
            if ($update_stmt->execute()) {
                $guest_updated++;
                echo "Guest ID $guest_id: Password hashed successfully\n<br>";
            } else {
                echo "Guest ID $guest_id: Failed to update password\n<br>";
            }
            $update_stmt->close();
        }
    }
}

echo "\n<br>Guest passwords processed: $guest_count total, $guest_updated updated\n<br>";

// Update admin passwords
$admin_query = "SELECT id, password FROM admin WHERE password IS NOT NULL AND password != ''";
$result = $conn->query($admin_query);

$admin_count = 0;
$admin_updated = 0;

if ($result->num_rows > 0) {
    echo "\n<br>Found " . $result->num_rows . " admin accounts with passwords\n<br>";
    
    while($admin = $result->fetch_assoc()) {
        $admin_count++;
        $password = $admin['password'];
        $admin_id = $admin['id'];
        
        // Check if password is already hashed
        if (preg_match('/^\$2[ayb]\$.{56}$/', $password)) {
            echo "Admin ID $admin_id: Password already hashed (skipping)\n<br>";
        } else {
            // Hash the plain text password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update the database
            $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $admin_id);
            
            if ($update_stmt->execute()) {
                $admin_updated++;
                echo "Admin ID $admin_id: Password hashed successfully\n<br>";
            } else {
                echo "Admin ID $admin_id: Failed to update password\n<br>";
            }
            $update_stmt->close();
        }
    }
}

echo "\n<br>Admin passwords processed: $admin_count total, $admin_updated updated\n<br>";
echo "\n<br>Password hashing process completed!\n<br>";

// Summary
echo "\n<br>=== SUMMARY ===\n<br>";
echo "Guests: $guest_updated of $guest_count updated\n<br>";
echo "Admins: $admin_updated of $admin_count updated\n<br>";

$conn->close();

// Instructions for new registrations
echo "\n<br>\n<br>=== IMPORTANT ===\n<br>";
echo "After running this script, make sure your registration process uses password_hash():\n<br>";
echo "In process_register.php, change:\n<br>";
echo "<pre>// Store password as plain text\n";
echo "\$stmt->bind_param(\"ssss\", \$name, \$email, \$phone, \$password);</pre>\n<br>";
echo "To:\n<br>";
echo "<pre>// Hash the password\n";
echo "\$hashed_password = password_hash(\$password, PASSWORD_DEFAULT);\n";
echo "\$stmt->bind_param(\"ssss\", \$name, \$email, \$phone, \$hashed_password);</pre>";
?>