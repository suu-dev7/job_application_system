<?php
session_start();
require_once "config/db.php";

$message = "";
$rememberSecret = hash("sha256", __FILE__ . "|" . ($database ?? "job_application_system"));

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$cookieOptionsBase = [
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
];

if (!isset($_SESSION["user_id"]) && !empty($_COOKIE["remember_user"])) {
    $parts = explode(":", (string) $_COOKIE["remember_user"], 2);
    $rememberId = isset($parts[0]) ? (int) $parts[0] : 0;
    $providedSig = $parts[1] ?? "";

    if ($rememberId > 0 && $providedSig !== "") {
        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role, status
             FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->bind_param("i", $rememberId);
        $stmt->execute();
        $rememberUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $expectedSig = $rememberUser
            ? hash_hmac("sha256", $rememberUser["id"] . "|" . $rememberUser["password"], $rememberSecret)
            : "";

        if (
            $rememberUser &&
            $rememberUser["status"] === "active" &&
            hash_equals($expectedSig, $providedSig)
        ) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $rememberUser["id"];
            $_SESSION["full_name"] = $rememberUser["full_name"];
            $_SESSION["email"] = $rememberUser["email"];
            $_SESSION["role"] = $rememberUser["role"];

            if ($rememberUser["role"] === "admin") {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: applicant/dashboard.php");
            }
            exit;
        }
    }

    setcookie("remember_user", "", $cookieOptionsBase + ["expires" => time() - 3600]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!is_string($submittedToken) || !hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $message = "Invalid request. Please refresh the page.";
    } else {
        $loginInput = trim($_POST["login_input"] ?? "");
        $password = $_POST["password"] ?? "";
        $remember = isset($_POST["remember"]);

        if ($loginInput === "" || $password === "") {
            $message = "Please enter your username or email and password.";
        } else {
            $stmt = $conn->prepare(
                "SELECT id, full_name, email, password, role, status
                 FROM users
                 WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)
                 LIMIT 1"
            );
            $stmt->bind_param("ss", $loginInput, $loginInput);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                if (!password_verify($password, $user["password"])) {
                    $message = "Incorrect username/email or password.";
                } elseif ($user["status"] !== "active") {
                    $message = "Your account is inactive. Please contact the administrator.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    if ($remember) {
                        $sig = hash_hmac("sha256", $user["id"] . "|" . $user["password"], $rememberSecret);
                        setcookie(
                            "remember_user",
                            $user["id"] . ":" . $sig,
                            $cookieOptionsBase + ["expires" => time() + (30 * 24 * 60 * 60)]
                        );
                    } else {
                        setcookie("remember_user", "", $cookieOptionsBase + ["expires" => time() - 3600]);
                    }

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    if ($user["role"] === "admin") {
                        header("Location: admin/dashboard.php");
                    } else {
                        header("Location: applicant/dashboard.php");
                    }
                    exit;
                }
            } else {
                $message = "Incorrect username/email or password.";
            }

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
    <title>Login | Job Application System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-image">
        <img src="assets/images/office.jpg" alt="Modern office">
        <div class="auth-image-text">
            <h2>Welcome back.</h2>
            <p>Your next career opportunity could be one step away.</p>
        </div>
    </div>
    <div class="auth-form">
        <a href="index.php" class="logo">
            Job<span>Application.</span>
        </a>
        <h1>Welcome back!</h1>
        <p class="auth-subtitle">
            Login to access your account.
        </p>
        <?php if (isset($_GET["registered"])): ?>
            <div class="message success">
                Account created successfully! Please login.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET["timeout"])): ?>
            <div class="message error">
                Your session expired after 5 minutes of inactivity. Please login again.
            </div>
        <?php endif; ?>
        <?php if (!empty($message)): ?>
            <div class="message error">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <label>Username or Email Address</label>
            <input type="text" name="login_input" placeholder="Enter username or email" required>
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" required>
            <label style="display:flex; align-items:center; gap:8px; margin:15px 0;">
                <input type="checkbox" name="remember" value="1" style="width:auto;">
                Remember Me
            </label>
            <button type="submit" class="auth-submit">
                Login to Account →
            </button>
        </form>
        <p style="text-align:right; margin-top:12px;">
            <a href="forgot_password.php">Forgot Password?</a>
        </p>
        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>
        <a href="index.php" class="back-home">
            ← Back to homepage
        </a>
    </div>
</div>
</body>
</html>