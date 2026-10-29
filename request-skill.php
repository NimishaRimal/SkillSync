
<?php
session_start();
require_once "db.php";

// Make sure the student is logged in.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: find-skills.php");
    exit();
}

$requester_id = (int) $_SESSION["user_id"];
$skill_id = filter_input(INPUT_POST, "skill_id", FILTER_VALIDATE_INT);

if (!$skill_id || $skill_id < 1) {
    exit("Invalid skill selected.");
}

// Find the skill and its owner.
$stmt = $conn->prepare(
    "SELECT user_id, skill_name
     FROM skills
     WHERE id = ? AND skill_type = 'teach'"
);

$stmt->bind_param("i", $skill_id);
$stmt->execute();
$skill = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$skill) {
    exit("This teaching skill could not be found.");
}

$receiver_id = (int) $skill["user_id"];

// Students cannot request their own skills.
if ($requester_id === $receiver_id) {
    exit("You cannot request your own teaching skill.");
}

// Avoid duplicate pending requests for the same skill.
$stmt = $conn->prepare(
    "SELECT id
     FROM skill_requests
     WHERE requester_id = ?
       AND skill_id = ?
       AND status = 'pending'"
);

$stmt->bind_param("ii", $requester_id, $skill_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    exit("You already have a pending request for this skill.");
}

// Save the new request.
$stmt = $conn->prepare(
    "INSERT INTO skill_requests
        (requester_id, receiver_id, skill_id, status)
     VALUES (?, ?, ?, 'pending')"
);

$stmt->bind_param(
    "iii",
    $requester_id,
    $receiver_id,
    $skill_id
);

if ($stmt->execute()) {
    $stmt->close();
    header("Location: find-skills.php?request=success");
    exit();
}

$stmt->close();
exit("Unable to send your request. Please try again.");
?>
