
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$sql = "SELECT id, skill_name, skill_type, skill_level, description
        FROM skills
        WHERE user_id = ?
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Skills - SkillSync</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #080b18;
            color: #ffffff;
            margin: 0;
            padding: 30px 16px;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        h1 {
    color: #8b9cff;
    font-size: 32px;
    font-weight: 700;
}

.skill-card h2 {
    color: #ffffff;
    font-size: 22px;
    margin-bottom: 12px;
}

        .skill-card {
    background: #0c1020;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    padding: 24px;
    margin: 18px 0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

        .type {
            color: #a5b4fc;
            text-transform: capitalize;
        }

       .description {
    color: #aab1c5;
    line-height: 1.6;
}

       a {
    color: #a78bfa;
    text-decoration: none;
}

a:hover {
    color: #c4b5fd;
    text-decoration: underline;
}

        .add-link {
    display: inline-block;
    background: #5b7cfa;
    color: white;
    padding: 11px 18px;
    border-radius: 8px;
    margin: 10px 0;
    font-weight: 600;
    transition: 0.2s;
}

.add-link:hover {
    background: #4968e8;
    color: white;
    text-decoration: none;
}

        .empty {
            color: #cbd5e1;
            padding: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>My Skills</h1>
        <p style="color: #aab1c5;">
    View the skills you have added to SkillSync.
</p>

        <a class="add-link" href="add-skill.php">+ Add New Skill</a>
        <p style="margin-top: 15px;">
    <a href="dashboard.php" style="color: #a78bfa;">
        ← Back to Dashboard
    </a>
</p>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($skill = $result->fetch_assoc()): ?>
                <div class="skill-card">
                    <h2>
                        <?= htmlspecialchars($skill["skill_name"]) ?>
                    </h2>

                    <p class="type">
                        <?= htmlspecialchars($skill["skill_type"]) ?>
                    </p>
                    <p>Skill Level: <?= htmlspecialchars($skill["skill_level"]) ?></p>

                    <p class="description">
                        <?= htmlspecialchars(
                            $skill["description"] ?? ""
                        ) ?>
                    </p>

                    <p>Skill ID: <?= (int) $skill["id"] ?></p>
                    <a
    href="edit-skill.php?id=<?= (int) $skill['id'] ?>"
    style="display: inline-block; background: #5b7cfa;
           color: white; padding: 8px 14px;
           border-radius: 7px; margin-bottom: 10px;">
    Edit Skill
</a>
                    <form action="delete-skill.php" method="POST"
                    onsubmit="return confirm('Are you sure you want to delete this skill?');">
                    <input type="hidden" name="skill_id"
                    value="<?= (int) $skill['id'] ?>">
                    <button
    type="submit"
    style="background: #dc2626; color: white; border: none;
           padding: 8px 14px; border-radius: 7px; cursor: pointer;">
    Delete Skill
</button>
                </form>

                </div>
            <?php endwhile; ?>

        <?php else: ?>

            <p class="empty">
                You haven't added any skills yet.
            </p>

        <?php endif; ?>

    </div>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
