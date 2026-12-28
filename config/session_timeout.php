<?php
// Start session if it has not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Five minutes = 300 seconds
$timeout_duration = 300;

// Check whether the session has expired
if (
    isset($_SESSION["last_activity"]) &&
    (time() - $_SESSION["last_activity"]) >= $timeout_duration
) {
    // Clear session data
    $_SESSION = [];

    // Clear PHP session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Clear Remember Me cookie
    setcookie("remember_user", "", time() - 3600, "/");

    // Destroy session
    session_destroy();

    // Redirect to login page
    header("Location: ../login.php?timeout=1");
    exit;
}

// Update last activity time
$_SESSION["last_activity"] = time();
?>