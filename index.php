<?php
session_start();
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT * FROM room_types ORDER BY base_price");
$stmt->execute();
$room_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user reservations if logged in
$reservations = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("
        SELECT r.*, ro.room_number, rt.type_name, rt.base_price 
        FROM reservations r
        JOIN rooms ro ON r.room_id = ro.room_id
        JOIN room_types rt ON ro.type_id = rt.type_id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hotel Reservation System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #334155; line-height: 1.6; }
        
        .header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: white; padding: 1.5rem 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: 600; }
        .nav { display: flex; gap: 2rem; }
        .nav a { color: white; text-decoration: none; font-weight: 500; transition: opacity 0.2s; }
        .nav a:hover { opacity: 0.8; }
        
        .hero { background: linear-gradient(rgba(30,41,59,0.8), rgba(30,41,59,0.8)), url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 600"><rect fill="%23e2e8f0" width="1200" height="600"/></svg>'); background-size: cover; color: white; padding: 4rem 2rem; text-align: center; }
        .hero-content { max-width: 800px; margin: 0 auto; }
        .hero h1 { font-size: 3rem; font-weight: 600; margin-bottom: 1rem; }
        .hero p { font-size: 1.25rem; opacity: 0.9; margin-bottom: 2rem; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        
        .btn { display: inline-flex; align-items: center; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; font-weight: 500; cursor: pointer; transition: all 0.2s; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
        .btn-outline { background: transparent; color: #3b82f6; border: 2px solid #3b82f6; }
        .btn-outline:hover { background: #3b82f6; color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        
        .rooms-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2rem; margin: 3rem 0; }
        .room-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); transition: transform 0.2s, box-shadow 0.2s; }
        .room-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
        .room-image { height: 200px; background: linear-gradient(45deg, #e2e8f0, #cbd5e1); display: flex; align-items: center; justify-content: center; color: #64748b; font-weight: 500; }
        .room-content { padding: 1.5rem; }
        .room-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem; color: #1e293b; }
        .room-description { color: #64748b; margin-bottom: 1rem; }
        .room-price { font-size: 1.5rem; font-weight: 600; color: #3b82f6; margin-bottom: 1rem; }
        
        .section-title { text-align: center; font-size: 2rem; font-weight: 600; margin: 3rem 0 2rem; color: #1e293b; }
        
        .welcome { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin: 2rem 0; }
        .welcome h1 { color: #1e293b; margin-bottom: 0.5rem; }
        .welcome p { color: #64748b; }
        
        .alert { padding: 1rem 1.5rem; border-radius: 8px; margin-bottom: 2rem; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        
        .reservations-grid { display: grid; gap: 1.5rem; margin: 2rem 0; }
        .reservation-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .reservation-card:hover { transform: translateY(-1px); }
        
        .reservation-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .reservation-title { font-size: 1.25rem; font-weight: 600; color: #1e293b; }
        .reservation-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .detail-item { }
        .detail-label { font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem; }
        .detail-value { font-weight: 500; color: #1e293b; }
        
        .status { display: inline-block; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.875rem; font-weight: 500; }
        .status.confirmed { background: #dcfce7; color: #166534; }
        .status.pending { background: #fef3c7; color: #92400e; }
        .status.cancelled { background: #fee2e2; color: #dc2626; }
        .status.completed { background: #dbeafe; color: #1d4ed8; }
        .status.checked_in { background: #e0e7ff; color: #6366f1; }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 2rem; }
            .nav { flex-direction: column; gap: 1rem; }
            .header-content { flex-direction: column; gap: 1rem; }
            .reservation-details { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">🏨 Luxury Hotel</div>
            <nav class="nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="index.php">Home</a>
                    <a href="user/profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="hero">
            <div class="hero-content">
                <h1>Welcome to Luxury Hotel</h1>
                <p>Experience comfort and elegance in the heart of the city. Book your perfect stay with us.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="container">
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="welcome">
                <h1>Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
                <p>Manage your reservations and explore new booking opportunities.</p>
            </div>

            <?php if (isset($_GET['booked'])): ?>
                <div class="alert">🎉 Booking confirmed successfully! Your reservation details are shown below.</div>
            <?php endif; ?>

            <?php if ($reservations): ?>
                <h2 class="section-title">My Recent Reservations</h2>
                <div class="reservations-grid">
                    <?php foreach ($reservations as $reservation): ?>
                        <div class="reservation-card">
                            <div class="reservation-header">
                                <h3 class="reservation-title">Room <?= htmlspecialchars($reservation['room_number']) ?> - <?= htmlspecialchars($reservation['type_name']) ?></h3>
                                <span class="status <?= $reservation['status'] ?>"><?= ucfirst(str_replace('_', ' ', $reservation['status'])) ?></span>
                            </div>
                            
                            <div class="reservation-details">
                                <div class="detail-item">
                                    <div class="detail-label">Check-in</div>
                                    <div class="detail-value"><?= date('M j, Y', strtotime($reservation['check_in_date'])) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Check-out</div>
                                    <div class="detail-value"><?= date('M j, Y', strtotime($reservation['check_out_date'])) ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Total Price</div>
                                    <div class="detail-value">$<?= number_format($reservation['total_price'], 2) ?></div>
                                </div>
                            </div>
                            
                            <?php if ($reservation['status'] == 'confirmed'): ?>
                                <form method="POST" action="user/cancel_reservation.php" style="margin-top: 1rem;">
                                    <input type="hidden" name="reservation_id" value="<?= $reservation['reservation_id'] ?>">
                                    <button type="submit" onclick="return confirm('Are you sure you want to cancel this reservation?')" class="btn btn-danger" style="font-size: 0.875rem; padding: 0.5rem 1rem;">
                                        Cancel Reservation
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <h2 class="section-title"><?= isset($_SESSION['user_id']) ? 'Book Another Room' : 'Our Room Types' ?></h2>
        
        <div class="rooms-grid">
            <?php foreach ($room_types as $type): ?>
                <div class="room-card">
                    <div class="room-image"><?= htmlspecialchars($type['type_name']) ?></div>
                    <div class="room-content">
                        <h3 class="room-title"><?= htmlspecialchars($type['type_name']) ?></h3>
                        <p class="room-description"><?= htmlspecialchars($type['description']) ?></p>
                        <div class="room-price">$<?= number_format($type['base_price'], 0) ?> <span style="font-size: 0.875rem; font-weight: 400; color: #64748b;">per night</span></div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="book.php?type_id=<?= $type['type_id'] ?>" class="btn btn-primary">Book Now</a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline">Login to Book</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
