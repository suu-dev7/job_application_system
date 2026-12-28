<?php
session_start();
require_once "config/db.php";

$message = "";
$messageType = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {

        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if (
            $email === "" || $phone === "" ||
            $password === "" || $confirmPassword === ""
        ) {

            $message = "Please complete all fields.";
            $messageType = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Please enter a valid email address.";
            $messageType = "error";

        } elseif (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";
            $messageType = "error";

        } elseif ($password !== $confirmPassword) {

            $message = "Passwords do not match.";
            $messageType = "error";

        } else {

            // Verify registered email and phone
            $stmt = $conn->prepare(
                "SELECT id FROM users WHERE email = ? AND phone = ? LIMIT 1"
            );

            $stmt->bind_param("ss", $email, $phone);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                // Hash the new password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Update password
                $update = $conn->prepare(
                    "UPDATE users SET password = ? WHERE id = ?"
                );

                $update->bind_param(
                    "si",
                    $hashedPassword,
                    $user["id"]
                );

                if ($update->execute()) {

                    $message = "Password changed successfully! You can now login.";
                    $messageType = "success";

                    // Generate a fresh CSRF token
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                } else {

                    $message = "Something went wrong. Please try again.";
                    $messageType = "error";
                }

                $update->close();

            } else {

                $message = "Email or phone number does not match our records.";
                $messageType = "error";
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

    <title>Forgot Password | Job Application System</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

<div class="auth-container">

    <div class="auth-image">

        <img src="assets/images/office.jpg" alt="Modern office">

        <div class="auth-image-text">
            <h2>Reset your password.</h2>
            <p>Get back to discovering your next career opportunity.</p>
        </div>

    </div>

    <div class="auth-form">

        <a href="index.php" class="logo">
            Job<span>Application.</span>
        </a>

        <h1>Forgot Password?</h1>

        <p class="auth-subtitle">
            Enter your registered details and choose a new password.
        </p>

        <?php if (!empty($message)): ?>

            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <!-- CSRF protection -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your registered email"
                required
            >

            <label>Phone Number</label>

            <input
                type="text"
                name="phone"
                placeholder="Enter your registered phone"
                required
            >

            <label>New Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter new password"
                minlength="8"
                required
            >

            <label>Confirm New Password</label>

            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm new password"
                minlength="8"
                required
            >

            <button type="submit" class="auth-submit">
                Reset Password →
            </button>

        </form>

        <p class="auth-switch">
            Remember your password?
            <a href="login.php">Login here</a>
        </p>

        <a href="index.php" class="back-home">
            ← Back to homepage
        </a>

    </div>

</div>

</body>
</html>