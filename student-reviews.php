
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$sql = "SELECT
            r.rating,
            r.feedback,
            r.created_at,
            reviewer.full_name AS reviewer_name,
            reviewee.full_name AS reviewee_name,
            s.skill_name
        FROM reviews r
        INNER JOIN users reviewer
            ON r.reviewer_id = reviewer.id
        INNER JOIN users reviewee
            ON r.reviewee_id = reviewee.id
        INNER JOIN study_sessions ss
            ON r.session_id = ss.id
        INNER JOIN skill_requests sr
            ON ss.request_id = sr.id
        INNER JOIN skills s
            ON sr.skill_id = s.id
        ORDER BY r.created_at DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load reviews: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reviews | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body style="background-color: #080b18; color: white;">

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>Student Reviews</h1>
            <p style="color: #aab1c5;">See feedback from SkillSync students.</p>
        </div>
        <a href="dashboard.php" class="btn"
   style="background: #5b7cfa; color: white; border-radius: 8px;">
            Dashboard
        </a>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="row g-4">
            <?php while ($review = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm"
     style="background: #0c1020; border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; color: white;">
                        <div class="card-body">
                            <h5>
                                <?= htmlspecialchars($review["reviewee_name"]) ?>
                            </h5>

                            <p class="mb-2">
                                <strong>Skill:</strong>
                                <?= htmlspecialchars($review["skill_name"]) ?>
                            </p>

                            <p class="mb-2">
                                <strong>Rating:</strong>
                                <span class="text-warning">
                                    <?= str_repeat("★", (int) $review["rating"]) ?>
                                    <?= str_repeat("☆", 5 - (int) $review["rating"]) ?>
                                </span>
                                (<?= (int) $review["rating"] ?>/5)
                            </p>

                            <p class="mb-2">
                                <strong>Reviewed by:</strong>
                                <?= htmlspecialchars($review["reviewer_name"]) ?>
                            </p>

                            <?php if (!empty($review["feedback"])): ?>
                                <p class="mb-2">
                                    <strong>Feedback:</strong><br>
                                    <?= nl2br(htmlspecialchars($review["feedback"])) ?>
                                </p>
                            <?php else: ?>
                                <p style="color: #aab1c5;">No written feedback.</p>
                            <?php endif; ?>

                            <small style="color: #aab1c5;">
                                <?= htmlspecialchars(
                                    date("M d, Y", strtotime($review["created_at"]))
                                ) ?>
                            </small>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            No reviews yet. Reviews will appear here after students submit them.
        </div>
    <?php endif; ?>
</div>

</body>
</html>
