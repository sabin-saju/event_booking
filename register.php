<?php
session_start();
require_once "Database.php";
require_once "User.php";

$db = (new Database())->connect();
$user = new User($db);

$error = "";
$success = "";

if (isset($_POST['register'])) {
    if ($user->register($_POST['name'], $_POST['email'], $_POST['password'])) {
        $success = "✅ Registration successful! <a href='login.php'>Login here</a>";
    } else {
        $error = "❌ Registration failed! Email may already exist.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register - Event Booking</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #4CAF50, #81C784);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .register-container {
            background: white;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            width: 350px;
            text-align: center;
        }
        .register-container h2 {
            margin-bottom: 30px;
            color: #4CAF50;
        }
        .register-container input[type="text"],
        .register-container input[type="email"],
        .register-container input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        .register-container input[type="submit"] {
            width: 100%;
            padding: 12px;
            background: #4CAF50;
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        .register-container input[type="submit"]:hover {
            background: #45a049;
        }
        .error-msg {
            color: red;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .success-msg {
            color: green;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .register-footer {
            margin-top: 20px;
            font-size: 14px;
        }
        .register-footer a {
            color: #4CAF50;
            text-decoration: none;
        }
        .register-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="register-container">
    <h2>Register</h2>
    <?php if($error): ?><div class="error-msg"><?= htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if($success): ?><div class="success-msg"><?= $success; ?></div><?php endif; ?>
    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="submit" name="register" value="Register">
    </form>
    <div class="register-footer">
        Already have an account? <a href="login.php">Login here</a>
    </div>
</div>

</body>
</html>
