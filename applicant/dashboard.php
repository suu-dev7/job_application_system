<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "applicant") {
    header("Location: ../login.php");
    exit;
}
$user_id = $_SESSION["user_id"];
$full_name = htmlspecialchars($_SESSION["full_name"]);
// Count applications
$countQuery = $conn->prepare(
    "SELECT COUNT(*) AS total,
    SUM(status = 'pending') AS pending,
    SUM(status = 'accepted') AS accepted
    FROM applications WHERE user_id = ?"
);
$countQuery->bind_param("i", $user_id);
$countQuery->execute();
$stats = $countQuery->get_result()->fetch_assoc();
// Search jobs by title or location
$search = trim($_GET["search"] ?? "");
if ($search !== "") {
    $keyword = "%" . $search . "%";
    $jobQuery = $conn->prepare(
        "SELECT id, title, description, location, created_at
         FROM jobs
         WHERE title LIKE ? OR location LIKE ?
         ORDER BY created_at DESC"
    );
    $jobQuery->bind_param("ss", $keyword, $keyword);
    $jobQuery->execute();
    $jobs = $jobQuery->get_result();
} else {
    $jobs = $conn->query(
        "SELECT id, title, description, location, created_at
         FROM jobs ORDER BY created_at DESC LIMIT 6"
    );
}
// Get recent applications
$appQuery = $conn->prepare(
    "SELECT jobs.title, applications.status, applications.applied_at
     FROM applications
     JOIN jobs ON applications.job_id = jobs.id
     WHERE applications.user_id = ?
     ORDER BY applications.applied_at DESC LIMIT 5"
);
$appQuery->bind_param("i", $user_id);
$appQuery->execute();
$myApplications = $appQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicant Dashboard | Job Application System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dashboard-body">
<aside class="sidebar">
    <a href="../index.php" class="logo">Job<span>Application.</span></a>
    <p class="sidebar-label">MENU</p>
    <a href="dashboard.php" class="side-link active">▦ Dashboard</a>
    <a href="profile.php" class="side-link">👤 My Profile</a>
    <a href="#jobs" class="side-link">⌕ Browse Jobs</a>
    <a href="#applications" class="side-link">▤ My Applications</a>
    <div class="sidebar-bottom">
        <div class="user-mini">
            <div class="avatar">
                <?php echo strtoupper(substr($_SESSION["full_name"], 0, 1)); ?>
            </div>
            <div>
                <strong><?php echo $full_name; ?></strong>
                <small>Applicant</small>
            </div>
        </div>
        <a href="../logout.php" class="side-link logout-link">↪ Logout</a>
    </div>
</aside>
<main class="dashboard-main">
<?php
$messages = [
    "success" => "Your application was submitted successfully!",
    "already_applied" => "You have already applied for this job.",
    "invalid_job" => "This job is no longer available.",
    "error" => "Something went wrong. Please try again."
];
if (isset($_GET["message"]) && isset($messages[$_GET["message"]])):
?>
    <div class="admin-message success">
        <?php echo htmlspecialchars($messages[$_GET["message"]]); ?>
    </div>
<?php endif; ?>
<header class="dashboard-header">
    <div>
        <span class="eyebrow">APPLICANT PORTAL</span>
        <h1>Welcome back, <?php echo $full_name; ?>!</h1>
        <p>Here's an overview of your job search activity.</p>
    </div>
    <a href="../index.php" class="secondary-btn">Visit Website ↗️</a>
</header>
<section class="dashboard-stats">
    <div class="dash-stat">
        <span>Total Applications</span>
        <h2><?php echo $stats["total"] ?? 0; ?></h2>
        <small>Applications submitted</small>
    </div>
    <div class="dash-stat">
        <span>Pending</span>
        <h2><?php echo $stats["pending"] ?? 0; ?></h2>
        <small>Awaiting review</small>
    </div>
    <div class="dash-stat">
        <span>Accepted</span>
        <h2><?php echo $stats["accepted"] ?? 0; ?></h2>
        <small>Successful applications</small>
    </div>
</section>
<section class="dashboard-section" id="jobs">
    <div class="section-top">
        <div>
            <h2>Latest Opportunities</h2>
            <p>Explore the latest jobs available on the platform.</p>
        </div>
    </div>
    <!-- Job Search -->
    <form method="GET" action="dashboard.php" class="job-search">
        <input
            type="text"
            name="search"
            placeholder="Search by job title or location..."
            value="<?php echo htmlspecialchars($search); ?>"
        >
        <button type="submit">Search</button>
        <?php if ($search !== ""): ?>
            <a href="dashboard.php">Clear</a>
        <?php endif; ?>
    </form>
    <div class="job-grid">
        <?php if ($jobs && $jobs->num_rows > 0): ?>
            <?php while ($job = $jobs->fetch_assoc()): ?>
                <article class="job-card">
                    <div class="job-icon">▣</div>
                    <h3><?php echo htmlspecialchars($job["title"]); ?></h3>
                    <p class="job-location">
                        📍 <?php echo htmlspecialchars($job["location"] ?? "Location not specified"); ?>
                    </p>
                    <p class="job-description">
                        <?php
                        echo htmlspecialchars(substr($job["description"], 0, 120));
                        ?>...
                    </p>
                    <span class="job-date">
                        Posted <?php echo date("d M Y", strtotime($job["created_at"])); ?>
                    </span>
                    <form action="apply.php" method="POST">
                        <input type="hidden" name="job_id"
                               value="<?php echo (int)$job["id"]; ?>">
                        <button type="submit" class="admin-submit">
                            Apply Now →
                        </button>
                    </form>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3>No jobs found</h3>
                <p>
                    <?php if ($search !== ""): ?>
                        No jobs match "<?php echo htmlspecialchars($search); ?>". Try another search.
                    <?php else: ?>
                        New opportunities will appear here when the administrator posts them.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</section>
<section class="dashboard-section" id="applications">
    <div class="section-top">
        <div>
            <h2>My Recent Applications</h2>
            <p>Keep track of your application progress.</p>
        </div>
    </div>
    <div class="application-table">
        <table>
            <thead>
                <tr>
                    <th>Job Title</th>
                    <th>Date Applied</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($myApplications->num_rows > 0): ?>
                <?php while ($app = $myApplications->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($app["title"]); ?></td>
                        <td><?php echo date("d M Y", strtotime($app["applied_at"])); ?></td>
                        <td>
                            <span class="status <?php echo htmlspecialchars($app["status"]); ?>">
                                <?php echo ucfirst(htmlspecialchars($app["status"])); ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="no-applications">
                        You haven't applied for any jobs yet.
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