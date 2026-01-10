<?php
session_start();
include 'db.php';

// Check if user is logged in as guest
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $guest_id = $_SESSION['user_id'];
    
    try {
        // Verify the booking belongs to the logged-in guest
        $check_sql = "SELECT r.*, rm.room_name FROM reservations r 
                     JOIN rooms rm ON r.room_id = rm.id 
                     WHERE r.id = ? AND r.guest_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $booking_id, $guest_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            echo json_encode([' ' => false, 'message' => 'Booking not found or unauthorized']);
            exit();
        }
        
        $booking = $check_result->fetch_assoc();
        
        // Check if booking can be cancelled (only pending or confirmed bookings)
        if (!in_array($booking['status'], ['pending', 'confirmed'])) {
            echo json_encode(['success' => false, 'message' => 'Cannot cancel a ' . $booking['status'] . ' booking']);
            exit();
        }
        
        // Check if check-in date is in the past
        $today = date('Y-m-d');
        if (strtotime($booking['check_in']) <= strtotime($today)) {
            echo json_encode(['success' => false, 'message' => 'Cannot cancel booking on or after check-in date']);
            exit();
        }
        
        // Calculate cancellation fee based on cancellation policy
        $cancellation_fee = 0;
        $days_before_checkin = floor((strtotime($booking['check_in']) - strtotime($today)) / (60 * 60 * 24));
        
        // Cancellation policy:
        // - More than 7 days: No fee
        // - 3-7 days: 20% fee
        // - Less than 3 days: 50% fee
        // - Same day: 100% fee
        if ($days_before_checkin <= 0) {
            $cancellation_fee = $booking['total_price']; // 100% fee
        } elseif ($days_before_checkin < 3) {
            $cancellation_fee = $booking['total_price'] * 0.5; // 50% fee
        } elseif ($days_before_checkin <= 7) {
            $cancellation_fee = $booking['total_price'] * 0.2; // 20% fee
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update booking status to cancelled
            $update_sql = "UPDATE reservations SET 
                          status = 'cancelled',
                          cancelled_at = NOW(),
                          cancellation_fee = ?,
                          cancellation_reason = 'Cancelled by guest'
                          WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("di", $cancellation_fee, $booking_id);
            
            if (!$update_stmt->execute()) {
                throw new Exception("Failed to update booking status");
            }
            
            // Insert cancellation record
            $log_sql = "INSERT INTO booking_cancellations 
                       (reservation_id, guest_id, room_id, amount_refunded, 
                        cancellation_fee, reason, cancelled_by) 
                       VALUES (?, ?, ?, ?, ?, 'Cancelled by guest', 'guest')";
            $log_stmt = $conn->prepare($log_sql);
            $amount_refunded = $booking['total_price'] - $cancellation_fee;
            $log_stmt->bind_param("iiidd", $booking_id, $guest_id, $booking['room_id'], 
                                 $amount_refunded, $cancellation_fee);
            $log_stmt->execute();
            
            // If payment was made, process refund
            if ($booking['payment_status'] === 'paid') {
                // Process refund through PayMongo (if integrated)
                // For now, just update payment status
                $refund_sql = "UPDATE reservations SET 
                              payment_status = 'refunded',
                              refund_amount = ?,
                              refund_date = NOW()
                              WHERE id = ?";
                $refund_stmt = $conn->prepare($refund_sql);
                $refund_stmt->bind_param("di", $amount_refunded, $booking_id);
                $refund_stmt->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Booking cancelled successfully!',
                'cancellation_fee' => $cancellation_fee,
                'refund_amount' => $amount_refunded,
                'days_before_checkin' => $days_before_checkin
            ]);
            
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>