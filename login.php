<?php
session_start();
require_once "Database.php";
require_once "User.php";

$db = (new Database())->connect();
$user = new User($db);

$error = "";

if (isset($_POST['login'])) {
    $loggedUser = $user->login($_POST['email'], $_POST['password']);
    if ($loggedUser) {
        $_SESSION['user_id'] = $loggedUser['id'];
        $_SESSION['name'] = $loggedUser['name'];
        header("Location: home.php");
        exit;
    } else {
        $error = "❌ Invalid credentials!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login - Event Booking</title>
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
        .login-container {
            background: white;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            width: 350px;
            text-align: center;
        }
        .login-container h2 {
            margin-bottom: 30px;
            color: #4CAF50;
        }
        .login-container input[type="email"],
        .login-container input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
        }
        .login-container input[type="submit"] {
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
        .login-container input[type="submit"]:hover {
            background: #45a049;
        }
        .error-msg {
            color: red;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .login-footer {
            margin-top: 20px;
            font-size: 14px;
        }
        .login-footer a {
            color: #4CAF50;
            text-decoration: none;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
        @media(max-width: 400px) {
            .login-container {
                width: 90%;
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Event Booking Login</h2>
    <?php if($error): ?>
        <div class="error-msg"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="submit" name="login" value="Login">
    </form>
    <div class="login-footer">
        Don't have an account? <a href="register.php">Register here</a>
    </div>
</div>

</body>
</html>
