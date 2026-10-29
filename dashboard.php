<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | SkillSync</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --primary: #5b7cfa;
            --primary-light: #8b9eff;
            --purple: #8b5cf6;
            --dark: #080b18;
            --dark-card: #101526;
            --dark-card-2: #141a2d;
            --white: #ffffff;
            --text: #d8def0;
            --muted: #8d96ad;
            --border: rgba(255,255,255,0.09);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Inter", sans-serif;
            background: #080b18;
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
            font-size: 23px;
            font-weight: 800;
            color: white;
        }

        .brand i {
            color: #7c8fff;
            margin-right: 7px;
        }

        .nav-link {
            color: #aeb6ca !important;
            font-size: 14px;
            font-weight: 500;
            margin-left: 18px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: white !important;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-left: 25px;
            color: white;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        /* DASHBOARD */

        .dashboard {
            padding: 45px 0 70px;
        }

        .welcome {
            margin-bottom: 35px;
        }

        .welcome h1 {
            color: white;
            font-size: 31px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .welcome p {
            color: var(--muted);
            margin: 0;
        }

        .welcome span {
            color: var(--primary-light);
        }

        /* STAT CARDS */

        .stat-card {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 23px;
            height: 100%;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(91,124,250,0.4);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(91,124,250,0.13);
            color: #8b9eff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin-bottom: 18px;
        }

        .stat-card h3 {
            color: white;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .stat-card p {
            color: var(--muted);
            margin: 0;
            font-size: 13px;
        }

        /* SECTION */

        .section-title {
            color: white;
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        /* PROFILE */

        .profile-card {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
        }

        .profile-top {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 23px;
        }

        .profile-avatar {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            background: linear-gradient(135deg, #5b7cfa, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
            font-weight: 800;
        }

        .profile-top h4 {
            color: white;
            font-size: 17px;
            margin: 0 0 5px;
        }

        .profile-top p {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }

        .progress {
            height: 8px;
            background: #20263a;
            border-radius: 20px;
        }

        .progress-bar {
            background: linear-gradient(90deg, #5b7cfa, #8b5cf6);
            border-radius: 20px;
        }

        .completion {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .completion span {
            font-size: 13px;
            color: var(--muted);
        }

        .completion strong {
            color: #9baaff;
        }

        .edit-profile {
            display: block;
            text-align: center;
            margin-top: 20px;
            padding: 11px;
            border: 1px solid rgba(91,124,250,0.35);
            border-radius: 10px;
            color: #aab6ff;
            font-size: 13px;
            font-weight: 600;
        }

        .edit-profile:hover {
            background: rgba(91,124,250,0.1);
            color: white;
        }

        /* SKILLS */

        .skills-box {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
            height: 100%;
        }

        .skill-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .skill-heading h4 {
            color: white;
            font-size: 16px;
            margin: 0;
        }

        .skill-heading i {
            color: #8b9eff;
        }

        .skill-tag {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 9px;
            margin: 4px;
            font-size: 12px;
            color: #cbd3ff;
            background: rgba(91,124,250,0.12);
            border: 1px solid rgba(91,124,250,0.18);
        }

        .learn-tag {
            color: #d8caff;
            background: rgba(139,92,246,0.12);
            border-color: rgba(139,92,246,0.2);
        }

        /* STUDENT MATCH */

        .student-card {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px;
            transition: 0.3s;
        }

        .student-card:hover {
            transform: translateY(-4px);
            border-color: rgba(91,124,250,0.35);
        }

        .student-info {
            display: flex;
            gap: 13px;
            align-items: center;
            margin-bottom: 15px;
        }

        .student-avatar {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }

        .student-info h5 {
            color: white;
            font-size: 14px;
            margin: 0 0 4px;
        }

        .student-info p {
            color: var(--muted);
            font-size: 11px;
            margin: 0;
        }

        .match {
            font-size: 11px;
            color: #9baaff;
            background: rgba(91,124,250,0.1);
            display: inline-block;
            padding: 5px 9px;
            border-radius: 7px;
            margin-bottom: 12px;
        }

        .connect-btn {
            display: block;
            width: 100%;
            text-align: center;
            padding: 9px;
            border-radius: 9px;
            background: linear-gradient(135deg, #5b7cfa, #765cf6);
            color: white;
            font-size: 12px;
            font-weight: 600;
        }

        .connect-btn:hover {
            color: white;
            opacity: 0.9;
        }

        /* REQUEST */

        .request-card {
            background: linear-gradient(145deg, #11172a, #0d1221);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px;
        }

        .request {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding-bottom: 17px;
            margin-bottom: 17px;
            border-bottom: 1px solid var(--border);
        }

        .request:last-child {
            border: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }

        .request-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .request-avatar {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #202944;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aab6ff;
            font-weight: 700;
        }

        .request-user h6 {
            color: white;
            margin: 0 0 3px;
            font-size: 13px;
        }

        .request-user p {
            color: var(--muted);
            margin: 0;
            font-size: 11px;
        }

        .request-actions {
            display: flex;
            gap: 7px;
        }

        .accept,
        .decline {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: transparent;
            color: #9baaff;
        }

        .accept:hover {
            background: rgba(91,124,250,0.15);
        }

        .decline {
            color: #a0a6b6;
        }

        /* QUICK ACTIONS */

        .quick-action {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 10px;
            color: var(--text);
            transition: 0.3s;
        }

        .quick-action:hover {
            background: rgba(255,255,255,0.03);
            color: white;
            transform: translateX(3px);
        }

        .quick-action i {
            color: #8b9eff;
            font-size: 18px;
        }

        .quick-action span {
            font-size: 13px;
            font-weight: 500;
        }

        /* RESPONSIVE */

        @media (max-width: 991px) {
            .nav-link {
                margin-left: 0;
            }

            .profile-btn {
                margin-left: 0;
                margin-top: 10px;
            }
        }

        @media (max-width: 576px) {
            .dashboard {
                padding-top: 30px;
            }

            .welcome h1 {
                font-size: 25px;
            }

            .request {
                align-items: flex-start;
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
                    <a class="nav-link active" href="dashboard.html">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="skills.html">
                        Find Skills
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="students.html">
                        Students
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.html#how-it-works">
                        How It Works
                    </a>
                </li>

                <li class="nav-item">
                    <a class="profile-btn" href="#">
                        <div class="avatar">NS</div>
                        <span>My Profile</span>
                    </a>
                </li>

            </ul>

        </div>
    </div>
</nav>


<!-- DASHBOARD -->

<section class="dashboard">

    <div class="container">

        <!-- Welcome -->

        <div class="welcome">
            <h1>Welcome back, <span>Student!</span> 👋</h1>
            <p>Here’s what’s happening with your SkillSync account.</p>
        </div>


        <!-- STATS -->

        <div class="row g-4 mb-5">

            <div class="col-md-4">
                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>

                    <h3>24</h3>
                    <p>My Connections</p>

                </div>
            </div>


            <div class="col-md-4">
                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-lightbulb"></i>
                    </div>

                    <h3>8</h3>
                    <p>Skills Added</p>

                </div>
            </div>


            <div class="col-md-4">
                <div class="stat-card">

                    <div class="stat-icon">
                        <i class="bi bi-person-plus"></i>
                    </div>

                    <h3>5</h3>
                    <p>Pending Requests</p>

                </div>
            </div>

        </div>


        <!-- PROFILE + SKILLS -->

        <div class="row g-4 mb-5">

            <div class="col-lg-4">

                <h3 class="section-title">My Profile</h3>

                <div class="profile-card">

                    <div class="profile-top">

                        <div class="profile-avatar">
                            NS
                        </div>

                        <div>
                            <h4>Student Name</h4>
                            <p>BCA Student</p>
                        </div>

                    </div>

                    <div class="completion">

                        <span>Profile completion</span>

                        <strong>80%</strong>

                    </div>

                    <div class="progress">

                        <div class="progress-bar"
                             style="width:80%">
                        </div>

                    </div>

                    <a href="#" class="edit-profile">
                        <i class="bi bi-pencil me-1"></i>
                        Complete Profile
                    </a>

                </div>

            </div>


            <div class="col-lg-4">

                <h3 class="section-title">Skills I Teach</h3>

                <div class="skills-box">

                    <div class="skill-heading">

                        <h4>Share your knowledge</h4>

                        <i class="bi bi-arrow-up-right-circle"></i>

                    </div>

                    <span class="skill-tag">HTML / CSS</span>
                    <span class="skill-tag">JavaScript</span>
                    <span class="skill-tag">Python</span>
                    <span class="skill-tag">Bootstrap</span>
                    <span class="skill-tag">PHP</span>

                </div>

            </div>


            <div class="col-lg-4">

                <h3 class="section-title">Skills I Want</h3>

                <div class="skills-box">

                    <div class="skill-heading">

                        <h4>Keep learning</h4>

                        <i class="bi bi-book"></i>

                    </div>

                    <span class="skill-tag learn-tag">React.js</span>
                    <span class="skill-tag learn-tag">UI/UX Design</span>
                    <span class="skill-tag learn-tag">Machine Learning</span>
                    <span class="skill-tag learn-tag">Figma</span>

                </div>

            </div>

        </div>


        <!-- SUGGESTED STUDENTS -->

        <div class="d-flex justify-content-between align-items-center mb-3">

            <h3 class="section-title mb-0">
                Suggested For You
            </h3>

            <a href="students.html"
               style="color:#9baaff;font-size:13px;">
                View all →
            </a>
            

        </div>


        <div class="row g-4 mb-5">

            <div class="col-md-4">

                <div class="student-card">

                    <div class="student-info">

                        <div class="student-avatar">
                            AS
                        </div>

                        <div>
                            <h5>Anisha Sharma</h5>
                            <p>Frontend Developer</p>
                        </div>

                    </div>

                    <span class="match">
                        92% Skill Match
                    </span>

                    <p style="font-size:12px;color:#8d96ad;">
                        Can teach React.js and JavaScript
                    </p>

                    <a href="#" class="connect-btn">
                        Connect
                    </a>

                </div>

            </div>


            <div class="col-md-4">

                <div class="student-card">

                    <div class="student-info">

                        <div class="student-avatar">
                            RK
                        </div>

                        <div>
                            <h5>Rohan Karki</h5>
                            <p>Python Developer</p>
                        </div>

                    </div>

                    <span class="match">
                        87% Skill Match
                    </span>

                    <p style="font-size:12px;color:#8d96ad;">
                        Can teach Python and Django
                    </p>

                    <a href="#" class="connect-btn">
                        Connect
                    </a>

                </div>

            </div>


            <div class="col-md-4">

                <div class="student-card">

                    <div class="student-info">

                        <div class="student-avatar">
                            SM
                        </div>

                        <div>
                            <h5>Sneha Mishra</h5>
                            <p>UI/UX Designer</p>
                        </div>

                    </div>

                    <span class="match">
                        84% Skill Match
                    </span>

                    <p style="font-size:12px;color:#8d96ad;">
                        Can teach Figma and UI/UX
                    </p>

                    <a href="#" class="connect-btn">
                        Connect
                    </a>

                </div>

            </div>

        </div>


        <!-- REQUESTS + QUICK ACTIONS -->

        <div class="row g-4">

            <div class="col-lg-7">

                <h3 class="section-title">
                    Connection Requests
                </h3>

                <div class="request-card">

                    <div class="request">

                        <div class="request-user">

                            <div class="request-avatar">
                                PK
                            </div>

                            <div>
                                <h6>Prakash Khatri</h6>
                                <p>Wants to learn PHP from you</p>
                            </div>

                        </div>

                        <div class="request-actions">

                            <button class="accept">
                                <i class="bi bi-check-lg"></i>
                            </button>

                            <button class="decline">
                                <i class="bi bi-x-lg"></i>
                            </button>

                        </div>

                    </div>


                    <div class="request">

                        <div class="request-user">

                            <div class="request-avatar">
                                NP
                            </div>

                            <div>
                                <h6>Nisha Pandey</h6>
                                <p>Wants to learn Canva</p>
                            </div>

                        </div>

                        <div class="request-actions">

                            <button class="accept">
                                <i class="bi bi-check-lg"></i>
                            </button>

                            <button class="decline">
                                <i class="bi bi-x-lg"></i>
                            </button>

                        </div>

                    </div>


                    <div class="request">

                        <div class="request-user">

                            <div class="request-avatar">
                                AS
                            </div>

                            <div>
                                <h6>Aarav Shah</h6>
                                <p>Wants to learn JavaScript</p>
                            </div>

                        </div>

                        <div class="request-actions">

                            <button class="accept">
                                <i class="bi bi-check-lg"></i>
                            </button>

                            <button class="decline">
                                <i class="bi bi-x-lg"></i>
                            </button>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-lg-5">

                <h3 class="section-title">
                    Quick Actions
                </h3>

                <div>

                    <a href="skills.html" class="quick-action">

                        <i class="bi bi-search"></i>

                        <span>Find a skill to learn</span>

                    </a>


                    <a href="students.html" class="quick-action">

                        <i class="bi bi-people"></i>

                        <span>Discover students</span>

                    </a>


                    <a href="register.html" class="quick-action">

                        <i class="bi bi-plus-circle"></i>

                        <span>Add or update my skills</span>

                    </a>


                    <a href="#" class="quick-action">

                        <i class="bi bi-person-circle"></i>

                        <span>View my profile</span>

                    </a>
                    <a href="find-skills.php">Find Skills</a>
                    <a href="my-requests.php">My Requests</a>
                    <a href="incoming-requests.php">Incoming Requests</a>
                    
                    <a href="student-reviews.php" class="btn btn-outline-primary">
                    Student Reviews
                    </a>



                </div>

            </div>

        </div>

    </div>

</section>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>