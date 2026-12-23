
<?php
session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

// Get skill ID
$skill_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$skill_id) {
    die("Invalid skill ID.");
}

// Fetch only the logged-in user's skill
$sql = "SELECT * FROM skills WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $skill_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$skill = $result->fetch_assoc();
$stmt->close();

if (!$skill) {
    die("Skill not found or you are not allowed to edit it.");
}

$error = "";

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
        $error = "Please enter a valid skill name.";
    } elseif (!in_array($skill_type, ["teach", "learn"], true)) {
        $error = "Please select a valid skill type.";
    } elseif (!in_array($skill_level, ["Beginner", "Intermediate", "Advanced"], true)) {
        $error = "Please select a valid skill level.";
    } elseif (!in_array($skill_category, $valid_categories, true)) {
        $error = "Please select a valid skill category.";
    } elseif (strlen($description) > 2000) {
        $error = "Description must be 2000 characters or fewer.";
    } else {

        $update_sql = "UPDATE skills
            SET skill_name = ?,
                skill_category = ?,
                skill_type = ?,
                skill_level = ?,
                description = ?
            WHERE id = ? AND user_id = ?";

        $update_stmt = $conn->prepare($update_sql);

        $update_stmt->bind_param(
            "sssssii",
            $skill_name,
            $skill_category,
            $skill_type,
            $skill_level,
            $description,
            $skill_id,
            $user_id
        );

        if ($update_stmt->execute()) {
            $update_stmt->close();
            header("Location: my-skills.php?updated=success");
            exit();
        } else {
            $error = "Unable to update skill. Please try again.";
            $update_stmt->close();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Skill - SkillSync</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #080b18;
            color: white;
            padding: 30px 16px;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: #141a2e;
            padding: 25px;
            border-radius: 12px;
        }

        input, select, textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            margin: 8px 0 18px;
            border-radius: 7px;
            border: 1px solid #394365;
            background: #080b18;
            color: white;
        }

        button {
            background: #5b7cfa;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        a {
            color: #a5b4fc;
            text-decoration: none;
        }

        .error {
            color: #ff8080;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Edit Skill</h1>
    <p>Update your skill information.</p>

    <?php if ($error !== ""): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

<form method="POST">

    <label>Skill Name</label>
    <input
        type="text"
        name="skill_name"
        value="<?= htmlspecialchars($skill["skill_name"]) ?>"
        required
    >

    <label>Skill Type</label>
    <select name="skill_type" required>
        <option value="teach"
            <?= $skill["skill_type"] === "teach" ? "selected" : "" ?>>
            Teach
        </option>

        <option value="learn"
            <?= $skill["skill_type"] === "learn" ? "selected" : "" ?>>
            Learn
        </option>
    </select>

    <label>Skill Category</label>
    <select name="skill_category" required>

        <option value="">Select Category</option>

        <option value="Programming"
            <?= ($skill["skill_category"] ?? "") === "Programming" ? "selected" : "" ?>>
            Programming
        </option>

        <option value="Design"
            <?= ($skill["skill_category"] ?? "") === "Design" ? "selected" : "" ?>>
            Design
        </option>

        <option value="Marketing"
            <?= ($skill["skill_category"] ?? "") === "Marketing" ? "selected" : "" ?>>
            Marketing
        </option>

        <option value="Business"
            <?= ($skill["skill_category"] ?? "") === "Business" ? "selected" : "" ?>>
            Business
        </option>

    </select>

    <label>Description</label>
    <textarea name="description" rows="4"><?= htmlspecialchars($skill["description"] ?? "") ?></textarea>

    <label>Skill Level</label>
    <select name="skill_level" required>
        <option value="Beginner"
            <?= $skill["skill_level"] === "Beginner" ? "selected" : "" ?>>
            Beginner
        </option>

        <option value="Intermediate"
            <?= $skill["skill_level"] === "Intermediate" ? "selected" : "" ?>>
            Intermediate
        </option>

        <option value="Advanced"
            <?= $skill["skill_level"] === "Advanced" ? "selected" : "" ?>>
            Advanced
        </option>
    </select>

    <button type="submit">Update Skill</button>

</form>


    <p><a href="my-skills.php">← Back to My Skills</a></p>

</div>

</body>
</html>
