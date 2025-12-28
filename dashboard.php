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

if ($_SERVER["REQUEST_METHOD"] === "GET" && wants_json()) {
    $filter = $_GET["filter"] ?? "all";
    $userId = (int)($_SESSION["user_id"] ?? 0);

    $sql = "SELECT id, title, firstname, lastname, email, company, type
            FROM contacts ";
    $params = [];

    if ($filter === "sales") {
        $sql .= "WHERE type = :type ";
        $params[":type"] = "Sales Lead";
    } elseif ($filter === "support") {
        $sql .= "WHERE type = :type ";
        $params[":type"] = "Support";
    } elseif ($filter === "mine") {
        $sql .= "WHERE assigned_to = :uid ";
        $params[":uid"] = $userId;
    } else {
        $filter = "all";
    }

    $sql .= "ORDER BY updated_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "filter" => $filter,
        "contacts" => $stmt->fetchAll()
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dolphin CRM - Dashboard</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="container">

  <header>
    <h1>Dolphin CRM</h1>
  </header>

  <?php require_once "sidebar.php"; ?>

  <main>
    <h2>Dashboard</h2>
    <p>Logged in as: <?php echo htmlspecialchars($_SESSION["user_name"] ?? ""); ?></p>

    <div id="filters">
      <div class="filter-links">
        <span>Filter by:</span>

        <a href="#" data-filter="all">All</a>
        <span>|</span>

        <a href="#" data-filter="sales">Sales Leads</a>
        <span>|</span>

        <a href="#" data-filter="support">Support</a>
        <span>|</span>

        <a href="#" data-filter="mine">Assigned to me</a>
      </div>

      <a class="button" href="add_contact.php">+ Add Contact</a>
    </div>

    <div id="status"></div>
    <div id="content"></div>
  </main>

  <footer>
    Copyright &copy; <?php echo date("Y"); ?> Dolphin CRM
  </footer>

</div>

<script src="script.js"></script>
</body>
</html>
