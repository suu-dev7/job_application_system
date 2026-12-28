<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Create security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// Update application status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $application_id = (int)($_POST["application_id"] ?? 0);
    $status = $_POST["status"] ?? "";

    if (in_array($status, ["pending", "accepted", "rejected"], true)) {

        $update = $conn->prepare(
            "UPDATE applications SET status = ? WHERE id = ?"
        );

        $update->bind_param("si", $status, $application_id);

        if ($update->execute() && $update->affected_rows >= 0) {
            $message = "Application status updated successfully!";
        } else {
            $message = "Unable to update application.";
        }

    }
}

// Get all applications
$query = $conn->query(
    "SELECT applications.id,
            applications.status,
            applications.applied_at,
            users.full_name,
            users.email,
            jobs.title
     FROM applications
     JOIN users ON applications.user_id = users.id
     JOIN jobs ON applications.job_id = jobs.id
     ORDER BY applications.applied_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications | Job Application System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<aside class="sidebar">

    <a href="../index.php" class="logo">
        Job<span>Application.</span>
    </a>

    <p class="sidebar-label">ADMIN MENU</p>

    <a href="dashboard.php" class="side-link">▦ Dashboard</a>
    <a href="dashboard.php#add-job" class="side-link">＋ Add Job</a>
    <a href="dashboard.php#manage-jobs" class="side-link">▤ Manage Jobs</a>
    <a href="applications.php" class="side-link active">▣ Applications</a>

    <div class="sidebar-bottom">
        <div class="user-mini">
            <div class="avatar">
                <?php echo strtoupper(substr($_SESSION["full_name"], 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo htmlspecialchars($_SESSION["full_name"]); ?></strong>
                <small>Administrator</small>
            </div>
        </div>

        <a href="../logout.php" class="side-link logout-link">
            ↪ Logout
        </a>
    </div>

</aside>

<main class="dashboard-main">

    <header class="dashboard-header">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Manage Applications</h1>
            <p>Review applicants and manage their application status.</p>
        </div>

        <a href="dashboard.php" class="secondary-btn">
            ← Back to Dashboard
        </a>
    </header>

    <?php if ($message !== ""): ?>
        <div class="admin-message success">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section class="dashboard-section">

        <div class="section-top">
            <h2>All Applications</h2>
            <p>Review every submitted job application.</p>
        </div>

        <div class="application-table">

            <table>
                <thead>
                    <tr>
                        <th>Applicant</th>
                        <th>Email</th>
                        <th>Job Title</th>
                        <th>Date Applied</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($query && $query->num_rows > 0): ?>

                    <?php while ($app = $query->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($app["full_name"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($app["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($app["title"]); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($app["applied_at"])); ?>
                            </td>

                            <td>
                                <span class="status <?php echo htmlspecialchars($app["status"]); ?>">
                                    <?php echo ucfirst(htmlspecialchars($app["status"])); ?>
                                </span>
                            </td>

                            <td>
                                <form method="POST" class="status-form">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden" name="application_id"
                                        value="<?php echo (int)$app["id"]; ?>">

                                    <select name="status">
                                        <option value="pending"
                                            <?php echo $app["status"] === "pending" ? "selected" : ""; ?>>
                                            Pending
                                        </option>

                                        <option value="accepted"
                                            <?php echo $app["status"] === "accepted" ? "selected" : ""; ?>>
                                            Accepted
                                        </option>

                                        <option value="rejected"
                                            <?php echo $app["status"] === "rejected" ? "selected" : ""; ?>>
                                            Rejected
                                        </option>
                                    </select>

                                    <button type="submit" class="admin-submit">
                                        Save
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="no-applications">
                            No applications have been submitted yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <footer class="dashboard-footer">
        Job Application System © 2026
    </footer>

</main>

</body>
</html>