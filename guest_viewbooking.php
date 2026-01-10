<?php
// view_booking.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    header("Location: index.php");
    exit();
}

include 'db.php';

$booking_id = $_GET['id'] ?? 0;
$guest_id = $_SESSION['user_id'];

// Get booking details
$sql = "SELECT r.*, rm.*, g.name as guest_name, g.email, g.phone
        FROM reservations r
        JOIN rooms rm ON r.room_id = rm.id
        JOIN guests g ON r.guest_id = g.id
        WHERE r.id = ? AND r.guest_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $booking_id, $guest_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: guest_mybookings.php");
    exit();
}

$booking = $result->fetch_assoc();
$nights = ceil((strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60 * 60 * 24));
$total = $booking['price'] * $nights;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - NAROCAFRA HOTEL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        h1 { color: #0c2461; margin-bottom: 20px; }
        .back-btn { display: inline-block; background: #f6b93b; color: #0c2461; padding: 10px 20px; border-radius: 5px; text-decoration: none; margin-bottom: 20px; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0; }
        .detail-item { padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .detail-label { font-weight: bold; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <a href="guest_mybookings.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to My Bookings</a>
        
        <h1>Booking Details #<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></h1>
        
        <div class="details-grid">
            <div class="detail-item">
                <div class="detail-label">Room Name</div>
                <div><?php echo htmlspecialchars($booking['room_name']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Room Type</div>
                <div><?php echo htmlspecialchars($booking['room_type']); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Check-in Date</div>
                <div><?php echo date('F j, Y', strtotime($booking['check_in'])); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Check-out Date</div>
                <div><?php echo date('F j, Y', strtotime($booking['check_out'])); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Number of Nights</div>
                <div><?php echo $nights; ?> night(s)</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Number of Guests</div>
                <div><?php echo $booking['guest_count'] ?: '1'; ?> person(s)</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Price per Night</div>
                <div>₱<?php echo number_format($booking['price'], 2); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Total Amount</div>
                <div>₱<?php echo number_format($total, 2); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Booking Status</div>
                <div style="font-weight: bold; color: 
                    <?php echo $booking['status'] == 'confirmed' ? 'green' : 
                           ($booking['status'] == 'pending' ? 'orange' : 'red'); ?>">
                    <?php echo ucfirst($booking['status']); ?>
                </div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Payment Method</div>
                <div><?php echo $booking['payment_method'] ?: 'Not specified'; ?></div>
            </div>
            <?php if (!empty($booking['special_requests'])): ?>
            <div class="detail-item" style="grid-column: span 2;">
                <div class="detail-label">Special Requests</div>
                <div><?php echo htmlspecialchars($booking['special_requests']); ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <button onclick="window.print()" style="background: #0c2461; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                <i class="fas fa-print"></i> Print This Page
            </button>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>