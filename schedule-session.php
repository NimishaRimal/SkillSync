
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
    $meeting_method = $_POST["meeting_method"] ?? "Online";
$meeting_link = trim($_POST["meeting_link"] ?? "");
$meeting_location = trim($_POST["meeting_location"] ?? "");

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
} elseif (!in_array($meeting_method, ["Online", "In-person"], true)) {
    $error = "Please select a valid meeting method.";
} elseif ($meeting_method === "Online" && !filter_var($meeting_link, FILTER_VALIDATE_URL)) {
    $error = "Please enter a valid meeting link.";
} elseif ($meeting_method === "In-person" && $meeting_location === "") {
    $error = "Please enter the meeting location.";
} elseif (strlen($meeting_link) > 500 || strlen($meeting_location) > 255) {
    $error = "Meeting details are too long.";
} else {
        $sessionDate = $date->format("Y-m-d H:i:s");

        $stmt = $conn->prepare(
            "INSERT INTO study_sessions
    (request_id, scheduled_by, session_date, meeting_note,
     meeting_method, meeting_link, meeting_location)
 VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            $error = "Unable to prepare the session.";
        } else {
            $stmt->bind_param(
    "iisssss",
    $request_id,
    $user_id,
    $sessionDate,
    $note,
    $meeting_method,
    $meeting_link,
    $meeting_location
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
    <style>
    .form-label {
        color: #e5e7eb;
        font-weight: 500;
    }

    .form-control,
    .form-select {
        background-color: #080b18;
        color: white;
        border: 1px solid rgba(255,255,255,0.15);
        border-radius: 9px;
    }

    .form-control::placeholder {
        color: #8992a8;
    }

    .form-control:focus,
    .form-select:focus {
        background-color: #080b18;
        color: white;
        border-color: #5b7cfa;
        box-shadow: 0 0 0 0.2rem rgba(91,124,250,0.2);
    }

    .form-select option {
        background-color: #0c1020;
        color: white;
    }
   input[type="datetime-local"] {
    color-scheme: dark !important;
    background-color: #080b18 !important;
    color: #ffffff !important;
    border: 1px solid rgba(255,255,255,0.15);
}
input[type="datetime-local"]::-webkit-calendar-picker-indicator {
    filter: invert(1);
    cursor: pointer;
}
</style>
</head>

<body style="background-color: #080b18; color: white;">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0"
     style="background-color: #0c1020; color: white; border-radius: 16px;">
                <div class="card-body p-4">

                    <h2 style="color: #8b9cff;">Schedule Study Session</h2>
                    <p style="color: #aab1c5;">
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
    <label for="meeting_method" class="form-label">
        Meeting Method
    </label>

    <select
        id="meeting_method"
        name="meeting_method"
        class="form-select"
        required
    >
        <option value="Online">Online – Google Meet</option>
        <option value="In-person">In-person</option>
    </select>
</div>
<div class="mb-3">
    <label for="meeting_link" class="form-label">
        Google Meet Link
    </label>

    <input
        type="url"
        id="meeting_link"
        name="meeting_link"
        class="form-control"
        placeholder="https://meet.google.com/..."
        value="<?= htmlspecialchars($_POST["meeting_link"] ?? "") ?>"
    >
</div>

<div class="mb-3">
    <label for="meeting_location" class="form-label">
        Meeting Location
    </label>

    <input
        type="text"
        id="meeting_location"
        name="meeting_location"
        class="form-control"
        placeholder="Example: College Library"
        value="<?= htmlspecialchars($_POST["meeting_location"] ?? "") ?>"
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

                        <button
    type="submit"
    class="btn w-100"
    style="background-color: #5b7cfa; color: white; border-radius: 9px;"
>
    Schedule Session
</button>
                    </form>

                    <div class="mt-3 text-center">
                        <a
    href="my-requests.php"
    style="color: #a78bfa; text-decoration: none;"
>
    Back to My Requests
</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>
<script>
    const meetingMethod = document.getElementById("meeting_method");
    const meetingLink = document.getElementById("meeting_link");
    const meetingLocation = document.getElementById("meeting_location");

    function updateMeetingFields() {
        const online = meetingMethod.value === "Online";

        meetingLink.closest(".mb-3").style.display = online ? "block" : "none";
        meetingLocation.closest(".mb-3").style.display = online ? "none" : "block";

        meetingLink.required = online;
        meetingLocation.required = !online;
    }

    meetingMethod.addEventListener("change", updateMeetingFields);
    updateMeetingFields();
</script>
</body>
</html>
