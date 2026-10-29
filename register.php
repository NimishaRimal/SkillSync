
<?php
session_start();
require_once "db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $college = trim($_POST["college"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $bio = trim($_POST["bio"] ?? "");
    $teach_skills = $_POST["teach_skills"] ?? [];
    $learn_skills = $_POST["learn_skills"] ?? [];

    if (
        $full_name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $college === "" ||
        $password === "" ||
        !isset($_POST["terms"])
    ) {
        $message = "Please complete all required fields.";
        $messageType = "danger";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "danger";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "danger";

    } else {
        // Check whether the email already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This email is already registered.";
            $messageType = "danger";
        } else {
           
$password_hash = password_hash(
    $password,
    PASSWORD_DEFAULT
);

$stmt = $conn->prepare(
    "INSERT INTO users
    (full_name, email, password_hash, bio, college, location)
    VALUES (?, ?, ?, ?, ?, ?)"
);

if ($stmt === false) {
    die("Registration query failed: " . $conn->error);
}

$stmt->bind_param(
    "ssssss",
    $full_name,
    $email,
    $password_hash,
    $bio,
    $college,
    $location
);

            if ($stmt->execute()) {
                $user_id = $conn->insert_id;

                // Save selected skills
                $skillStmt = $conn->prepare(
                    "INSERT INTO skills (user_id, skill_name, skill_type)
                     VALUES (?, ?, ?)"
                );

                foreach ($teach_skills as $skill) {
                    $skill_type = "teach";
                    $skillStmt->bind_param(
                        "iss", $user_id, $skill, $skill_type
                    );
                    $skillStmt->execute();
                }

                foreach ($learn_skills as $skill) {
                    $skill_type = "learn";
                    $skillStmt->bind_param(
                        "iss", $user_id, $skill, $skill_type
                    );
                    $skillStmt->execute();
                }

                $skillStmt->close();

                $message = "Account created successfully! You can now sign in.";
                $messageType = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "danger";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | SkillSync</title>

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Main CSS -->
    <link rel="stylesheet" href="css/style.css">


    <style>

        /* ================= REGISTER PAGE ================= */

        .register-page {
            min-height: 100vh;
            position: relative;
            overflow: hidden;
            padding: 60px 20px;
            background:
                radial-gradient(
                    circle at 15% 15%,
                    rgba(91,124,250,.13),
                    transparent 35%
                ),
                radial-gradient(
                    circle at 85% 85%,
                    rgba(139,92,246,.13),
                    transparent 35%
                ),
                #080b18;
        }


        /* Background glow */

        .register-glow {
            position: absolute;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            filter: blur(130px);
            opacity: .12;
            pointer-events: none;
        }

        .register-glow-one {
            background: #4263eb;
            top: -220px;
            left: -180px;
        }

        .register-glow-two {
            background: #8b5cf6;
            right: -200px;
            bottom: -220px;
        }


        /* Container */

        .register-container {
            width: 100%;
            max-width: 900px;
            margin: auto;
            position: relative;
            z-index: 2;
        }


        /* Header */

        .register-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .register-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 35px;
        }

        .register-logo span span {
            color: #8b9eff;
        }

        .register-logo-mark {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            color: white;
            background: linear-gradient(
                135deg,
                #5b7cfa,
                #8b5cf6
            );
        }

        .register-header h1 {
            color: white;
            font-size: 38px;
            font-weight: 800;
            letter-spacing: -1.5px;
            margin-bottom: 10px;
        }

        .register-header h1 span {
            background: linear-gradient(
                100deg,
                #6f8cff,
                #9b7bff
            );
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .register-header p {
            color: #727d96;
            font-size: 13px;
            margin: 0;
        }


        /* Form card */

        .register-card {
            padding: 40px;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 22px;
            background: #101526;
            box-shadow: 0 30px 70px rgba(0,0,0,.3);
        }


        /* Section */

        .register-section {
            padding-bottom: 30px;
            margin-bottom: 30px;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }

        .register-section:last-of-type {
            border-bottom: 0;
            margin-bottom: 0;
        }

        .register-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .register-section-title span {
            width: 27px;
            height: 27px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: #8da2ff;
            background: rgba(91,124,250,.12);
            font-size: 11px;
        }


        /* Form */

        .register-group {
            margin-bottom: 18px;
        }

        .register-group label {
            display: block;
            color: #aeb7ca;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .register-input-wrapper {
            position: relative;
        }

        .register-input-wrapper > i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #626d85;
        }

        .register-input {
            width: 100%;
            height: 48px;
            padding: 0 15px 0 43px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            background: #0b1020;
            color: white;
            font-size: 12px;
            transition: .25s;
        }

        .register-input::placeholder {
            color: #59647c;
        }

        .register-input:focus {
            border-color: rgba(91,124,250,.5);
            box-shadow: 0 0 0 4px rgba(91,124,250,.07);
        }


        /* Select */

        .register-select {
            width: 100%;
            height: 48px;
            padding: 0 15px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            background: #0b1020;
            color: #9ca6bd;
            font-size: 12px;
        }

        .register-select:focus {
            border-color: rgba(91,124,250,.5);
        }


        /* Textarea */

        .register-textarea {
            width: 100%;
            min-height: 100px;
            padding: 14px 15px;
            resize: vertical;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            background: #0b1020;
            color: white;
            font-size: 12px;
        }

        .register-textarea::placeholder {
            color: #59647c;
        }

        .register-textarea:focus {
            border-color: rgba(91,124,250,.5);
            box-shadow: 0 0 0 4px rgba(91,124,250,.07);
        }


        /* Skill choices */

        .skill-choices {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .skill-choice {
            position: relative;
        }

        .skill-choice input {
            position: absolute;
            opacity: 0;
        }

        .skill-choice label {
            display: block;
            padding: 8px 12px;
            margin: 0;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 8px;
            color: #7e89a2;
            background: #0b1020;
            font-size: 10px;
            cursor: pointer;
            transition: .2s;
        }

        .skill-choice input:checked + label {
            color: white;
            background: rgba(91,124,250,.14);
            border-color: rgba(91,124,250,.4);
        }


        /* Terms */

        .terms {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            color: #727d96;
            font-size: 10px;
            line-height: 1.6;
            margin: 25px 0;
        }

        .terms input {
            margin-top: 2px;
            accent-color: #5b7cfa;
        }

        .terms a {
            color: #8195ff;
        }


        /* Submit */

        .register-submit {
            width: 100%;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border: 0;
            border-radius: 10px;
            color: white;
            background: #5b7cfa;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(91,124,250,.2);
            transition: .25s;
        }

        .register-submit:hover {
            background: #6e8cff;
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(91,124,250,.3);
        }


        /* Bottom */

        .register-bottom {
            text-align: center;
            margin-top: 25px;
            color: #69748c;
            font-size: 11px;
        }

        .register-bottom a {
            color: #8297ff;
            font-weight: 600;
        }

        .register-bottom a:hover {
            color: white;
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 18px;
            color: #69748c;
            font-size: 10px;
        }

        .back-home:hover {
            color: white;
        }


        /* Mobile */

        @media (max-width: 576px) {

            .register-page {
                padding: 35px 15px;
            }

            .register-card {
                padding: 25px 20px;
            }

            .register-header h1 {
                font-size: 32px;
            }

        }

    </style>

</head>


<body>


    <main class="register-page">

        <div class="register-glow register-glow-one"></div>
        <div class="register-glow register-glow-two"></div>


        <div class="register-container">


            <!-- HEADER -->

            <div class="register-header">

                <a href="index.html" class="register-logo">

                    <span class="register-logo-mark">
                        <i class="bi bi-stars"></i>
                    </span>

                    <span>
                        Skill<span>Sync</span>
                    </span>

                </a>


                <h1>
                    Create your
                    <span>SkillSync</span>
                    account.
                </h1>

                <p>
                    Tell us about yourself and start exchanging skills.
                </p>

            </div>


            <!-- FORM -->

            <form class="register-card" method="POST" action="register.php">
                
<?php if ($message !== ""): ?>
    <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>



                <!-- ================= PERSONAL ================= -->

                <section class="register-section">

                    <h2 class="register-section-title">

                        <span>
                            01
                        </span>

                        Personal Information

                    </h2>


                    <div class="row">

                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="fullName">
                                    Full Name
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-person"></i>

                                    <input
                                        type="text"
                                        id="fullName"
                                        name="full_name"
                                        class="register-input"
                                        placeholder="Enter your full name"
                                        required>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="email">
                                    Email Address
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-envelope"></i>

                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="register-input"
                                        placeholder="you@example.com"
                                        required>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="college">
                                    College / University
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-building"></i>

                                    <input
                                        type="text"
                                        id="college"
                                        name="college"
                                        class="register-input"
                                        placeholder="Enter your college"
                                        required>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="location">
                                    Location
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-geo-alt"></i>

                                    <input
                                        type="text"
                                        id="location"
                                        name="location"
                                        class="register-input"
                                        placeholder="City, Nepal">

                                </div>

                            </div>

                        </div>

                    </div>

                </section>


                <!-- ================= PASSWORD ================= -->

                <section class="register-section">

                    <h2 class="register-section-title">

                        <span>
                            02
                        </span>

                        Account Security

                    </h2>


                    <div class="row">

                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="password">
                                    Password
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-lock"></i>

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="register-input"
                                        placeholder="Create a password"
                                        required>

                                </div>

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="register-group">

                                <label for="confirmPassword">
                                    Confirm Password
                                </label>

                                <div class="register-input-wrapper">

                                    <i class="bi bi-shield-check"></i>

                                    <input
                                        type="password"
                                        id="confirmPassword"
                                        name="confirm_password"
                                        class="register-input"
                                        placeholder="Confirm your password"
                                        required>

                                </div>

                            </div>

                        </div>

                    </div>

                </section>


                <!-- ================= SKILLS ================= -->

                <section class="register-section">

                    <h2 class="register-section-title">

                        <span>
                            03
                        </span>

                        Your Skills

                    </h2>


                    <div class="register-group">

                        <label>
                            Skills you can teach
                        </label>

                        <div class="skill-choices">

                            <div class="skill-choice">
                                <input type="checkbox" id="html" name="teach_skills[]" value="HTML/CSS">
                                <label for="html">HTML/CSS</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="javascript" name="teach_skills[]" value="javascript">
                                <label for="javascript">JavaScript</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="python" name="teach_skills[]" value="python">
                                <label for="python">Python</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="java" name="teach_skills[]" value="Java">
                                <label for="java">Java</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="php" name="teach_skills[]" value="PHP">
                                <label for="php">PHP</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="react" name="teach_skills[]" value="React">
                                <label for="react">React</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="figma" name="teach_skills[]" value="figma">
                                <label for="figma">UI/UX</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="canva" name="teach_skills[]" value="Canva">
                                <label for="canva">Canva</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="marketing" name="teach_skills[]" value="Marketing">
                                <label for="marketing">Marketing</label>
                            </div>

                        </div>

                    </div>


                    <div class="register-group">

                        <label>
                            Skills you want to learn
                        </label>

                        <div class="skill-choices">

                            <div class="skill-choice">
                                <input type="checkbox" id="learnPython" name="learn_skills[]" value="Python">
                                <label for="learnPython">Python</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnReact" name="learn_skills[]" value="React">
                                <label for="learnReact">React</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnUI" name="learn_skills[]" value="figma">
                                <label for="learnUI">UI/UX</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnJava" name="learn_skills[]" value="Java">
                                <label for="learnJava">Java</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnSQL" name="learn_skills[]" value="SQL">
                                <label for="learnSQL">SQL</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnAI" name="learn_skills[]" value="AI/ML">
                                <label for="learnAI">AI / ML</label>
                            </div>

                            <div class="skill-choice">
                                <input type="checkbox" id="learnPhoto"  name="learn_skills[]" value="Photography">
                                <label for="learnPhoto">Photography</label>
                            </div>

                        </div>

                    </div>

                </section>


                <!-- ================= ABOUT ================= -->

                <section class="register-section">

                    <h2 class="register-section-title">

                        <span>
                            04
                        </span>

                        About You

                    </h2>


                    <div class="register-group">

                        <label for="bio">
                            Short Bio
                        </label>

                        <textarea
                            id="bio"
                            name="bio"
                            class="register-textarea"
                            placeholder="Tell other students a little about yourself, your interests, and what you enjoy learning..."></textarea>

                    </div>

                </section>


                <!-- TERMS -->

                <label class="terms">

                    <input
                        type="checkbox"
                        name="terms" value="accepted" 
                        required>

                    <span>
                        I agree to the SkillSync
                        <a href="#">Terms of Service</a>
                        and
                        <a href="#">Privacy Policy</a>.
                    </span>

                </label>


                <!-- SUBMIT -->

                <button
                    type="submit"
                    class="register-submit">

                    Create SkillSync Account

                    <i class="bi bi-arrow-right"></i>

                </button>


            </form>


            <!-- BOTTOM -->

            <div class="register-bottom">

                Already have an account?

                <a href="login.php">
                    Sign in
                </a>

                <br>

                <a href="index.html" class="back-home">

                    <i class="bi bi-arrow-left"></i>

                    Back to SkillSync

                </a>

            </div>


        </div>

    </main>

</body>

</html>