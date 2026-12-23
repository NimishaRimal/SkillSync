<?php
require_once "db.php";

$search = trim($_GET["search"] ?? "");
$category = trim($_GET["category"] ?? "");
$skill = trim($_GET["skill"] ?? "");

$valid_categories = [
    "Programming",
    "Design",
    "Marketing",
    "Business"
];

if (!in_array($category, $valid_categories, true)) {
    $category = "";
}

$sql = "SELECT
            users.id,
            users.full_name,
            users.college,
            users.location,
            GROUP_CONCAT(
                DISTINCT CASE
                    WHEN skills.skill_type = 'teach'
                    THEN skills.skill_name
                END SEPARATOR ', '
            ) AS teach_skills,
            GROUP_CONCAT(
                DISTINCT CASE
                    WHEN skills.skill_type = 'learn'
                    THEN skills.skill_name
                END SEPARATOR ', '
            ) AS learn_skills
        FROM users
        LEFT JOIN skills ON users.id = skills.user_id
        WHERE (
            users.full_name LIKE ?
            OR users.college LIKE ?
            OR users.location LIKE ?
            OR users.id IN (
                SELECT user_id
                FROM skills
                WHERE skill_name LIKE ?
            )
        )
        AND (
            ? = ''
            OR users.id IN (
                SELECT user_id
                FROM skills
                WHERE skill_category = ?
            )
        )
        AND (
            ? = ''
            OR users.id IN (
                SELECT user_id
                FROM skills
                WHERE skill_name = ?
            )
        )
        GROUP BY users.id, users.full_name, users.college, users.location
        ORDER BY users.id DESC";

$searchTerm = "%" . $search . "%";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssssss",
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $category,
    $category,
    $skill,
    $skill
);

$stmt->execute();
$result = $stmt->get_result();

$skillsQuery = $conn->query(
    "SELECT DISTINCT skill_name
     FROM skills
     WHERE skill_name <> ''
     ORDER BY skill_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Students | SkillSync</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/style.css">

    <style>

        /* ================= STUDENTS PAGE ================= */

        .students-page {
            min-height: 100vh;
            background: #0c1020;
            padding-bottom: 100px;
        }

        .students-hero {
            padding: 85px 0 65px;
            text-align: center;
            background:
                radial-gradient(
                    circle at 50% 0%,
                    rgba(91,124,250,.16),
                    transparent 45%
                ),
                #080b18;
        }

        .students-hero h1 {
            color: white;
            font-size: clamp(42px, 5vw, 64px);
            font-weight: 800;
            letter-spacing: -2.5px;
            margin-bottom: 18px;
        }

        .students-hero h1 span {
            background: linear-gradient(100deg,#6f8cff,#9b7bff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .students-hero p {
            max-width: 600px;
            margin: auto;
            color: #8d96ad;
            font-size: 15px;
            line-height: 1.8;
        }

        /* ================= FILTER BAR ================= */

        .student-filter {
            margin-top: 45px;
            padding: 15px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 16px;
            background: #111729;
        }

        .student-search {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .student-search i {
            position: absolute;
            left: 17px;
            top: 50%;
            transform: translateY(-50%);
            color: #707b94;
        }

         .student-search input {
            flex: 1;
            min-width: 0;
            width: auto;
            height: 48px;
            padding: 0 18px 0 45px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            background: #0c1020;
            color: white;
            font-size: 12px;
        }
        .student-search button {
            height: 48px;
            padding: 0 18px;
            border: none;
            border-radius: 10px;
            background: #5b7cfa;
            color: white;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
        }

.student-search button:hover {
    background: #6e8cff;
}

        .student-search input::placeholder {
            color: #626d85;
        }

        .student-filter select {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            background: #0c1020;
            color: #9ca6bd;
            font-size: 12px;
        }

        .student-filter select:focus,
        .student-search input:focus {
            border-color: rgba(91,124,250,.45);
        }

        /* ================= STUDENTS LIST ================= */

        .students-list {
            padding-top: 65px;
        }

        .students-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .students-heading h2 {
            color: white;
            font-size: 24px;
            font-weight: 700;
            margin: 0;
        }

        .students-heading span {
            color: #707b94;
            font-size: 11px;
        }

        /* ================= STUDENT CARD ================= */

        .student-card {
            height: 100%;
            padding: 25px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 18px;
            background: #111729;
            transition: .3s ease;
        }

        .student-card:hover {
            transform: translateY(-7px);
            border-color: rgba(91,124,250,.3);
            box-shadow: 0 20px 45px rgba(0,0,0,.25);
        }

        .student-top {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 22px;
        }

        .student-avatar {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            color: white;
            background: linear-gradient(
                135deg,
                #6b8aff,
                #956eff
            );
            font-size: 13px;
            font-weight: 700;
        }

        .student-info {
            flex: 1;
        }

        .student-info h3 {
            color: white;
            font-size: 15px;
            font-weight: 600;
            margin: 0 0 5px;
        }

        .student-info p {
            color: #707b94;
            font-size: 10px;
            margin: 0;
        }

        .online-status {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 10px #4ade80;
        }

        .student-location {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 17px;
            color: #69748c;
            font-size: 10px;
        }

        .student-location i {
            color: #758cff;
        }

        /* Skills */

        .student-label {
            color: #626d85;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .student-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-bottom: 20px;
        }

        .student-skill {
            padding: 6px 9px;
            border-radius: 7px;
            background: rgba(91,124,250,.1);
            color: #9aabff;
            font-size: 9px;
        }

        .student-skill.learn {
            background: rgba(139,92,246,.1);
            color: #b49bff;
        }

        /* Bottom */

        .student-bottom {
            display: flex;
            gap: 9px;
            padding-top: 18px;
            border-top: 1px solid rgba(255,255,255,.07);
        }

        .profile-btn {
            flex: 1;
            padding: 10px;
            text-align: center;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 9px;
            color: #aab3c8;
            font-size: 10px;
            font-weight: 600;
            transition: .25s;
        }

        .profile-btn:hover {
            color: white;
            background: rgba(255,255,255,.05);
        }

        .connect-btn-small {
            flex: 1;
            padding: 10px;
            text-align: center;
            border-radius: 9px;
            color: white;
            background: #5b7cfa;
            font-size: 10px;
            font-weight: 600;
            transition: .25s;
        }

        .connect-btn-small:hover {
            color: white;
            background: #6e8cff;
            transform: translateY(-2px);
        }

        @media (max-width: 576px) {

            .students-hero {
                padding: 65px 0 50px;
            }

            .students-hero h1 {
                font-size: 42px;
            }

            .students-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }

        }

    </style>

</head>

<body>


    <!-- ================= NAVBAR ================= -->

    <nav class="navbar navbar-expand-lg skillsync-navbar">

        <div class="container">

            <a class="navbar-brand skillsync-logo" href="index.html">

                <span class="logo-mark">
                    <i class="bi bi-stars"></i>
                </span>

                <span>
                    Skill<span>Sync</span>
                </span>

            </a>


            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar">

                <i class="bi bi-list"></i>

            </button>


            <div class="collapse navbar-collapse" id="mainNavbar">

                <ul class="navbar-nav mx-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="index.html">
                            Home
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="find-skills.php">
                            Find Skills
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link active" href="students.php">
                            Students
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="index.html#how-it-works">
                            How It Works
                        </a>
                    </li>

                </ul>


                <div class="navbar-actions">

                    <a href="login.php" class="login-btn">
                        Log in
                    </a>

                    <a href="register.php" class="nav-cta">
                        Get Started
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </nav>


    <!-- ================= MAIN ================= -->

    <main class="students-page">


        <!-- HERO -->

        <section class="students-hero">

            <div class="container">

                <span class="section-label">
                    STUDENT COMMUNITY
                </span>

                <h1>
                    Meet students.
                    <span>Share skills.</span>
                </h1>

                <p>
                    Find students who can teach what you want to learn
                    and discover people who want to learn what you know.
                </p>


                <!-- FILTER -->
                 <div class="student-filter">
    <form method="GET" action="students.php">
        <div class="row g-2">

            <div class="col-lg-6">
                <div class="student-search">
                    <i class="bi bi-search"></i>
                    <input
                        type="text"
                        name="search"
                        placeholder="Search students or skills..."
                        value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="search-btn">Search</button>
                </div>
            </div>

            <div class="col-lg-3">
                <select name="category" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="Programming" <?= $category === "Programming" ? "selected" : "" ?>>Programming</option>
                    <option value="Design" <?= $category === "Design" ? "selected" : "" ?>>Design</option>
                    <option value="Marketing" <?= $category === "Marketing" ? "selected" : "" ?>>Marketing</option>
                    <option value="Business" <?= $category === "Business" ? "selected" : "" ?>>Business</option>
                </select>
            </div>

            <div class="col-lg-3">
                <select name="skill" onchange="this.form.submit()">
    <option value="">All Skills</option>

    <?php while ($skillRow = $skillsQuery->fetch_assoc()): ?>
        <option
            value="<?= htmlspecialchars($skillRow["skill_name"]) ?>"
            <?= $skill === $skillRow["skill_name"] ? "selected" : "" ?>>
            <?= htmlspecialchars($skillRow["skill_name"]) ?>
        </option>
    <?php endwhile; ?>
</select>
            </div>

        </div>
    </form>
</div>

                

                    
            </div>

        </section>


        <!-- STUDENT LIST -->

        <section class="students-list">

            <div class="container">


                <div class="students-heading">

                    <h2>
                        Students you may like
                    </h2>

                    <span>
                         <?= $result->num_rows ?> students found
                    </span>

                </div>

<div class="row g-4">

    <?php if ($result->num_rows > 0): ?>

        <?php while ($student = $result->fetch_assoc()): ?>

            <?php
            $nameParts = preg_split('/\s+/', trim($student["full_name"]));
            $initials = strtoupper(
                substr($nameParts[0], 0, 1) .
                (count($nameParts) > 1 ? substr(end($nameParts), 0, 1) : "")
            );
            ?>

            <div class="col-md-6 col-lg-4">

                <div class="student-card">

                    <div class="student-top">

                        <div class="student-avatar">
                            <?= htmlspecialchars($initials) ?>
                        </div>

                        <div class="student-info">
                            <h3>
                                <?= htmlspecialchars($student["full_name"]) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($student["college"] ?? "Student") ?>
                            </p>
                        </div>

                    </div>

                    <div class="student-location">
                        <i class="bi bi-geo-alt"></i>
                        <?= htmlspecialchars($student["location"] ?? "Location not added") ?>
                    </div>

                    <div class="student-label">Can teach</div>

                    <div class="student-skills">

                        <?php if (!empty($student["teach_skills"])): ?>

                            <?php foreach (explode(", ", $student["teach_skills"]) as $skill): ?>
                                <span class="student-skill">
                                    <?= htmlspecialchars($skill) ?>
                                </span>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <span class="student-skill">No skills added yet</span>

                        <?php endif; ?>

                    </div>

                    <div class="student-label">Wants to learn</div>

                    <div class="student-skills">

                        <?php if (!empty($student["learn_skills"])): ?>

                            <?php foreach (explode(", ", $student["learn_skills"]) as $skill): ?>
                                <span class="student-skill learn">
                                    <?= htmlspecialchars($skill) ?>
                                </span>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <span class="student-skill learn">No skills added yet</span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="col-12 text-center py-5">
            <h4>No students found</h4>
            <p>Try another student name or skill.</p>
        </div>

    <?php endif; ?>

</div>



                

                        

                    

                

            </div>

        </section>

    </main>


    <!-- ================= FOOTER ================= -->

    <footer class="footer">

        <div class="container">

            <div class="footer-top">

                <div>

                    <a class="skillsync-logo" href="index.html">

                        <span class="logo-mark">
                            <i class="bi bi-stars"></i>
                        </span>

                        <span>
                            Skill<span>Sync</span>
                        </span>

                    </a>

                    <p>
                        Learn. Share. Connect.
                    </p>

                </div>


                <div class="footer-links">

                    <a href="index.html">Home</a>
                    <a href="find-skills.php">Skills</a>
                    <a href="students.php">Students</a>
                    <a href="index.html#how-it-works">
                        How It Works
                    </a>

                </div>

            </div>


            <div class="footer-bottom">

                <span>
                    © 2026 SkillSync. All rights reserved.
                </span>

                <span>
                    Built for students, by students.
                </span>

            </div>

        </div>

    </footer>


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <script src="js/script.js"></script>

</body>

</html>