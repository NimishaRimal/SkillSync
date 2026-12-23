<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-study-sessions.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$session_id = (int) ($_POST["session_id"] ?? 0);

if ($session_id < 1) {
    header("Location: my-study-sessions.php");
    exit();
}

$sql = "DELETE ss
        FROM study_sessions ss
        INNER JOIN skill_requests sr
        ON ss.request_id = sr.id
        WHERE ss.id = ?
        AND (sr.requester_id = ? OR sr.receiver_id = ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $session_id, $user_id, $user_id);
$stmt->execute();

$stmt->close();

header("Location: my-study-sessions.php?deleted=success");
exit();
?>