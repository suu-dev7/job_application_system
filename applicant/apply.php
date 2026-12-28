<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "applicant") {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

$job_id = (int)($_POST["job_id"] ?? 0);
$user_id = (int)$_SESSION["user_id"];

$check = $conn->prepare(
    "SELECT id FROM applications WHERE user_id = ? AND job_id = ?"
);
$check->bind_param("ii", $user_id, $job_id);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    header("Location: dashboard.php?message=already_applied");
    exit;
}

$jobCheck = $conn->prepare("SELECT id FROM jobs WHERE id = ?");
$jobCheck->bind_param("i", $job_id);
$jobCheck->execute();

if ($jobCheck->get_result()->num_rows === 0) {
    header("Location: dashboard.php?message=invalid_job");
    exit;
}

$insert = $conn->prepare(
    "INSERT INTO applications (user_id, job_id) VALUES (?, ?)"
);
$insert->bind_param("ii", $user_id, $job_id);

if ($insert->execute()) {
    header("Location: dashboard.php?message=success");
} else {
    header("Location: dashboard.php?message=error");
}
exit;
?>