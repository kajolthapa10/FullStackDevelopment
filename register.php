<?php
require 'session_config.php';
require 'connect.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
 
    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        // username already taken?
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ?'
        );
        $stmt->execute([$username]);
 
        if ($stmt->fetch()) {
            $error = 'That username is already taken.';
        } else {
            // store only the hash, never the plain password
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, password) VALUES (?, ?)'
            );
            $stmt->execute([$username, $hash]);
 
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head> 
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Register | LearninGo</title>
	<link rel="stylesheet" href="style.css">
</head>
<body> 
	<header class="site-header">
		<nav>
			<a href="index.php" class="logo"> LearninGo </a>
			<ul class="navlinks">
				<li> <a href="index.php#courses"> Courses </a> </li>
				<li> <a href="add.php"> Add Courses </a> </li>
				<li> <a href="index.php#materials"> Materials </a> </li>
				<li> <a href="index.php#multimedia"> Multimedia </a> </li>
				<li> <a href="index.php#announcement"> Announcements </a> </li>
				<li> <a href="index.php#contact"> Contact </a> </li>
				<li> <a href="login.php"> Login </a> </li>
				<li> <a href="register.php"> Register </a> </li>
			</ul>
		</nav> 
	</header>

	<main>
		<?php if ($error): ?>
			<p><?= htmlspecialchars($error) ?></p>
		<?php endif; ?>

		<form method="post">
			<input type="text" name="username" placeholder="Username">
			<input type="password" name="password" placeholder="Password">
			<button type="submit">Register</button>
		</form>
	</main>

	<footer class="footer" id="contact">
		<p> Contact: learninGo@edu.np | 9800000000 </p>
		<p> &copy; 2026 LearninGo. All rights reserved. </p>
	</footer>
</body>
</html>
