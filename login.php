
<?php
session_set_cookie_params([
    "httponly" => true,
    "secure" => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    "samesite" => "Lax"
]);

session_start();
require_once "db.php";

$message = "";
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (
    !isset($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    http_response_code(403);
    exit("Invalid request. Please refresh and try again.");
}

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "unknown";

    // Check existing login attempts
    $check = $conn->prepare(
        "SELECT failed_attempts, locked_until
         FROM login_attempts
         WHERE email = ? AND ip_address = ?"
    );

    if (!$check) {
        die("Unable to process login. Please try again.");
    }

    $check->bind_param("ss", $email, $ip_address);
    $check->execute();
    $check->store_result();

    $failed_attempts = 0;
    $locked_until = null;

    if ($check->num_rows === 1) {
        $check->bind_result($failed_attempts, $locked_until);
        $check->fetch();
    }

    $check->close();

    // Check whether the account is temporarily locked
    if ($locked_until !== null && strtotime($locked_until) > time()) {

        $message = "Too many failed attempts. Please try again after 15 minutes.";

    } else {

        // Reset expired lock
        if ($locked_until !== null) {
            $reset = $conn->prepare(
                "UPDATE login_attempts
                 SET failed_attempts = 0, locked_until = NULL
                 WHERE email = ? AND ip_address = ?"
            );

            $reset->bind_param("ss", $email, $ip_address);
            $reset->execute();
            $reset->close();

            $failed_attempts = 0;
        }

        // Check user credentials
        $stmt = $conn->prepare(
            "SELECT id, full_name, password_hash
             FROM users WHERE email = ?"
        );

        if (!$stmt) {
            die("Unable to process login. Please try again.");
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        $valid_login = false;

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $full_name, $password_hash);
            $stmt->fetch();

            if (password_verify($password, $password_hash)) {
                $valid_login = true;
            }
        }

        $stmt->close();

        if ($valid_login) {

            // Clear failed attempts after successful login
            $delete = $conn->prepare(
                "DELETE FROM login_attempts
                 WHERE email = ? AND ip_address = ?"
            );

            $delete->bind_param("ss", $email, $ip_address);
            $delete->execute();
            $delete->close();

            session_regenerate_id(true);
$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
$_SESSION["user_id"] = $id;
$_SESSION["full_name"] = $full_name;

            header("Location: dashboard.php");
            exit;

        } else {

            $failed_attempts++;

            $new_lock = null;

            if ($failed_attempts >= 5) {
                $new_lock = date("Y-m-d H:i:s", time() + 900);
            }

            // Save failed attempt
            $save = $conn->prepare(
                "INSERT INTO login_attempts
                    (email, ip_address, failed_attempts, last_attempt, locked_until)
                 VALUES (?, ?, ?, NOW(), ?)
                 ON DUPLICATE KEY UPDATE
                    failed_attempts = VALUES(failed_attempts),
                    last_attempt = NOW(),
                    locked_until = VALUES(locked_until)"
            );

            $save->bind_param(
                "ssis",
                $email,
                $ip_address,
                $failed_attempts,
                $new_lock
            );

            $save->execute();
            $save->close();

            if ($failed_attempts >= 5) {
                $message = "Too many failed attempts. Please try again after 15 minutes.";
            } else {
                $message = "Invalid email or password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SkillSync</title>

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

        /* ================= LOGIN PAGE ================= */

        .auth-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 60px 20px;
            background:
                radial-gradient(
                    circle at 20% 20%,
                    rgba(91,124,250,.13),
                    transparent 35%
                ),
                radial-gradient(
                    circle at 80% 80%,
                    rgba(139,92,246,.13),
                    transparent 35%
                ),
                #080b18;
        }


        /* Background glow */

        .auth-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: .12;
            pointer-events: none;
        }

        .auth-glow-one {
            background: #4263eb;
            top: -200px;
            left: -150px;
        }

        .auth-glow-two {
            background: #8b5cf6;
            right: -180px;
            bottom: -200px;
        }


        /* Main container */

        .auth-container {
            width: 100%;
            max-width: 1050px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 25px;
            overflow: hidden;
            background: rgba(15,20,38,.92);
            box-shadow: 0 35px 80px rgba(0,0,0,.35);
            position: relative;
            z-index: 2;
        }


        /* ================= LEFT SIDE ================= */

        .auth-info {
            padding: 65px 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background:
                radial-gradient(
                    circle at 20% 20%,
                    rgba(91,124,250,.13),
                    transparent 45%
                ),
                #0d1326;
        }


        .auth-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 65px;
        }

        .auth-logo span span {
            color: #8b9eff;
        }

        .auth-logo-mark {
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


        .auth-info h1 {
            max-width: 390px;
            color: white;
            font-size: 43px;
            line-height: 1.1;
            letter-spacing: -2px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .auth-info h1 span {
            background: linear-gradient(
                100deg,
                #6f8cff,
                #9b7bff
            );
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .auth-info > p {
            max-width: 400px;
            color: #7e89a3;
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 35px;
        }


        /* Benefits */

        .auth-benefits {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .auth-benefit {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #b3bdd2;
            font-size: 12px;
        }

        .auth-benefit i {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: #8297ff;
            background: rgba(91,124,250,.1);
        }


        /* ================= RIGHT SIDE ================= */

        .auth-form-area {
            padding: 65px 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #101526;
        }

        .auth-form {
            width: 100%;
            max-width: 370px;
        }


        .auth-form-header {
            margin-bottom: 30px;
        }

        .auth-form-header h2 {
            color: white;
            font-size: 27px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .auth-form-header p {
            color: #707b94;
            font-size: 12px;
            margin: 0;
        }


        /* Form */

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            color: #b8c0d2;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper > i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #626d85;
        }

        .auth-input {
            width: 100%;
            height: 49px;
            padding: 0 15px 0 43px;
            color: white;
            background: #0b1020;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 10px;
            outline: none;
            font-size: 12px;
            transition: .25s;
        }

        .auth-input::placeholder {
            color: #59647c;
        }

        .auth-input:focus {
            border-color: rgba(91,124,250,.5);
            box-shadow: 0 0 0 4px rgba(91,124,250,.07);
        }


        /* Password eye */

        .password-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #68738c;
            cursor: pointer;
        }

        .password-toggle:hover {
            color: white;
        }


        /* Remember */

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 3px 0 25px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #77829a;
            font-size: 10px;
        }

        .remember-me input {
            accent-color: #5b7cfa;
        }

        .forgot-password {
            color: #8297ff;
            font-size: 10px;
            font-weight: 600;
        }

        .forgot-password:hover {
            color: white;
        }


        /* Login button */

        .login-submit {
            width: 100%;
            height: 49px;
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
            transition: .25s;
            box-shadow: 0 10px 25px rgba(91,124,250,.2);
        }

        .login-submit:hover {
            background: #6e8cff;
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(91,124,250,.3);
        }


        /* Divider */

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 25px 0;
            color: #535e76;
            font-size: 9px;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            height: 1px;
            flex: 1;
            background: rgba(255,255,255,.07);
        }


        /* Register */

        .register-text {
            text-align: center;
            color: #69748c;
            font-size: 11px;
        }

        .register-text a {
            color: #8297ff;
            font-weight: 600;
        }

        .register-text a:hover {
            color: white;
        }


        /* Back */

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 25px;
            color: #69748c;
            font-size: 10px;
            transition: .2s;
        }

        .back-home:hover {
            color: white;
        }


        /* ================= RESPONSIVE ================= */

        @media (max-width: 800px) {

            .auth-container {
                grid-template-columns: 1fr;
                max-width: 500px;
            }

            .auth-info {
                display: none;
            }

            .auth-form-area {
                padding: 50px 35px;
            }

        }


        @media (max-width: 480px) {

            .auth-page {
                padding: 25px 15px;
            }

            .auth-form-area {
                padding: 40px 25px;
            }

        }

    </style>

</head>


<body>


    <main class="auth-page">

        <div class="auth-glow auth-glow-one"></div>
        <div class="auth-glow auth-glow-two"></div>


        <div class="auth-container">


            <!-- ================= LEFT ================= -->

            <section class="auth-info">

                <a href="index.html" class="auth-logo">

                    <span class="auth-logo-mark">
                        <i class="bi bi-stars"></i>
                    </span>

                    <span>
                        Skill<span>Sync</span>
                    </span>

                </a>


                <h1>
                    Welcome back to
                    <span>SkillSync.</span>
                </h1>


                <p>
                    Connect with students, exchange skills,
                    and keep learning something new.
                    Your next great connection could be one login away.
                </p>


                <div class="auth-benefits">

                    <div class="auth-benefit">

                        <i class="bi bi-people"></i>

                        Connect with talented students

                    </div>


                    <div class="auth-benefit">

                        <i class="bi bi-lightbulb"></i>

                        Learn skills from your peers

                    </div>


                    <div class="auth-benefit">

                        <i class="bi bi-arrow-left-right"></i>

                        Exchange knowledge effortlessly

                    </div>

                </div>

            </section>


            <!-- ================= FORM ================= -->

            <section class="auth-form-area">

                <form class="auth-form" method="POST" action="login.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <?php if ($message !== ""): ?>
    <div class="alert alert-danger">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>


                    <div class="auth-form-header">

                        <h2>
                            Sign in
                        </h2>

                        <p>
                            Enter your details to access your account.
                        </p>

                    </div>


                    <!-- Email -->

                    <div class="form-group">

                        <label for="email">
                            Email address
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="auth-input"
                                placeholder="you@example.com"
                                required>

                        </div>

                    </div>


                    <!-- Password -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="auth-input"
                                placeholder="Enter your password"
                                required>

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword()">

                                <i class="bi bi-eye"></i>

                            </button>

                        </div>

                    </div>


                    <!-- Options -->

                    <div class="form-options">

                        <label class="remember-me">

                            <input type="checkbox">

                            Remember me

                        </label>

                        <a href="#" class="forgot-password">
                            Forgot password?
                        </a>

                    </div>


                    <!-- Submit -->

                    <button
                        type="submit"
                        class="login-submit">

                        Sign in

                        <i class="bi bi-arrow-right"></i>

                    </button>


                    <div class="auth-divider">
                        OR
                    </div>


                    <div class="register-text">

                        Don't have an account?

                        <a href="register.php">
                            Create one
                        </a>

                    </div>


                    <div style="text-align:center;">

                        <a href="index.html" class="back-home">

                            <i class="bi bi-arrow-left"></i>

                            Back to SkillSync

                        </a>

                    </div>


                </form>

            </section>

        </div>

    </main>


    <script>

        function togglePassword() {

            const password =
                document.getElementById("password");

            const icon =
                document.querySelector(".password-toggle i");

            if (password.type === "password") {

                password.type = "text";

                icon.classList.remove("bi-eye");

                icon.classList.add("bi-eye-slash");

            } else {

                password.type = "password";

                icon.classList.remove("bi-eye-slash");

                icon.classList.add("bi-eye");

            }

        }

    </script>


</body>

</html>