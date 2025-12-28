<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$errors = [];
$success = false;

function wants_json(): bool {
    if (isset($_GET["format"]) && $_GET["format"] === "json") return true;
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    return stripos($accept, "application/json") !== false;
}

$usersStmt = $pdo->query("SELECT id, firstname, lastname FROM users ORDER BY firstname, lastname");
$users = $usersStmt->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "GET" && wants_json() && (($_GET["resource"] ?? "") === "users")) {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($users);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title      = trim($_POST["title"] ?? "");
    $firstname  = trim($_POST["firstname"] ?? "");
    $lastname   = trim($_POST["lastname"] ?? "");
    $email      = trim($_POST["email"] ?? "");
    $telephone  = trim($_POST["telephone"] ?? "");
    $company    = trim($_POST["company"] ?? "");
    $type       = trim($_POST["type"] ?? "");
    $assignedTo = $_POST["assigned_to"] ?? "";

    if ($title === "")     $errors[] = "Title is required.";
    if ($firstname === "") $errors[] = "First name is required.";
    if ($lastname === "")  $errors[] = "Last name is required.";
    if ($email === "")     $errors[] = "Email is required.";
    if ($telephone === "") $errors[] = "Telephone is required.";
    if ($company === "")   $errors[] = "Company is required.";
    if ($type === "")      $errors[] = "Type is required.";
    if ($assignedTo === "") $errors[] = "Assigned To is required.";

    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email is not valid.";
    }

    $allowedTypes = ["Sales Lead", "Support"];
    if ($type !== "" && !in_array($type, $allowedTypes, true)) {
        $errors[] = "Type must be Sales Lead or Support.";
    }

    if ($assignedTo !== "" && !ctype_digit((string)$assignedTo)) {
        $errors[] = "Assigned To must be a valid user.";
    } else if ($assignedTo !== "") {
        $chk = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $chk->execute([$assignedTo]);
        if (!$chk->fetch()) $errors[] = "Assigned To user does not exist.";
    }

    if (count($errors) === 0) {
        $createdBy = $_SESSION["user_id"];
        $dup = $pdo->prepare("SELECT id FROM contacts WHERE email = ?");
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $errors[] = "A contact with that email already exists.";
        } else {
            $ins = $pdo->prepare("
                INSERT INTO contacts
                    (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by, created_at, updated_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $ins->execute([
                $title, $firstname, $lastname, $email, $telephone, $company, $type,
                (int)$assignedTo, (int)$createdBy
            ]);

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
        header("Location: dashboard.php?added_contact=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - New Contact</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container">
  <header>
    <h1>Dolphin CRM</h1>
  </header>

  <?php require_once "sidebar.php"; ?>

  <main>
    <h2>New Contact</h2>

    <?php if (!empty($errors)): ?>
      <div style="color:red; max-width:1000px; margin: 0 auto;">
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="add_contact.php">
      <div class="form-group">
        <label>Title</label>
        <select name="title" required>
          <?php
            $titles = ["Mr", "Mrs", "Ms", "Dr", "Prof"];
            $curTitle = $_POST["title"] ?? "";
            foreach ($titles as $t) {
              $sel = ($curTitle === $t) ? "selected" : "";
              echo "<option value=\"" . htmlspecialchars($t) . "\" $sel>" . htmlspecialchars($t) . "</option>";
            }
          ?>
        </select>
      </div>

      <div class="form-group">
        <label>First Name</label>
        <input type="text" name="firstname" value="<?php echo htmlspecialchars($_POST["firstname"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Last Name</label>
        <input type="text" name="lastname" value="<?php echo htmlspecialchars($_POST["lastname"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Telephone</label>
        <input type="text" name="telephone" value="<?php echo htmlspecialchars($_POST["telephone"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Company</label>
        <input type="text" name="company" value="<?php echo htmlspecialchars($_POST["company"] ?? ""); ?>" required>
      </div>

      <div class="form-group">
        <label>Type</label>
        <select name="type" required>
          <?php
            $curType = $_POST["type"] ?? "";
            foreach (["Sales Lead", "Support"] as $t) {
              $sel = ($curType === $t) ? "selected" : "";
              echo "<option value=\"" . htmlspecialchars($t) . "\" $sel>" . htmlspecialchars($t) . "</option>";
            }
          ?>
        </select>
      </div>

      <div class="form-group">
        <label>Assigned To</label>
        <select name="assigned_to" required>
          <option value="">-- Select a user --</option>
          <?php
            $curAssigned = $_POST["assigned_to"] ?? "";
            foreach ($users as $u) {
              $id = (string)$u["id"];
              $name = trim($u["firstname"] . " " . $u["lastname"]);
              $sel = ($curAssigned === $id) ? "selected" : "";
              echo "<option value=\"" . htmlspecialchars($id) . "\" $sel>" . htmlspecialchars($name) . "</option>";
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
