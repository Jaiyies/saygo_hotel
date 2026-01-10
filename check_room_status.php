<?php
session_start();
include 'db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $sql = "SELECT COUNT(*) as count FROM reservations 
            WHERE room_id = ? 
            AND check_out >= CURDATE() 
            AND check_in <= CURDATE() 
            AND status IN ('confirmed', 'checked-in')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    $is_occupied = $result['count'] > 0;
    echo json_encode(['is_occupied' => $is_occupied]);
}

$conn->close();
?>