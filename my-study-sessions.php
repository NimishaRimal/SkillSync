
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$sql = "SELECT
            ss.id,
            ss.session_date,
            ss.meeting_note,
            ss.meeting_method,
            ss.meeting_link,
            ss.meeting_location,
            ss.status,
            s.skill_name,
            CASE
                WHEN sr.requester_id = ?
                THEN teacher.full_name
                ELSE learner.full_name
            END AS other_student
        FROM study_sessions ss
        INNER JOIN skill_requests sr
            ON ss.request_id = sr.id
        INNER JOIN skills s
            ON sr.skill_id = s.id
        INNER JOIN users learner
            ON sr.requester_id = learner.id
        INNER JOIN users teacher
            ON sr.receiver_id = teacher.id
        WHERE sr.requester_id = ?
           OR sr.receiver_id = ?
        ORDER BY ss.session_date ASC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to load sessions: " . $conn->error);
}

$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Study Sessions | SkillSync</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body style="background-color: #080b18; color: white;">
<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>My Study Sessions</h1>
            <p style="color: #aab1c5;">
    View your scheduled collaborative learning sessions.
</p>
        </div>

        <a href="my-requests.php" class="btn"
   style="background: #5b7cfa; color: white; border-radius: 8px;">
            My Requests
        </a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="row g-4">

            <?php while ($session = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm border-0"
     style="background: #0c1020; border-radius: 14px; color: white;">
                        <div class="card-body">

                            <h5 class="card-title">
                                <?= htmlspecialchars($session["skill_name"]) ?>
                            </h5>

                            <p class="mb-2">
                                <strong>Study partner:</strong>
                                <?= htmlspecialchars($session["other_student"]) ?>
                            </p>

                            <p class="mb-2">
                                <strong>Date and time:</strong><br>
                                <?= htmlspecialchars(
                                    date("M d, Y h:i A", strtotime($session["session_date"]))
                                ) ?>
                            </p>

                            <p class="mb-2">
                                <strong>Status:</strong>
                                <span class="badge text-bg-<?=
                                    $session["status"] === "scheduled"
                                        ? "primary"
                                        : ($session["status"] === "completed"
                                            ? "success" : "secondary")
                                ?>">
                                    <?= htmlspecialchars(ucfirst($session["status"])) ?>
                                </span>
                            </p>

                            <?php if (!empty($session["meeting_note"])): ?>
                               <p class="mb-0" style="color: #aab1c5;">
    <strong style="color: white;">Notes:</strong><br>
    <?= nl2br(htmlspecialchars($session["meeting_note"])) ?>
</p>
<?php endif; ?>
  <div class="mt-3">
    <strong>Meeting Method:</strong>
    <?= htmlspecialchars($session["meeting_method"] ?? "Online") ?>

    <?php if (($session["meeting_method"] ?? "") === "Online"): ?>

        <?php if (!empty($session["meeting_link"])): ?>
            <p class="mt-2">
                <strong>Google Meet:</strong><br>
                <a href="<?= htmlspecialchars($session["meeting_link"]) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   style="color: #8b9cff;">
                    Join Meeting
                </a>
            </p>
        <?php endif; ?>

    <?php elseif (($session["meeting_method"] ?? "") === "In-person"): ?>

        <p class="mt-2">
            <strong>Location:</strong><br>
            <?= htmlspecialchars($session["meeting_location"] ?? "") ?>
        </p>

    <?php endif; ?>
</div>                          
<?php if ($session["status"] === "scheduled"): ?>
    <a href="edit-session.php?session_id=<?= (int) $session['id'] ?>"
   class="btn btn-sm mt-3"
   style="background: #8b5cf6; color: white; border-radius: 7px;">
    Edit Schedule
</a>

    <form action="complete-session.php" method="POST" class="mt-3"
          onsubmit="return confirm('Mark this study session as completed?');">
        <input type="hidden" name="session_id"
               value="<?= (int) $session['id'] ?>">

        <button type="submit" class="btn btn-sm"
        style="background: #5b7cfa; color: white; border: none; border-radius: 7px;">
    Mark Completed
</button>
    </form>
    <form action="delete-session.php" method="POST" class="mt-2"
      onsubmit="return confirm('Are you sure you want to delete this study session?');">

    <input type="hidden" name="session_id"
           value="<?= (int) $session['id'] ?>">

    <button type="submit" class="btn btn-sm"
            style="background: #dc2626; color: white; border: none; border-radius: 7px;">
        Delete Session
    </button>
</form>
    <?php elseif ($session["status"] === "completed"): ?>

    <a href="add-review.php?session_id=<?= (int) $session['id'] ?>"
   class="btn btn-sm mt-3"
   style="background: #8b5cf6; color: white; border: none; border-radius: 7px;">
    Rate Partner
</a>
<?php endif; ?>
    </div>
</div>
</div>
            <?php endwhile; ?>

        </div>

    <?php else: ?>
        <div class="alert"
     style="background: #0c1020; color: #aab1c5; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px;">
            You don't have any study sessions scheduled yet.
            Make sure a skill request has been accepted before scheduling.
        </div>
    <?php endif; ?>

</div>
</body>
</html>

<?php
$stmt->close();
?>
