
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
            skills.skill_name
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
<body class="bg-light">

<div class="container py-5">
    <h1 class="mb-2">Find Skills</h1>
    <p class="text-muted">Discover skills taught by other students.</p>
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

        <button type="submit" class="btn btn-primary">
            Search
        </button>
    </div>
   </form>


    <div class="row g-4">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($student = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">
                                <?= htmlspecialchars($student["skill_name"]) ?>
                            </h5>

                            <p class="mb-1">
                                <strong>Student:</strong>
                                <?= htmlspecialchars($student["full_name"]) ?>
                            </p>

                            <p class="mb-1">
                                <strong>College:</strong>
                                <?= htmlspecialchars($student["college"] ?? "") ?>
                            </p>

                            <p class="text-muted mb-0">
                                <?= htmlspecialchars($student["location"] ?? "") ?>
                            </p>
                            <form method="POST" action="request-skill.php" class="mt-3">
                                <input
                                type="hidden"
                                name="skill_id"
                                value="<?= (int)$student["skill_id"] ?>"
                                >
                                <form method="POST" action="request-skill.php" class="mt-3">
                                    <input
                                    type="hidden"
                                    name="skill_id"
                                    value="<?= (int)$student["skill_id"] ?>"
                                    >
                                    <button type="submit" class="btn btn-primary">
                                        Request to Learn
                                    </button>
                                </form>

                               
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
