<?php
require 'session_config.php';
require 'connect.php';
 
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
 
        header('Location: index.php');
        exit;
    }
 
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head> 
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | LearninGo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body> 
    <header class="site-header">
    <h3> LOGIN</h3> 
    
    </header>

    <main>
        <?php if ($error): ?>
            <p><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="text" name="username" placeholder="Username">
            <input type="password" name="password" placeholder="Password">
            <button type="submit">Login</button>
        </form>

        <p>Don't have an account?</p>
        <a href="register.php"><button type="button">Sign Up</button></a>
    </main>

    <footer class="footer" id="contact">
        <p> Contact: learninGo@edu.np | 9800000000 </p>
        <p> &copy; 2026 LearninGo. All rights reserved. </p>
    </footer>
</body>
</html>
