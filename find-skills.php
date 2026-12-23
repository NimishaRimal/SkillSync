
<?php
session_start();

require_once "db.php";

// Only logged-in students can access this page.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}


$search = trim($_GET["search"] ?? "");

$sql = "SELECT
            users.id AS user_id,
            users.full_name,
            users.college,
            users.location,
            skills.id AS skill_id,
            skills.skill_name,
            skills.skill_category,
            skills.skill_level,
            skills.description
        FROM skills
        INNER JOIN users
            ON skills.user_id = users.id
        WHERE skills.skill_type = 'teach'
        AND (
            skills.skill_name LIKE ?
            OR users.full_name LIKE ?
            OR users.college LIKE ?
        )
        ORDER BY skills.skill_name ASC";

$searchTerm = "%" . $search . "%";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL prepare error: " . $conn->error);
}

$stmt->bind_param(
    "sss",
    $searchTerm,
    $searchTerm,
    $searchTerm
);
$stmt->execute();
$result = $stmt->get_result();


if (!$result) {
    die("Unable to load skills.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Skills | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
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
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="find-skills.php">Find Skills</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="students.php">Students</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="my-skills.php">My Skills</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="my-requests.php">My Requests</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="incoming-requests.php">Incoming Requests</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="my-study-sessions.php">My Sessions</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">Profile</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>


<div class="container py-5">
    <h1 class="mb-2" style="font-weight: 800; color: white;">
    Find Skills
</h1>
    <p style="color: #aab1c5; font-size: 17px;">
    Discover skills taught by other students.
</p>
    <?php if (isset($_GET["request"]) && $_GET["request"] === "success"): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Success!</strong> Your skill request has been sent.
        <button type="button" class="btn-close" data-bs-dismiss="alert"
                aria-label="Close"></button>
    </div>
<?php endif; ?>

    
    <form method="GET" action="find-skills.php" class="mb-4">
    <div class="input-group">
        <input
            type="search"
            name="search"
            class="form-control"
            placeholder="Search skill, student, or college..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit" class="btn"
        style="background: #5b7cfa; color: white; border: none;">
    Search
</button>
    </div>
   </form>


    <div class="row g-4">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($student = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm"
     style="background: #0c1020; border: 1px solid rgba(255,255,255,0.08); border-radius: 14px;
      color: white;">
                        <div class="card-body">

    <h5 class="card-title mb-3"
    style="color: #8b9cff; font-weight: 700; font-size: 21px;">
        <?= htmlspecialchars($student["skill_name"]) ?>
    </h5>

    <p class="mb-2">
        <strong>Student:</strong>
        <?= htmlspecialchars($student["full_name"]) ?>
    </p>

    <p class="mb-2">
        <strong>College:</strong>
        <?= htmlspecialchars($student["college"] ?? "Not added") ?>
    </p>

    <p class="mb-2">
        <strong>Location:</strong>
        <?= htmlspecialchars($student["location"] ?? "Not added") ?>
    </p>

    <p class="mb-2">
        <strong>Category:</strong>
        <?= htmlspecialchars($student["skill_category"] ?? "Not specified") ?>
    </p>

    <p class="mb-2">
        <strong>Level:</strong>
        <?= htmlspecialchars($student["skill_level"] ?? "Beginner") ?>
    </p>

    <p style="color: #aab1c5;">
        <?= htmlspecialchars($student["description"] ?? "No description available.") ?>
    </p>

    <form method="POST" action="request-skill.php" class="mt-3">
        <input
            type="hidden"
            name="skill_id"
            value="<?= (int)$student["skill_id"] ?>"
        >

        <button type="submit" class="btn"
        style="background: #5b7cfa; color: white; border: none; border-radius: 8px;">
    Request to Learn
</button>
    </form>

</div>
                    </div>
                </div>
            <?php endwhile; ?>
            
<?php else: ?>
    <div class="col-12 text-center py-5">
        <h4>
            <?= $search !== ""
                ? "No matching skills found"
                : "No teaching skills available yet" ?>
        </h4>

        <p class="text-muted">
            <?= $search !== ""
                ? "Try another skill, student name, or college."
                : "Students can add teaching skills when registering." ?>
        </p>

        <?php if ($search !== ""): ?>
            <a href="find-skills.php" class="btn btn-primary">
                Show All Skills
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

        
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
