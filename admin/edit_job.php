<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$job_id = (int)($_GET["id"] ?? 0);

if ($job_id <= 0) {
    die("Invalid job ID.");
}

// Get existing job
$stmt = $conn->prepare(
    "SELECT title, description, location FROM jobs WHERE id = ?"
);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    die("Job not found.");
}

// Update job
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");

    if ($title === "" || $description === "" || $location === "") {
        $message = "Please fill in all fields.";
    } else {
        $update = $conn->prepare(
            "UPDATE jobs SET title = ?, description = ?, location = ? WHERE id = ?"
        );
        $update->bind_param("sssi", $title, $description, $location, $job_id);

        if ($update->execute()) {
            header("Location: dashboard.php?message=job_updated");
            exit;
        } else {
            $message = "Unable to update job.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Edit Job</h1>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Job Title</label>
        <input type="text" name="title"
            value="<?php echo htmlspecialchars($job["title"]); ?>" required>

        <label>Description</label>
        <textarea name="description" required><?php
            echo htmlspecialchars($job["description"]);
        ?></textarea>

        <label>Location</label>
        <input type="text" name="location"
            value="<?php echo htmlspecialchars($job["location"]); ?>" required>

        <button type="submit">Save Changes</button>
        <a href="dashboard.php">Cancel</a>
    </form>
</div>

</body>
</html>