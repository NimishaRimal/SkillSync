
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: incoming-requests.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$request_id = filter_input(INPUT_POST, "request_id", FILTER_VALIDATE_INT);
$action = $_POST["action"] ?? "";

if (!$request_id || !in_array($action, ["accept", "reject"], true)) {
    header("Location: incoming-requests.php");
    exit();
}

$new_status = ($action === "accept") ? "accepted" : "rejected";

// Only the intended receiver can update a pending request.
$stmt = $conn->prepare(
    "UPDATE skill_requests
     SET status = ?
     WHERE id = ?
       AND receiver_id = ?
       AND status = 'pending'"
);

if (!$stmt) {
    exit("Unable to prepare request update.");
}

$stmt->bind_param("sii", $new_status, $request_id, $user_id);
$stmt->execute();
$stmt->close();

header("Location: incoming-requests.php");
exit();
?>
