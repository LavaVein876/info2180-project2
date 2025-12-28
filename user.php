<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["user_role"] ?? "") !== "Admin") {
    http_response_code(403);
    echo "Forbidden: Admins only.";
    exit;
}

$stmt = $pdo->query("
    SELECT id, firstname, lastname, email, role, created_at
    FROM users
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();

if (isset($_GET["format"]) && $_GET["format"] === "json") {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($users);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - Users</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container">

  <header>
    <h1>Dolphin CRM</h1>
  </header>

  <?php require_once "sidebar.php"; ?>

  <main>
    <div class="users-header">
      <h2>Users</h2>
      <a class="btn" href="add_user.php">+ Add User</a>
    </div>

    <?php if (count($users) === 0): ?>
      <p>No users found.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?php echo htmlspecialchars(trim($u["firstname"] . " " . $u["lastname"])); ?></td>
              <td><?php echo htmlspecialchars($u["email"]); ?></td>
              <td><?php echo htmlspecialchars($u["role"]); ?></td>
              <td><?php echo htmlspecialchars($u["created_at"]); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </main>

  <footer>
    Copyright &copy; <?php echo date("Y"); ?> Dolphin CRM
  </footer>

</div>

</body>
</html>
