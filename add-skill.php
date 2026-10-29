
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$error = "";
$skill_name = "";
$skill_type = "teach";
$description = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $skill_name = trim($_POST["skill_name"] ?? "");
    $skill_type = $_POST["skill_type"] ?? "";
    $description = trim($_POST["description"] ?? "");

    if ($skill_name === "" || strlen($skill_name) > 100) {
        $error = "Enter a skill name of 1–100 characters.";
    } elseif (!in_array($skill_type, ["teach", "learn"], true)) {
        $error = "Please select Teach or Learn.";
    } elseif (strlen($description) > 2000) {
        $error = "Description must be 2000 characters or fewer.";
    } else {
        $sql = "INSERT INTO skills
                    (user_id, skill_name, skill_type, description)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "isss",
            $user_id,
            $skill_name,
            $skill_type,
            $description
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: find-skills.php?added=success");
            exit();
        } else {
            $error = "Unable to save your skill. Please try again.";
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Skill | SkillSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 650px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h1 class="h3 mb-2">Add a Skill</h1>
            <p class="text-muted">
                Share a skill you can teach or one you want to learn.
            </p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="skill_name" class="form-label">Skill name</label>
                    <input type="text" id="skill_name" name="skill_name"
                           class="form-control" maxlength="100" required
                           value="<?= htmlspecialchars($skill_name) ?>"
                           placeholder="e.g. HTML, Graphic Design">
                </div>

                <div class="mb-3">
                    <label for="skill_type" class="form-label">I want to</label>
                    <select id="skill_type" name="skill_type"
                            class="form-select" required>
                        <option value="teach"
                            <?= $skill_type === "teach" ? "selected" : "" ?>>
                            Teach this skill
                        </option>
                        <option value="learn"
                            <?= $skill_type === "learn" ? "selected" : "" ?>>
                            Learn this skill
                        </option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">
                        Description (optional)
                    </label>
                    <textarea id="description" name="description"
                              class="form-control" rows="4" maxlength="2000"
                              placeholder="Describe your skill or learning goal..."><?= htmlspecialchars($description) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Skill
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    Cancel
                </a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
