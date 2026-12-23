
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
    <nav class="navbar navbar-expand-lg navbar-dark"
     style="background: #0c1020; border-bottom: 1px solid rgba(255,255,255,0.1);">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"
           style="color: #8b9cff;">
            SkillSync
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#skillNavbar"
                aria-controls="skillNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="skillNavbar">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="find-skills.php">Find Skills</a></li>
                <li class="nav-item"><a class="nav-link" href="students.php">Students</a></li>
                <li class="nav-item"><a class="nav-link" href="my-skills.php">My Skills</a></li>
                <li class="nav-item"><a class="nav-link active" href="my-requests.php">My Requests</a></li>
                <li class="nav-item"><a class="nav-link" href="incoming-requests.php">Incoming Requests</a></li>
                <li class="nav-item"><a class="nav-link" href="my-study-sessions.php">My Sessions</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 style="color: #8b9cff;">My Requests</h1>
            <p style="color: #aab1c5;">
    Track the skills you want to learn.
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
    class="btn btn-sm mt-3"
    style="background-color: #5b7cfa; color: white; border-radius: 7px;"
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
        <div class="alert"
     style="background-color: #0c1020; color: #aab1c5; border: 1px solid rgba(255,255,255,0.1);">
            You haven't sent any skill requests yet.
            <a href="find-skills.php" style="color: #8b9cff;">
    Explore teaching skills
</a>to get started.
        </div>
    <?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$stmt->close();
?>
