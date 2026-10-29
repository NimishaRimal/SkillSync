
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$session_id = filter_input(INPUT_GET, "session_id", FILTER_VALIDATE_INT);

if (!$session_id || $session_id < 1) {
    die("Invalid study session.");
}

$sql = "SELECT
            study_sessions.id,
            study_sessions.status,
            skill_requests.requester_id,
            skill_requests.receiver_id,
            skills.skill_name
        FROM study_sessions
        INNER JOIN skill_requests
            ON study_sessions.request_id = skill_requests.id
        INNER JOIN skills
            ON skill_requests.skill_id = skills.id
        WHERE study_sessions.id = ?
        AND (
            skill_requests.requester_id = ?
            OR skill_requests.receiver_id = ?
        )
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $session_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$session = $result->fetch_assoc();
$stmt->close();

if (!$session) {
    die("Study session not found or access denied.");
}

if ($session["status"] !== "completed") {
    die("You can review this session after it is marked as completed.");
}

$reviewee_id = (
    (int) $session["requester_id"] === $user_id
)
    ? (int) $session["receiver_id"]
    : (int) $session["requester_id"];

$error = "";
$rating = "5";
$feedback = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rating = $_POST["rating"] ?? "";
    $feedback = trim($_POST["feedback"] ?? "");

    if (
        !in_array($rating, ["1", "2", "3", "4", "5"], true)
    ) {
        $error = "Please select a rating from 1 to 5.";
    } elseif (strlen($feedback) > 2000) {
        $error = "Feedback must be 2000 characters or fewer.";
    } else {
        $rating_value = (int) $rating;

        $sql = "INSERT INTO reviews
                    (session_id, reviewer_id, reviewee_id, rating, feedback)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "iiiis",
            $session_id,
            $user_id,
            $reviewee_id,
            $rating_value,
            $feedback
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: my-study-sessions.php?review=success");
            exit();
        } else {
            if ($stmt->errno === 1062) {
                $error = "You have already reviewed this session.";
            } else {
                $error = "Unable to save your review. Please try again.";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Study Partner | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5" style="max-width: 650px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h1 class="h3 mb-2">Rate Your Study Partner</h1>

            <p class="text-muted">
                Skill: <?= htmlspecialchars($session["skill_name"]) ?>
            </p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="rating" class="form-label">
                        Your Rating
                    </label>

                    <select name="rating" id="rating"
                            class="form-select" required>
                        <option value="5" <?= $rating === "5" ? "selected" : "" ?>>
                            5 - Excellent
                        </option>
                        <option value="4" <?= $rating === "4" ? "selected" : "" ?>>
                            4 - Very Good
                        </option>
                        <option value="3" <?= $rating === "3" ? "selected" : "" ?>>
                            3 - Good
                        </option>
                        <option value="2" <?= $rating === "2" ? "selected" : "" ?>>
                            2 - Fair
                        </option>
                        <option value="1" <?= $rating === "1" ? "selected" : "" ?>>
                            1 - Needs Improvement
                        </option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="feedback" class="form-label">
                        Feedback (optional)
                    </label>

                    <textarea name="feedback" id="feedback"
                              class="form-control" rows="4"
                              maxlength="2000"
                              placeholder="Share your experience..."><?= htmlspecialchars($feedback) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Submit Review
                </button>

                <a href="my-study-sessions.php"
                   class="btn btn-outline-secondary">
                    Cancel
                </a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
