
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
$session_id = filter_input(INPUT_POST, "session_id", FILTER_VALIDATE_INT);

if (!$session_id || $session_id < 1) {
    header("Location: my-study-sessions.php");
    exit();
}

$sql = "UPDATE study_sessions
        SET status = 'completed'
        WHERE id = ?
        AND status = 'scheduled'
        AND session_date <= NOW()
        AND request_id IN (
            SELECT id FROM skill_requests
            WHERE requester_id = ? OR receiver_id = ?
        )";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $session_id, $user_id, $user_id);
$stmt->execute();
$stmt->close();

header("Location: my-study-sessions.php");
exit();
?>
