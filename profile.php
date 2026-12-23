<?php
session_start();
require_once "db.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Fetch logged-in user's information
$sql = "SELECT id, full_name, email, bio, college, location, created_at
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
// Count the logged-in user's skills
$count_sql = "SELECT COUNT(*) AS total FROM skills WHERE user_id = ?";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();

$count_result = $count_stmt->get_result();
$skill_count = $count_result->fetch_assoc()['total'];

$count_stmt->close();
// Count accepted connections
$connections_count_sql = "
    SELECT COUNT(DISTINCT
        CASE
            WHEN requester_id = ? THEN receiver_id
            ELSE requester_id
        END
    ) AS total
    FROM skill_requests
    WHERE status = 'accepted'
    AND (requester_id = ? OR receiver_id = ?)
";

$connections_count_stmt = $conn->prepare($connections_count_sql);
$connections_count_stmt->bind_param("iii", $user_id, $user_id, $user_id);
$connections_count_stmt->execute();

$connections_count = $connections_count_stmt
    ->get_result()->fetch_assoc()['total'];

$connections_count_stmt->close();
// Count matching students
$matches_sql = "
    SELECT COUNT(DISTINCT teacher.user_id) AS total
    FROM skills AS my_learn
    JOIN skills AS teacher
        ON LOWER(TRIM(my_learn.skill_name)) = LOWER(TRIM(teacher.skill_name))
    WHERE my_learn.user_id = ?
    AND my_learn.skill_type = 'learn'
    AND teacher.skill_type = 'teach'
    AND teacher.user_id != ?
";

$matches_stmt = $conn->prepare($matches_sql);
$matches_stmt->bind_param("ii", $user_id, $user_id);
$matches_stmt->execute();

$matches_count = $matches_stmt->get_result()->fetch_assoc()['total'];
$matches_stmt->close();
// Fetch user's teaching skills and their levels
$levels_sql = "SELECT skill_name, skill_level
               FROM skills
               WHERE user_id = ? AND skill_type = 'teach'
               ORDER BY id DESC";

$levels_stmt = $conn->prepare($levels_sql);
$levels_stmt->bind_param("i", $user_id);
$levels_stmt->execute();
$levels_result = $levels_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | SkillSync</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --primary: #5b7cfa;
            --primary-light: #8b9eff;
            --purple: #8b5cf6;
            --dark: #080b18;
            --card: #101526;
            --card2: #141a2d;
            --white: #ffffff;
            --text: #d8def0;
            --muted: #8d96ad;
            --border: rgba(255,255,255,0.09);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Inter", sans-serif;
            background: var(--dark);
            color: var(--text);
        }

        a {
            text-decoration: none;
        }

        /* NAVBAR */

        .navbar {
            background: rgba(8,11,24,0.94);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid var(--border);
            padding: 17px 0;
        }

        .brand {
            color: white;
            font-size: 23px;
            font-weight: 800;
        }

        .brand i {
            color: #7c8fff;
            margin-right: 7px;
        }

        .nav-link {
            color: #aeb6ca !important;
            font-size: 14px;
            font-weight: 500;
            margin-left: 20px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: white !important;
        }

        .nav-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #5b7cfa, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 13px;
            font-weight: 700;
            margin-left: 25px;
        }

        /* PROFILE HEADER */

        .profile-page {
            padding: 50px 0 80px;
        }

        .profile-header {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #11182d, #101526);
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 38px;
            margin-bottom: 30px;
        }

        .profile-header::before {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(91,124,250,0.12);
            filter: blur(80px);
            top: -150px;
            right: -80px;
        }

        .profile-main {
            position: relative;
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .big-avatar {
            width: 105px;
            height: 105px;
            flex-shrink: 0;
            border-radius: 28px;
            background: linear-gradient(135deg, #5b7cfa, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 800;
            box-shadow: 0 15px 40px rgba(91,124,250,0.25);
        }

        .profile-details h1 {
            color: white;
            font-size: 30px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .profile-details .role {
            color: #aab6ff;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .profile-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        .profile-meta span {
            color: var(--muted);
            font-size: 12px;
        }

        .profile-meta i {
            color: #899aff;
            margin-right: 5px;
        }

        .edit-btn {
            margin-left: auto;
            position: relative;
            padding: 11px 18px;
            border-radius: 10px;
            border: 1px solid rgba(91,124,250,0.35);
            color: #b1bcff;
            background: rgba(91,124,250,0.08);
            font-size: 13px;
            font-weight: 600;
        }

        .edit-btn:hover {
            color: white;
            background: rgba(91,124,250,0.16);
        }

        /* CARDS */

        .card-box {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
        }

        .card-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .card-title h3 {
            color: white;
            font-size: 17px;
            font-weight: 700;
            margin: 0;
        }

        .card-title i {
            color: #8b9eff;
            font-size: 20px;
        }

        /* ABOUT */

        .bio {
            color: #9ba5bb;
            font-size: 13px;
            line-height: 1.8;
        }

        /* SKILLS */

        .skill-tag {
            display: inline-block;
            padding: 9px 13px;
            border-radius: 9px;
            background: rgba(91,124,250,0.11);
            border: 1px solid rgba(91,124,250,0.18);
            color: #c5ceff;
            font-size: 12px;
            margin: 4px 3px;
        }

        .learn-tag {
            background: rgba(139,92,246,0.11);
            border-color: rgba(139,92,246,0.2);
            color: #d8caff;
        }

        /* SKILL LEVEL */

        .skill-item {
            margin-bottom: 18px;
        }

        .skill-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 7px;
        }

        .skill-label span {
            color: #cbd2e5;
            font-size: 12px;
        }

        .skill-label small {
            color: #8b9eff;
            font-size: 11px;
        }

        .progress {
            height: 7px;
            background: #20263a;
            border-radius: 20px;
        }

        .progress-bar {
            background: linear-gradient(90deg, #5b7cfa, #8b5cf6);
            border-radius: 20px;
        }

        /* STATS */

        .stat {
            text-align: center;
            padding: 10px;
        }

        .stat h2 {
            color: white;
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .stat p {
            color: var(--muted);
            font-size: 11px;
            margin: 0;
        }

        /* CONNECTIONS */

        .connection {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid var(--border);
        }

        .connection:last-child {
            border-bottom: none;
        }

        .connection-avatar {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            background: #202944;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aab6ff;
            font-size: 12px;
            font-weight: 700;
        }

        .connection h6 {
            color: white;
            font-size: 12px;
            margin: 0 0 4px;
        }

        .connection p {
            color: var(--muted);
            font-size: 10px;
            margin: 0;
        }

        .view-all {
            display: block;
            text-align: center;
            color: #9baaff;
            font-size: 12px;
            margin-top: 15px;
        }

        /* LOCATION */

        .info-row {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 16px;
        }

        .info-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(91,124,250,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8b9eff;
        }

        .info-row small {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-bottom: 3px;
        }

        .info-row strong {
            color: #d7dcef;
            font-size: 12px;
            font-weight: 500;
        }

        /* FOOTER */

        footer {
            border-top: 1px solid var(--border);
            padding: 25px 0;
            color: var(--muted);
            font-size: 12px;
        }

        /* RESPONSIVE */

        @media (max-width: 991px) {

            .nav-link {
                margin-left: 0;
            }

            .nav-avatar {
                margin-left: 0;
                margin-top: 10px;
            }

            .profile-main {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .edit-btn {
                margin-left: 0;
            }
        }

        @media (max-width: 576px) {

            .profile-page {
                padding-top: 30px;
            }

            .profile-header {
                padding: 25px;
            }

            .big-avatar {
                width: 80px;
                height: 80px;
                border-radius: 20px;
                font-size: 25px;
            }

            .profile-details h1 {
                font-size: 23px;
            }

            .profile-main {
                gap: 17px;
            }
        }
    </style>
</head>

<body>


<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

    <div class="container">

        <a class="brand" href="index.html">
            <i class="bi bi-stars"></i>SkillSync
        </a>

        <button class="navbar-toggler bg-light"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="find-skills.php">
                        Find Skills
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="students.php">
                        Students
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.html#how-it-works">
                        How It Works
                    </a>
                </li>

                <li class="nav-item">
                    <a href="profile.php">
                       <div class="nav-avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                       </div>
                    </a>
                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- PROFILE -->

<section class="profile-page">

    <div class="container">


        <!-- PROFILE HEADER -->

        <div class="profile-header">

            <div class="profile-main">

                <div class="big-avatar">
                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                </div>

                <div class="profile-details">

                    <h1><?= htmlspecialchars($user['full_name']) ?></h1>

                    <div class="role">
                        BCA Student · SkillSync Member
                    </div>

                    <div class="profile-meta">

                        <span>
                            <i class="bi bi-building"></i>
                            <?= htmlspecialchars($user['college'] ?? 'College not added') ?>
                        </span>

                        <span>
                            <i class="bi bi-geo-alt"></i>
                            <?= htmlspecialchars($user['location'] ?? 'Location not added') ?>
                        </span>

                        <span>
                            <i class="bi bi-calendar3"></i>
                           Joined <?= date('Y', strtotime($user['created_at'])) ?>
                        </span>

                    </div>

                </div>

                <a href="edit-profile.php" class="edit-btn">Edit Profile</a>

            </div>

        </div>


        <!-- MAIN CONTENT -->

        <div class="row g-4">


            <!-- LEFT -->

            <div class="col-lg-8">


                <!-- ABOUT -->

                <div class="card-box mb-4">

                    <div class="card-title">

                        <h3>About Me</h3>

                        <i class="bi bi-person"></i>

                    </div>

                    <p class="bio">
                        <?= !empty($user['bio'])
                        ? nl2br(htmlspecialchars($user['bio']))
                        : 'No bio added yet.' ?>
                    </p>

                </div>


                <!-- TEACH -->

                <div class="card-box mb-4">

                    <div class="card-title">

                        <h3>Skills I Can Teach</h3>

                        <i class="bi bi-lightbulb"></i>

                    </div>
                    <?php
                    $teach_sql = "SELECT skill_name FROM skills
                    WHERE user_id = ? AND skill_type = 'teach'
                    ORDER BY id DESC";
                    $teach_stmt = $conn->prepare($teach_sql);
                    $teach_stmt->bind_param("i", $user_id);
                    $teach_stmt->execute();
                    $teach_result = $teach_stmt->get_result();
                    ?>
                    <?php if ($teach_result->num_rows > 0): ?>
                        <?php while ($skill = $teach_result->fetch_assoc()): ?>
                            <span class="skill-tag">
                                <?= htmlspecialchars($skill['skill_name']) ?>
                            </span>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <p class="bio">No teaching skills added yet.</p>
                                <?php endif; ?>
                                <?php $teach_stmt->close(); ?>
                </div>


                <!-- LEARN -->

                <div class="card-box mb-4">

                    <div class="card-title">

                        <h3>Skills I Want to Learn</h3>

                        <i class="bi bi-book"></i>

                    </div>
                    <?php
                    $learn_sql = "SELECT skill_name FROM skills
                    WHERE user_id = ? AND skill_type = 'learn'
                    ORDER BY id DESC";
                    $learn_stmt = $conn->prepare($learn_sql);
                    $learn_stmt->bind_param("i", $user_id);
                    $learn_stmt->execute();
                    $learn_result = $learn_stmt->get_result();
                    ?>
                    <?php if ($learn_result->num_rows > 0): ?>
                        <?php while ($skill = $learn_result->fetch_assoc()): ?>
                            <span class="skill-tag learn-tag">
                                <?= htmlspecialchars($skill['skill_name']) ?>
                            </span>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <p class="bio">No learning skills added yet.</p>
                                <?php endif; ?>
                                <?php $learn_stmt->close(); 
                                ?>
                </div>


                <!-- SKILL LEVEL -->

                <div class="card-box">

                    <div class="card-title">

                        <h3>My Skill Levels</h3>

                        <i class="bi bi-bar-chart"></i>

                    </div>
                    <?php if ($levels_result->num_rows > 0): ?>

    <?php while ($skill = $levels_result->fetch_assoc()): ?>

        <div class="skill-item">

            <div class="skill-label">

                <span><?= htmlspecialchars($skill['skill_name']) ?></span>

                <small><?= htmlspecialchars($skill['skill_level']) ?></small>

            </div>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <p class="bio">No teaching skills added yet.</p>

<?php endif; ?>

<?php $levels_stmt->close(); ?>


                    
                </div>

            </div>


            <!-- RIGHT -->

            <div class="col-lg-4">


                <!-- STATS -->

                <div class="card-box mb-4">

                    <div class="card-title">

                        <h3>Profile Stats</h3>

                        <i class="bi bi-graph-up"></i>

                    </div>

                    <div class="row">

                        <div class="col-4">

                            <div class="stat">

                                <h2><?= (int) $connections_count ?></h2>

                                <p>Connections</p>

                            </div>

                        </div>

                        <div class="col-4">

                            <div class="stat">

                                <h2><?= (int) $skill_count ?></h2>
                                <p>Skills</p>

                            </div>

                        </div>

                        <div class="col-4">

                            <div class="stat">

                                <h2><?= (int) $matches_count ?></h2>

                                <p>Matches</p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- INFORMATION -->

                <div class="card-box mb-4">

                    <div class="card-title">

                        <h3>My Information</h3>

                        <i class="bi bi-info-circle"></i>

                    </div>


                    <div class="info-row">

                        <div class="info-icon">
                            <i class="bi bi-envelope"></i>
                        </div>

                        <div>

                            <small>Email</small>

                            <strong><?= htmlspecialchars($user['email']) ?></strong>

                        </div>

                    </div>


                    <div class="info-row">

                        <div class="info-icon">
                            <i class="bi bi-building"></i>
                        </div>

                        <div>

                            <small>College</small>

                            <strong><?= htmlspecialchars($user['college'] ?? 'College not added') ?></strong>

                        </div>

                    </div>


                    <div class="info-row">

                        <div class="info-icon">
                            <i class="bi bi-geo-alt"></i>
                        </div>

                        <div>

                            <small>Location</small>

                            <strong><?= htmlspecialchars($user['location'] ?? 'Location not added') ?></strong>

                        </div>

                    </div>

                </div>


                <!-- CONNECTIONS -->
                 <?php
                 $connection_sql = "SELECT DISTINCT u.id, u.full_name
                 FROM skill_requests sr
                 JOIN users u
                 ON u.id = CASE
                 WHEN sr.requester_id = ? THEN sr.receiver_id
                 ELSE sr.requester_id
                 END
                 WHERE sr.status = 'accepted'
                 AND (sr.requester_id = ? OR sr.receiver_id = ?)
                 ORDER BY u.full_name ASC
                 LIMIT 3
                 ";
                 $connection_stmt = $conn->prepare($connection_sql);
                 $connection_stmt->bind_param("iii", $user_id, $user_id, $user_id);
                 $connection_stmt->execute();
                 $connection_result = $connection_stmt->get_result();
                 ?>

                <div class="card-box">

                    <div class="card-title">

                        <h3>My Connections</h3>

                        <i class="bi bi-people"></i>

                    </div>
                    <?php if ($connection_result->num_rows > 0): ?>
                        <?php while ($connection = $connection_result->fetch_assoc()): ?>
                            <div class="connection">
                                <div class="connection-avatar">
                                    <?= strtoupper(substr($connection['full_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h6>
                                        <?= htmlspecialchars($connection['full_name']) ?>
                                    </h6>
                                    <p>SkillSync Member</p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <p class="bio">You don't have any connections yet.</p>
                                <?php endif; ?>
                                <?php $connection_stmt->close(); ?>
                                <a href="students.php" class="view-all">
                                    View all connections →
                                </a>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- FOOTER -->

<footer>

    <div class="container text-center">

        © 2026 SkillSync. Learn. Share. Connect.

    </div>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>