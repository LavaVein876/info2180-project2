<?php
session_start();
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - Login</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<header>
  <h1>Dolphin CRM</h1>
</header>

<main>
  <h2>Login</h2>

  <form class="login-form" method="POST" action="login_user.php">
    <label>Email address</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button type="submit">Login</button>

    <?php if (isset($_GET["error"])): ?>
      <p style="color:red;">Invalid email or password</p>
    <?php endif; ?>
  </form>
</main>

<footer>
  Copyright &copy; <?php echo date("Y"); ?> Dolphin CRM
</footer>

</body>
</html>
