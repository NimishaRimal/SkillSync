
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$session_id = (int) ($_POST["session_id"] ?? $_GET["session_id"] ?? 0);

if ($session_id < 1) {
    exit("Invalid session.");
}

// Check whether the logged-in user belongs to this session.
$stmt = $conn->prepare(
    "SELECT
        ss.id,
        ss.session_date,
        ss.meeting_note,
        ss.meeting_method,
        ss.meeting_link,
        ss.meeting_location
     FROM study_sessions ss
     INNER JOIN skill_requests sr
        ON ss.request_id = sr.id
     WHERE ss.id = ?
       AND ss.status = 'scheduled'
       AND sr.status = 'accepted'
       AND (sr.requester_id = ? OR sr.receiver_id = ?)"
);

$stmt->bind_param("iii", $session_id, $user_id, $user_id);
$stmt->execute();

$session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$session) {
    exit("Session not found or you are not allowed to edit it.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $dateInput = trim($_POST["session_date"] ?? "");
    $note = trim($_POST["meeting_note"] ?? "");

    $meeting_method = $_POST["meeting_method"] ?? "";
    $meeting_link = trim($_POST["meeting_link"] ?? "");
    $meeting_location = trim($_POST["meeting_location"] ?? "");

    $date = DateTime::createFromFormat("!Y-m-d\TH:i", $dateInput);
    $dateErrors = DateTime::getLastErrors();

    $validDate = $date !== false
        && ($dateErrors === false ||
            ($dateErrors["warning_count"] === 0 &&
             $dateErrors["error_count"] === 0))
        && $date->format("Y-m-d\TH:i") === $dateInput;

    if (!$validDate || $date <= new DateTime()) {
        $error = "Please select a valid future date and time.";

    } elseif (strlen($note) > 5000) {
        $error = "Meeting notes must be 5000 characters or fewer.";

    } elseif (!in_array($meeting_method, ["Online", "In-person"], true)) {
        $error = "Please select a valid meeting method.";

    } elseif (
        $meeting_method === "Online" &&
        !filter_var($meeting_link, FILTER_VALIDATE_URL)
    ) {
        $error = "Please enter a valid meeting link.";

    } elseif (
        $meeting_method === "In-person" &&
        $meeting_location === ""
    ) {
        $error = "Please enter the meeting location.";

    } elseif (
        strlen($meeting_link) > 500 ||
        strlen($meeting_location) > 255
    ) {
        $error = "Meeting details are too long.";

    } else {

        $sessionDate = $date->format("Y-m-d H:i:s");

        // Clear the unused meeting detail.
        if ($meeting_method === "Online") {
            $meeting_location = "";
        } else {
            $meeting_link = "";
        }

        $stmt = $conn->prepare(
            "UPDATE study_sessions
             SET
                session_date = ?,
                meeting_note = ?,
                meeting_method = ?,
                meeting_link = ?,
                meeting_location = ?
             WHERE id = ?
               AND status = 'scheduled'"
        );

        if (!$stmt) {
            $error = "Unable to update the session.";

        } else {

            $stmt->bind_param(
                "sssssi",
                $sessionDate,
                $note,
                $meeting_method,
                $meeting_link,
                $meeting_location,
                $session_id
            );

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: my-study-sessions.php?updated=success");
                exit();

            } else {
                $error = "Unable to update the session.";
                $stmt->close();
            }
        }
    }

    // Preserve submitted values if validation fails.
    $session["session_date"] = $dateInput;
    $session["meeting_note"] = $note;
    $session["meeting_method"] = $meeting_method;
    $session["meeting_link"] = $meeting_link;
    $session["meeting_location"] = $meeting_location;
}

$dateValue = $_SERVER["REQUEST_METHOD"] === "POST"
    ? $session["session_date"]
    : date("Y-m-d\TH:i", strtotime($session["session_date"]));

$meetingMethodValue = $session["meeting_method"] ?? "Online";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Study Session | SkillSync</title>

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
        input[type="datetime-local"]::-webkit-calendar-picker-indicator {
    filter: invert(1);
    cursor: pointer;
}
    }

    .form-select option {
        background-color: #0c1020;
        color: white;
    }
    input[type="datetime-local"] {
    color-scheme: dark;
    background-color: #080b18;
    color: white;
}
</style>
</head>

<body style="background-color: #080b18; color: white;">

<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0"
     style="background-color: #0c1020; color: white; border-radius: 16px;">
                <div class="card-body p-4 p-md-5">

                    <h2 style="color: #8b9cff;">Edit Study Session</h2>

                    <p style="color: #aab1c5;">
    Update your study date, time and meeting details.
</p>

                    <?php if ($error !== ""): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="session_id"
                            value="<?= $session_id ?>"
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
                                value="<?= htmlspecialchars($dateValue) ?>"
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
                                <option value="Online"
                                    <?= $meetingMethodValue === "Online" ? "selected" : "" ?>>
                                    Online – Google Meet
                                </option>

                                <option value="In-person"
                                    <?= $meetingMethodValue === "In-person" ? "selected" : "" ?>>
                                    In-person
                                </option>
                            </select>

                        </div>

                        <div class="mb-3" id="meeting_link_group">

                            <label for="meeting_link" class="form-label">
                                Google Meet Link
                            </label>

                            <input
                                type="url"
                                id="meeting_link"
                                name="meeting_link"
                                class="form-control"
                                placeholder="https://meet.google.com/..."
                                maxlength="500"
                                value="<?= htmlspecialchars($session["meeting_link"] ?? "") ?>"
                            >

                        </div>

                        <div class="mb-3" id="meeting_location_group">

                            <label for="meeting_location" class="form-label">
                                Meeting Location
                            </label>

                            <input
                                type="text"
                                id="meeting_location"
                                name="meeting_location"
                                class="form-control"
                                placeholder="Example: College Library"
                                maxlength="255"
                                value="<?= htmlspecialchars($session["meeting_location"] ?? "") ?>"
                            >

                        </div>

                        <div class="mb-3">

                            <label for="meeting_note" class="form-label">
                                Meeting Notes
                            </label>

                            <textarea
                                id="meeting_note"
                                name="meeting_note"
                                class="form-control"
                                rows="4"
                                maxlength="5000"
                            ><?= htmlspecialchars($session["meeting_note"] ?? "") ?></textarea>

                        </div>

<button
    type="submit"
    class="btn w-100"
    style="background-color: #5b7cfa; color: white;
           border-radius: 9px; padding: 11px;
           font-weight: 600; border: none;">
    Save Changes
</button>

                    </form>

                    <div class="mt-3 text-center">
<a
    href="my-study-sessions.php"
    style="color: #a78bfa; text-decoration: none;
           font-weight: 500;">
    ← Back to My Study Sessions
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

    const meetingLinkGroup = document.getElementById("meeting_link_group");
    const meetingLocationGroup = document.getElementById("meeting_location_group");

    function updateMeetingFields() {

        const online = meetingMethod.value === "Online";

        meetingLinkGroup.style.display = online ? "block" : "none";
        meetingLocationGroup.style.display = online ? "none" : "block";

        meetingLink.required = online;
        meetingLocation.required = !online;
    }

    meetingMethod.addEventListener("change", updateMeetingFields);

    updateMeetingFields();
</script>

</body>
</html>
