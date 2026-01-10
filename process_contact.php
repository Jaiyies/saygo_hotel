<?php
// process_contact.php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'];
    
    // In a real application, you would:
    // 1. Save to database
    // 2. Send email to admin
    // 3. Send confirmation to user
    
    // For now, just redirect with success message
    header("Location: index.html?contact=success");
    exit();
}
?>