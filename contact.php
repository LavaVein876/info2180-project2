<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

function wants_json(): bool {
    if (isset($_GET["format"]) && $_GET["format"] === "json") return true;
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    return stripos($accept, "application/json") !== false;
}

$errors = [];
$success = false;

$contactIdRaw = $_GET["id"] ?? ($_POST["id"] ?? "");
if (!ctype_digit((string)$contactIdRaw)) {
    http_response_code(400);
    if (wants_json()) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Invalid contact id"]);
    } else {
        echo "Invalid contact id.";
    }
    exit;
}
$contactId = (int)$contactIdRaw;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "assign_to_me") {
        $stmt = $pdo->prepare("UPDATE contacts SET assigned_to = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([(int)$_SESSION["user_id"], $contactId]);
        $success = true;

    } elseif ($action === "switch_type") {
        $t = $pdo->prepare("SELECT type FROM contacts WHERE id = ?");
        $t->execute([$contactId]);
        $row = $t->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $errors[] = "Contact not found.";
        } else {
            $current = $row["type"] ?? "";
            $newType = ($current === "Sales Lead") ? "Support" : "Sales Lead";
            $u = $pdo->prepare("UPDATE contacts SET type = ?, updated_at = NOW() WHERE id = ?");
            $u->execute([$newType, $contactId]);
            $success = true;
        }

    } elseif ($action === "add_note") {
        $comment = trim($_POST["comment"] ?? "");
        if ($comment === "") {
            $errors[] = "Note cannot be empty.";
        } else {
            $ins = $pdo->prepare("
                INSERT INTO notes (contact_id, comment, created_by, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $ins->execute([$contactId, $comment, (int)$_SESSION["user_id"]]);

            $upd = $pdo->prepare("UPDATE contacts SET updated_at = NOW() WHERE id = ?");
            $upd->execute([$contactId]);

            $success = true;
        }

    } else {
        $errors[] = "Unknown action.";
    }

    if (wants_json()) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "success" => $success,
            "errors" => $errors
        ]);
        exit;
    }

    header("Location: contact.php?id=" . urlencode((string)$contactId));
    exit;
}

$contactStmt = $pdo->prepare("
    SELECT
        c.*,
        CONCAT(cb.firstname, ' ', cb.lastname) AS created_by_name,
        CONCAT(at.firstname, ' ', at.lastname) AS assigned_to_name
    FROM contacts c
    LEFT JOIN users cb ON c.created_by = cb.id
    LEFT JOIN users at ON c.assigned_to = at.id
    WHERE c.id = ?
");
$contactStmt->execute([$contactId]);
$contact = $contactStmt->fetch(PDO::FETCH_ASSOC);

if (!$contact) {
    http_response_code(404);
    if (wants_json()) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(["error" => "Contact not found"]);
    } else {
        echo "Contact not found.";
    }
    exit;
}

$notesStmt = $pdo->prepare("
    SELECT
        n.id,
        n.comment,
        n.created_at,
        CONCAT(u.firstname, ' ', u.lastname) AS author_name
    FROM notes n
    JOIN users u ON n.created_by = u.id
    WHERE n.contact_id = ?
    ORDER BY n.created_at DESC
");
$notesStmt->execute([$contactId]);
$notes = $notesStmt->fetchAll(PDO::FETCH_ASSOC) ?: []; // <-- safety

if (wants_json() && ($_SERVER["REQUEST_METHOD"] === "GET")) {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "contact" => $contact,
        "notes" => $notes
    ]);
    exit;
}

$fullName = trim(($contact["title"] ?? "") . " " . ($contact["firstname"] ?? "") . " " . ($contact["lastname"] ?? ""));
$currentType = $contact["type"] ?? "";
$toggleLabel = ($currentType === "Sales Lead") ? "Switch to Support" : "Switch to Sales Lead";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - Contact Details</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container">

  <header>
    <img src="dolphin.png" alt="Dolphin CRM Logo">
    <h1>Dolphin CRM</h1>
  </header>

  <?php require_once "sidebar.php"; ?>

  <main>

    <h2><?php echo htmlspecialchars($fullName); ?></h2>

    <p>
      Created: <?php echo htmlspecialchars($contact["created_at"] ?? ""); ?>
      by <?php echo htmlspecialchars($contact["created_by_name"] ?? ""); ?>
    </p>
    <p>
      Updated: <?php echo htmlspecialchars($contact["updated_at"] ?? ""); ?>
    </p>

    <div id="actions">
      <form method="POST" style="display:inline;">
        <input type="hidden" name="action" value="assign_to_me">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$contactId); ?>">
        <button id="assign" type="submit">Assign to me</button>
      </form>

      <form method="POST" style="display:inline;">
        <input type="hidden" name="action" value="switch_type">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$contactId); ?>">
        <button id="switch" type="submit"><?php echo htmlspecialchars($toggleLabel); ?></button>
      </form>
    </div>

    <hr>

    <h3>Contact Info</h3>
    <ul>
      <li><strong>Email:</strong> <?php echo htmlspecialchars($contact["email"] ?? ""); ?></li>
      <li><strong>Telephone:</strong> <?php echo htmlspecialchars($contact["telephone"] ?? ""); ?></li>
      <li><strong>Company:</strong> <?php echo htmlspecialchars($contact["company"] ?? ""); ?></li>
      <li><strong>Type:</strong> <?php echo htmlspecialchars($contact["type"] ?? ""); ?></li>
      <li><strong>Assigned To:</strong> <?php echo htmlspecialchars($contact["assigned_to_name"] ?? ""); ?></li>
    </ul>

    <hr>

    <h3>Notes</h3>

    <div class="notes-container">
      <?php if (count($notes) === 0): ?>
        <p>No notes yet.</p>
      <?php else: ?>
        <?php foreach ($notes as $n): ?>
          <div style="margin-bottom: 16px;">
            <strong><?php echo htmlspecialchars($n["author_name"] ?? ""); ?></strong><br>
            <p><?php echo nl2br(htmlspecialchars($n["comment"] ?? "")); ?></p>
            <small><?php echo htmlspecialchars($n["created_at"] ?? ""); ?></small>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <h4>Add a note about <?php echo htmlspecialchars($contact["firstname"] ?? ""); ?></h4>

    <form method="POST" id="add-note-form">
      <input type="hidden" name="action" value="add_note">
      <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$contactId); ?>">
      <textarea name="comment" rows="5" cols="60" placeholder="Enter details here" required></textarea>
      <br><br>
      <button type="submit">Add Note</button>
    </form>

  </main>

  <footer>
    Copyright &copy; <?php echo date("Y"); ?> Dolphin CRM
  </footer>

</div>

</body>
</html>
