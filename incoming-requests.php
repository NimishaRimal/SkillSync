
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$sql = "SELECT
            skill_requests.id AS request_id,
            skill_requests.status,
            skill_requests.created_at,
            skills.skill_name,
            users.full_name AS student_name
        FROM skill_requests
        INNER JOIN skills
            ON skill_requests.skill_id = skills.id
        INNER JOIN users
            ON skill_requests.requester_id = users.id
        WHERE skill_requests.receiver_id = ?
        ORDER BY skill_requests.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to load incoming requests: " . $conn->error);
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
    <title>Incoming Requests | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
<style>
    .table {
        --bs-table-bg: #0c1020;
        --bs-table-color: white;
        --bs-table-border-color: rgba(255,255,255,0.12);
        --bs-table-hover-bg: #151b32;
        --bs-table-hover-color: white;
    }

    .table td,
    .table th {
        color: white;
        vertical-align: middle;
    }
</style>         
</head>
<body style="background-color: #080b18; color: white;">

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 style="color: #8b9cff;">Incoming Requests</h1>
            <p style="color: #aab1c5;">
    Students who want to learn from you.
</p>
        </div>
        <a
    href="find-skills.php"
    class="btn"
    style="background-color: #5b7cfa; color: white; border-radius: 9px;"
>
    Find Skills
</a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover"
       style="background-color: #0c1020; color: white; border-color: rgba(255,255,255,0.12);">
                <thead style="background-color: #151b32; color: white;">
                    <tr>
                        <th>Student</th>
                        <th>Skill</th>
                        <th>Status</th>
                        <th>Requested On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($request = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($request["student_name"]) ?></td>
                        <td><?= htmlspecialchars($request["skill_name"]) ?></td>
                        <td>
                            <?= htmlspecialchars(ucfirst($request["status"])) ?>
                        </td>
                        <td><?= htmlspecialchars($request["created_at"]) ?></td>
                        
<td>
    <?php if ($request["status"] === "pending"): ?>
        <form method="POST" action="update-request.php" class="d-flex gap-2">
            <input
                type="hidden"
                name="request_id"
                value="<?= (int)$request["request_id"] ?>"
            >

            <button
                type="submit"
                name="action"
                value="accept"
                class="btn btn-sm"
style="background-color: #16a34a; color: white; border-radius: 7px;"
            >
                Accept
            </button>

            <button
                type="submit"
                name="action"
                value="reject"
                class="btn btn-sm"
style="background-color: #dc2626; color: white; border-radius: 7px;"
            >
                Reject
            </button>
        </form>
   
<?php else: ?>
    <span style="color: #aab1c5;">No action available</span>
<?php endif; ?>

<?php if ($request["status"] === "accepted"): ?>
    <a
        href="schedule-session.php?request_id=<?= (int)$request["request_id"] ?>"
        class="btn btn-sm mt-2"
style="background-color: #5b7cfa; color: white; border-radius: 7px;"
    >
        Schedule Session
    </a>
<?php endif; ?>

</td>

                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert"
     style="background-color: #0c1020; color: #aab1c5; border: 1px solid rgba(255,255,255,0.1);">
            You don't have any incoming requests yet.
        </div>
    <?php endif; ?>
</div>

</body>
</html>

<?php
$stmt->close();
?>
