<?php
session_start();
require_once "Database.php";

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $event_name = $_POST['event_name'];
    $event_place = $_POST['event_place'];
    $details = $_POST['details'];
    $amount = $_POST['amount'];
    $start_datetime = $_POST['start_datetime'];
    $end_datetime = $_POST['end_datetime'];
    $created_by = $_SESSION['user_id'];

    $event_photo = "";

    if (isset($_FILES['event_photo']) && $_FILES['event_photo']['error'] === 0) {
        $targetDir = "images/";
        $fileName = time() . "_" . basename($_FILES["event_photo"]["name"]);
        $targetFilePath = $targetDir . $fileName;

        // Move uploaded file and store filename in DB
        if (move_uploaded_file($_FILES["event_photo"]["tmp_name"], $targetFilePath)) {
            $event_photo = $fileName;
        } else {
            $message = "❌ Failed to upload image file!";
        }
    }

    $sql = "INSERT INTO events (event_name, event_place, details, created_by, event_photo, amount, start_datetime, end_datetime)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);

    // Fix binding types: s = string, i = int, d = double
    $stmt->bind_param("sssisdss", $event_name, $event_place, $details, $created_by, $event_photo, $amount, $start_datetime, $end_datetime);

    if ($stmt->execute()) {
        header("Location: home.php?added=true");
        exit;
    } else {
        $message = "Error: " . $stmt->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Event</title>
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
        form {
            background: white;
            width: 400px;
            margin: 40px auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        label {
            font-weight: bold;
        }
        button {
            background: #4CAF50;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 5px;
            margin-top: 15px;
            cursor: pointer;
        }
        button:hover {
            background: #45a049;
        }
        .message {
            text-align: center;
            color: red;
            margin-top: 15px;
        }
        nav {
            text-align: center;
            margin-top: 15px;
        }
        nav a {
            color: #4CAF50;
            font-weight: bold;
            text-decoration: none;
            margin: 0 10px;
        }
    </style>
</head>
<body>
<header>
    <h1>Add Event</h1>
</header>

<nav>
    <a href="home.php">Home</a>
    <a href="logout.php">Logout</a>
</nav>

<form method="POST" enctype="multipart/form-data">
    <label>Event Name:</label>
    <input type="text" name="event_name" required>

    <label>Event Place:</label>
    <input type="text" name="event_place" required>

    <label>Details:</label>
    <textarea name="details" rows="4" required></textarea>

    <label>Amount:</label>
    <input type="number" step="0.01" name="amount" required>

    <label>Start DateTime:</label>
    <input type="datetime-local" name="start_datetime" required>

    <label>End DateTime:</label>
    <input type="datetime-local" name="end_datetime" required>

    <label>Event Photo:</label>
    <input type="file" name="event_photo" accept="image/*" required>

    <button type="submit">Add Event</button>

    <?php if ($message): ?>
        <p class="message"><?= htmlspecialchars($message); ?></p>
    <?php endif; ?>
</form>
</body>
</html>