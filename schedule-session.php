
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$request_id = (int) (
    $_POST["request_id"] ?? $_GET["request_id"] ?? 0
);

if ($request_id < 1) {
    exit("Invalid skill request.");
}

// Only participants in an accepted request can schedule.
$stmt = $conn->prepare(
    "SELECT id, requester_id, receiver_id
     FROM skill_requests
     WHERE id = ?
       AND status = 'accepted'
       AND (requester_id = ? OR receiver_id = ?)"
);

$stmt->bind_param("iii", $request_id, $user_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    exit("Only students involved in an accepted request can schedule a session.");
}

$error = "";
$success = isset($_GET["scheduled"])
    && $_GET["scheduled"] === "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dateInput = trim($_POST["session_date"] ?? "");
    $note = trim($_POST["meeting_note"] ?? "");

    $date = DateTime::createFromFormat("!Y-m-d\TH:i", $dateInput);
    $dateErrors = DateTime::getLastErrors();

    $validDate = $date !== false
        && ($dateErrors === false
            || ($dateErrors["warning_count"] === 0
                && $dateErrors["error_count"] === 0))
        && $date->format("Y-m-d\TH:i") === $dateInput;

    if (!$validDate || $date <= new DateTime()) {
        $error = "Please select a valid future date and time.";
    } elseif (strlen($note) > 5000) {
        $error = "Your meeting note is too long.";
    } else {
        $sessionDate = $date->format("Y-m-d H:i:s");

        $stmt = $conn->prepare(
            "INSERT INTO study_sessions
                (request_id, scheduled_by, session_date, meeting_note)
             VALUES (?, ?, ?, ?)"
        );

        if (!$stmt) {
            $error = "Unable to prepare the session.";
        } else {
            $stmt->bind_param(
                "iiss",
                $request_id,
                $user_id,
                $sessionDate,
                $note
            );

            if ($stmt->execute()) {
                $stmt->close();

                header(
                    "Location: schedule-session.php?request_id="
                    . $request_id . "&scheduled=success"
                );
                exit();
            }

            $stmt->close();
            $error = "Unable to schedule the session. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Study Session | SkillSync</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h2 class="mb-2">Schedule a Study Session</h2>
                    <p class="text-muted">
                        Choose a date and time to study together.
                    </p>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            Study session scheduled successfully!
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ""): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="schedule-session.php">
                        <input
                            type="hidden"
                            name="request_id"
                            value="<?= $request_id ?>"
                        >

                        <div class="mb-3">
                            <label for="session_date" class="form-label">
                                Study Date and Time
                            </label>

                            <input
                                type="datetime-local"
                                id="session_date"
                                name="session_date"
                                class="form-control"
                                required
                                value="<?= htmlspecialchars(
                                    $_POST["session_date"] ?? ""
                                ) ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label for="meeting_note" class="form-label">
                                Meeting Notes (optional)
                            </label>

                            <textarea
                                id="meeting_note"
                                name="meeting_note"
                                class="form-control"
                                rows="4"
                                maxlength="5000"
                                placeholder="Example: We will practise HTML forms."
                            ><?= htmlspecialchars(
                                $_POST["meeting_note"] ?? ""
                            ) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Schedule Session
                        </button>
                    </form>

                    <div class="mt-3 text-center">
                        <a href="my-requests.php">Back to My Requests</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>
