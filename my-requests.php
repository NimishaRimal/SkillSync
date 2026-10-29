
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$sql = "SELECT
            skill_requests.id,
            skill_requests.status,
            skill_requests.created_at,
            skills.skill_name,
            users.full_name AS teacher_name
        FROM skill_requests
        INNER JOIN skills
            ON skill_requests.skill_id = skills.id
        INNER JOIN users
            ON skill_requests.receiver_id = users.id
        WHERE skill_requests.requester_id = ?
        ORDER BY skill_requests.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to load requests: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>My Requests</h1>
            <p class="text-muted">
                Track the skills you want to learn.
            </p>
        </div>
        <a href="find-skills.php" class="btn btn-primary">
            Find Skills
        </a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover bg-white">
                <thead class="table-dark">
                    <tr>
                        <th>Skill</th>
                        <th>Teacher</th>
                        <th>Status</th>
                        <th>Requested On</th>
                    </tr>
                </thead>
                <tbody>

                <?php while ($request = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($request["skill_name"]) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($request["teacher_name"]) ?>
                        </td>
                        <td>
                            <?php
                            $statusClass = [
                                "pending" => "warning",
                                "accepted" => "success",
                                "rejected" => "danger"
                            ][$request["status"]] ?? "secondary";
                            ?>
                            <span class="badge text-bg-<?= $statusClass ?>">
                                <?= htmlspecialchars(ucfirst($request["status"])) ?>
                            </span>
                            
<?php if ($request["status"] === "accepted"): ?>
    <a
        href="schedule-session.php?request_id=<?= (int)$request["id"] ?>"
        class="btn btn-primary btn-sm mt-3"
    >
        Schedule Session
    </a>
<?php endif; ?>

                        </td>
                        <td>
                            <?= htmlspecialchars($request["created_at"]) ?>
                        </td>
                    </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            You haven't sent any skill requests yet.
            <a href="find-skills.php">Explore teaching skills</a> to get started.
        </div>
    <?php endif; ?>

</div>
</body>
</html>

<?php
$stmt->close();
?>
