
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

    <style>
        body {
            background: #080b18;
            color: white;
            min-height: 100vh;
        }

        .review-card {
            background: #0c1020;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .review-title {
            color: #8b9cff;
            font-weight: 800;
        }

        .skill-text {
            color: #aab1c5;
        }

        .form-label {
            color: #e5e7eb;
            font-weight: 600;
        }

        .form-select,
        .form-control {
            background-color: #151b32;
            color: white;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 9px;
            padding: 12px;
        }

        .form-select:focus,
        .form-control:focus {
            background-color: #151b32;
            color: white;
            border-color: #8b5cf6;
            box-shadow: 0 0 0 0.2rem rgba(139,92,246,0.2);
        }

        .form-select option {
            background: #151b32;
            color: white;
        }

        .form-control::placeholder {
            color: #8992a8;
        }

        .btn-submit {
            background: #5b7cfa;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 22px;
            font-weight: 600;
        }

        .btn-submit:hover {
            background: #4969e8;
            color: white;
        }

        .btn-cancel {
            color: #aab1c5;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 9px;
            padding: 11px 22px;
        }

        .btn-cancel:hover {
            background: #151b32;
            color: white;
        }
    </style>
</head>

<body>

<div class="container py-5" style="max-width: 650px;">

    <div class="review-card">
        <div class="card-body p-4 p-md-5">

            <h1 class="h3 mb-2 review-title">
                Rate Your Study Partner
            </h1>

            <p class="skill-text mb-4">
                Skill: <?= htmlspecialchars($session["skill_name"]) ?>
            </p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-4">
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

                <div class="mb-4">
                    <label for="feedback" class="form-label">
                        Feedback (optional)
                    </label>

                    <textarea name="feedback" id="feedback"
                              class="form-control" rows="5"
                              maxlength="2000"
                              placeholder="Share your experience..."><?= htmlspecialchars($feedback) ?></textarea>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-submit">
                        Submit Review
                    </button>

                    <a href="my-study-sessions.php"
                       class="btn btn-cancel">
                        Cancel
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>

</body>
</html>



