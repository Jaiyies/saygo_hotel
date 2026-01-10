<?php
session_start();
require_once 'includes/PaymentFunctions.php';
include 'db.php';

// Check if user is logged in as guest
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    echo json_encode(['error' => 'Please login as guest to book rooms']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = $_SESSION['user_id'];
    $room_id = $_POST['room_id'];
    $check_in = $_POST['checkin'];
    $check_out = $_POST['checkout'];
    $guests = $_POST['guests'];
    $special_requests = $_POST['special_requests'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'card';
    
    // Calculate total price
    $room_sql = "SELECT price, room_name FROM rooms WHERE id = ?";
    $stmt = $conn->prepare($room_sql);
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room_result = $stmt->get_result();
    $room = $room_result->fetch_assoc();
    
    $nights = ceil((strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24));
    $total_price = $room['price'] * $nights;
    
    // Insert booking with pending payment
    $insert_sql = "INSERT INTO reservations (guest_id, room_id, guest_count, check_in, check_out, 
                   total_price, special_requests, status, payment_status) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')";
    $stmt2 = $conn->prepare($insert_sql);
    $stmt2->bind_param("iiissds", $guest_id, $room_id, $guests, $check_in, $check_out, $total_price, $special_requests);
    
    if ($stmt2->execute()) {
        $reservation_id = $stmt2->insert_id;
        
        // Create payment intent with PayMongo
        $paymentFunctions = new PaymentFunctions();
        
        $description = "Booking #{$reservation_id} - {$room['room_name']} for {$nights} night(s)";
        $customer_sql = "SELECT name, email FROM guests WHERE id = ?";
        $stmt3 = $conn->prepare($customer_sql);
        $stmt3->bind_param("i", $guest_id);
        $stmt3->execute();
        $customer = $stmt3->get_result()->fetch_assoc();
        
        $result = $paymentFunctions->createPaymentIntent(
            $total_price,
            $description,
            $customer['email'],
            $customer['name']
        );
        
        if (isset($result['data'])) {
            $payment_intent_id = $result['data']['id'];
            $client_key = $result['data']['attributes']['client_key'];
            
            // Update reservation with payment intent ID
            $update_sql = "UPDATE reservations SET payment_intent_id = ? WHERE id = ?";
            $stmt4 = $conn->prepare($update_sql);
            $stmt4->bind_param("si", $payment_intent_id, $reservation_id);
            $stmt4->execute();
            
            // Return success with payment details
            echo json_encode([
                'success' => true,
                'reservation_id' => $reservation_id,
                'payment_intent_id' => $payment_intent_id,
                'client_key' => $client_key,
                'amount' => $total_price,
                'message' => 'Booking created successfully. Please complete payment.'
            ]);
        } else {
            echo json_encode([
                'error' => 'Payment initialization failed',
                'details' => $result
            ]);
        }
    } else {
        echo json_encode(['error' => 'Failed to create booking']);
    }
    
    $conn->close();
}
?>