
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
$skill_level = "Beginner";
$skill_category = "";
$description = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $skill_name = trim($_POST["skill_name"] ?? "");
    $skill_type = $_POST["skill_type"] ?? "";
    $skill_level = $_POST["skill_level"] ?? "Beginner";
    $skill_category = $_POST["skill_category"] ?? "";
    $description = trim($_POST["description"] ?? "");

    $valid_categories = [
        "Programming",
        "Design",
        "Marketing",
        "Business"
    ];

    if ($skill_name === "" || strlen($skill_name) > 100) {
        $error = "Enter a skill name of 1–100 characters.";
    } elseif (!in_array($skill_type, ["teach", "learn"], true)) {
        $error = "Please select Teach or Learn.";
    } elseif (!in_array($skill_level, ["Beginner", "Intermediate", "Advanced"], true)) {
        $error = "Please select a valid skill level.";
    } elseif (!in_array($skill_category, $valid_categories, true)) {
        $error = "Please select a valid skill category.";
    } elseif (strlen($description) > 2000) {
        $error = "Description must be 2000 characters or fewer.";
    } else {

        $sql = "INSERT INTO skills
            (user_id, skill_name, skill_category, skill_type, skill_level, description)
            VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "isssss",
            $user_id,
            $skill_name,
            $skill_category,
            $skill_type,
            $skill_level,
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
    }

    .form-select option {
        background-color: #0c1020;
        color: white;
    }
</style>
</head>
<body style="background-color: #080b18; color: white;">
<div class="container py-5" style="max-width: 650px;">
    <div class="card border-0 shadow-sm"
     style="background: #0c1020; border-radius: 16px; color: white;">
        <div class="card-body p-4">
            <h1 class="h3 mb-2">Add a Skill</h1>
           <p style="color: #aab1c5;">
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
    <label for="skill_category" class="form-label">Skill Category</label>

    <select id="skill_category" name="skill_category"
            class="form-select" required>

        <option value="">Select Category</option>

        <option value="Programming"
            <?= $skill_category === "Programming" ? "selected" : "" ?>>
            Programming
        </option>

        <option value="Design"
            <?= $skill_category === "Design" ? "selected" : "" ?>>
            Design
        </option>

        <option value="Marketing"
            <?= $skill_category === "Marketing" ? "selected" : "" ?>>
            Marketing
        </option>

        <option value="Business"
            <?= $skill_category === "Business" ? "selected" : "" ?>>
            Business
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
                <div class="mb-3">
                    <label for="skill_level" class="form-label">Skill level</label>
                    <select id="skill_level" name="skill_level" class="form-select" required>
                        <option value="Beginner" <?= $skill_level === "Beginner" ? "selected" : "" ?>>Beginner</option>
                        <option value="Intermediate" <?= $skill_level === "Intermediate" ? "selected" : "" ?>>Intermediate</option>
                        <option value="Advanced" <?= $skill_level === "Advanced" ? "selected" : "" ?>>Advanced</option>
                    </select>
                </div>

                <button type="submit" class="btn"
        style="background: #5b7cfa; color: white; border: none; border-radius: 8px; padding: 10px 22px;">
    Save Skill
</button>

<a href="dashboard.php" class="btn"
   style="border: 1px solid #8b5cf6; color: #c4b5fd; border-radius: 8px; padding: 10px 22px;">
    Cancel
</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
