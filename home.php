<?php
session_start();
require_once "Database.php";
require_once "Event.php";
require_once "CartClass.php";

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$event = new Event($db);
$events = $event->getAllEvents(); // Fetch all events including start/end datetime and amount
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Home - Event Booking</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            margin: 0;
            padding: 0;
        }
        header {
            background: #4CAF50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        nav {
            text-align: center;
            margin: 10px 0;
        }
        nav a {
            text-decoration: none;
            margin: 0 15px;
            color: #4CAF50;
            font-weight: bold;
        }
        nav a:hover {
            color: #333;
        }
        .container {
            width: 90%;
            margin: 20px auto;
        }
        .notification {
            background: #4CAF50;
            color: white;
            padding: 10px;
            text-align: center;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .events {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }
        .event-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 300px;
            transition: transform 0.2s;
        }
        .event-card:hover {
            transform: translateY(-5px);
        }
        .event-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .event-content {
            padding: 15px;
        }
        .event-content h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        .event-content p {
            margin: 5px 0;
            color: #666;
        }
        .book-btn {
            display: inline-block;
            padding: 8px 12px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        .book-btn:hover {
            background: #45a049;
        }
    </style>
</head>
<body>

<header>
    <h1>Welcome, <?= htmlspecialchars($_SESSION['name']); ?>!</h1>
</header>

<nav>
    <a href="add_event.php">Add Event</a>
    <a href="cart.php">Cart</a>
    <a href="logout.php">Logout</a>
</nav>

<div class="container">

    <?php if(isset($_GET['added'])): ?>
        <div class="notification">
            ✅ Event added to cart!
        </div>
    <?php endif; ?>

    <h2>Available Events</h2>
    <div class="events">
        <?php while($row = $events->fetch_assoc()): ?>

            <?php
                // Handle image
                $imagePath = "images/" . $row['event_photo'];
                if (!file_exists($imagePath) || empty($row['event_photo'])) {
                    $imagePath = "images/placeholder.jpg";
                }

                // Start & end date
                $start = !empty($row['start_datetime']) && $row['start_datetime'] != '0000-00-00 00:00:00' 
                         ? date("d M Y, h:i A", strtotime($row['start_datetime'])) 
                         : (!empty($row['event_date']) ? date("d M Y", strtotime($row['event_date'])) : "Not set");

                $end = !empty($row['end_datetime']) && $row['end_datetime'] != '0000-00-00 00:00:00' 
                       ? date("d M Y, h:i A", strtotime($row['end_datetime'])) 
                       : "";

                // Amount
                $amount = isset($row['amount']) && $row['amount'] > 0 ? "₹" . number_format($row['amount'], 2) : "Free";
            ?>

            <div class="event-card">
                <img src="<?= htmlspecialchars($imagePath); ?>" alt="<?= htmlspecialchars($row['event_name']); ?>">
                <div class="event-content">
                    <h3><?= htmlspecialchars($row['event_name']); ?></h3>
                    <p><b>Start:</b> <?= htmlspecialchars($start); ?></p>
                    <?php if(!empty($end)): ?>
                        <p><b>End:</b> <?= htmlspecialchars($end); ?></p>
                    <?php endif; ?>
                    <p><b>Place:</b> <?= htmlspecialchars($row['event_place']); ?></p>
                    <p><?= htmlspecialchars($row['details']); ?></p>
                    <p><b>Amount:</b> <?= htmlspecialchars($amount); ?></p>
                    <a class="book-btn" href="book_event.php?id=<?= $row['id']; ?>">Add to Cart</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

</body>
</html>
