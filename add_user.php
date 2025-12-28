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

$errors = [];
$success = false;

function wants_json(): bool {
    if (isset($_GET["format"]) && $_GET["format"] === "json") return true;
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    return stripos($accept, "application/json") !== false;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstname = trim($_POST["firstname"] ?? "");
    $lastname  = trim($_POST["lastname"] ?? "");
    $email     = trim($_POST["email"] ?? "");
    $password  = $_POST["password"] ?? "";
    $role      = trim($_POST["role"] ?? "Member");

    if ($firstname === "") $errors[] = "First name is required.";
    if ($lastname === "")  $errors[] = "Last name is required.";
    if ($email === "")     $errors[] = "Email is required.";
    if ($password === "")  $errors[] = "Password is required.";

    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email is not valid.";
    }

    $allowed_roles = ["Admin", "Member"];
    if (!in_array($role, $allowed_roles, true)) {
        $errors[] = "Role must be Admin or Member.";
    }

    if ($password !== "" && !preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[A-Z]).{8,}$/', $password)) {
        $errors[] = "Password must be at least 8 characters and include at least 1 letter, 1 number, and 1 capital letter.";
    }

    if (count($errors) === 0) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = "A user with that email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $ins = $pdo->prepare("
                INSERT INTO users (firstname, lastname, email, password, role, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $ins->execute([$firstname, $lastname, $email, $hash, $role]);

            $success = true;
        }
    }

    if (wants_json()) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "success" => $success,
            "errors"  => $errors
        ]);
        exit;
    }

    if ($success) {
        header("Location: user.php?added=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - New User</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container">

  <header>
    <h1>Dolphin CRM</h1>
  </header>

  <?php require_once "sidebar.php"; ?>

  <main>
    <h2>New User</h2>

    <?php if ($success): ?>
      <p style="color: green; text-align:center;">User added successfully.</p>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div style="color: red; max-width:1000px; margin: 0 auto;">
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="add_user.php">
      <div class="form-group">
        <label>First Name</label>
        <input type="text" name="firstname"
               value="<?php echo htmlspecialchars($_POST["firstname"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Last Name</label>
        <input type="text" name="lastname"
               value="<?php echo htmlspecialchars($_POST["lastname"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email"
               value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>

      <div class="form-group">
        <label>Role</label>
        <select name="role" required>
          <?php
            $curRole = $_POST["role"] ?? "Member";
            foreach (["Member", "Admin"] as $r) {
              $sel = ($curRole === $r) ? "selected" : "";
              echo "<option value=\"" . htmlspecialchars($r) . "\" $sel>" . htmlspecialchars($r) . "</option>";
            }
          ?>
        </select>
      </div>

      <div class="form-actions">
        <button type="submit">Save</button>
      </div>
    </form>
  </main>

  <footer>
    Copyright &copy; <?php echo date("Y"); ?> Dolphin CRM
  </footer>

</div>

</body>
</html>
