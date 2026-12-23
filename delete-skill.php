
<?php
session_start();
require_once "db.php";

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Allow deletion only through POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-skills.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$skill_id = filter_input(INPUT_POST, "skill_id", FILTER_VALIDATE_INT);

if (!$skill_id) {
    header("Location: my-skills.php?error=invalid");
    exit();
}

// Delete only the skill belonging to the logged-in user
$sql = "DELETE FROM skills WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $skill_id, $user_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header("Location: my-skills.php?deleted=success");
    } else {
        header("Location: my-skills.php?error=notfound");
    }
} else {
    header("Location: my-skills.php?error=failed");
}

$stmt->close();
$conn->close();
exit();
?>
