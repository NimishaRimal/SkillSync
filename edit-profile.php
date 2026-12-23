
<?php
session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$error = "";

// Update profile when form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $college = trim($_POST["college"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $bio = trim($_POST["bio"] ?? "");

    if ($full_name === "") {
        $error = "Name is required.";
    } else {
        $sql = "UPDATE users
                SET full_name = ?, college = ?, location = ?, bio = ?
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssi",
            $full_name,
            $college,
            $location,
            $bio,
            $user_id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: profile.php?updated=1");
            exit();
        } else {
            $error = "Profile update failed. Please try again.";
        }

        $stmt->close();
    }
}

// Fetch current profile information
$sql = "SELECT full_name, college, location, bio
        FROM users
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("User profile not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | SkillSync</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #080b18;
            color: white;
            font-family: Arial, sans-serif;
        }

        .edit-container {
            max-width: 650px;
            margin: 60px auto;
            padding: 30px;
            background: #151a2e;
            border-radius: 15px;
        }

        .form-control {
            background: #080b18;
            color: white;
            border: 1px solid #343b55;
        }

        .form-control:focus {
            background: #080b18;
            color: white;
            border-color: #5b7cfa;
            box-shadow: none;
        }

        label {
            margin-bottom: 8px;
        }

        .save-btn {
            background: #5b7cfa;
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 8px;
        }

        .save-btn:hover {
            background: #8b5cf6;
        }
    </style>
</head>

<body>

<div class="edit-container">

    <h2 class="mb-4">Edit Your Profile</h2>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label>Full Name</label>
            <input type="text" name="full_name"
                   class="form-control"
                   value="<?= htmlspecialchars($user['full_name']) ?>"
                   required>
        </div>

        <div class="mb-3">
            <label>College</label>
            <input type="text" name="college"
                   class="form-control"
                   value="<?= htmlspecialchars($user['college'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>Location</label>
            <input type="text" name="location"
                   class="form-control"
                   value="<?= htmlspecialchars($user['location'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>About Me / Bio</label>
            <textarea name="bio" class="form-control" rows="4"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="save-btn">
            Save Changes
        </button>

        <a href="profile.php" class="btn btn-secondary ms-2">
            Cancel
        </a>

    </form>

</div>

</body>
</html>

