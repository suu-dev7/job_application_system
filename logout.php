<?php
session_start();

// Clear all session data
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

// Redirect to login
header("Location: login.php");
exit;
?>