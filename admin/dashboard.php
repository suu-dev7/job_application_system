<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


// Admin access protection
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$adminName = htmlspecialchars($_SESSION["full_name"] ?? "Admin");
$message = "";
$messageType = "success";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Add or delete jobs
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    // Add Job
    if (isset($_POST["add_job"])) {

        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $location = trim($_POST["location"] ?? "");

        if ($title === "" || $description === "") {
            $message = "Please complete the job title and description.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO jobs (title, description, location)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $title, $description, $location);

            if ($stmt->execute()) {
                $message = "Job vacancy added successfully!";
            } else {
                $message = "Unable to add the job.";
                $messageType = "error";
            }
        }
    }

    // Delete Job
    if (isset($_POST["delete_job"])) {

        $job_id = (int)($_POST["job_id"] ?? 0);

        $check = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM applications
             WHERE job_id = ?"
        );

        $check->bind_param("i", $job_id);
        $check->execute();

        $applicationCount = $check->get_result()->fetch_assoc()["total"];

        if ($applicationCount > 0) {

            $message = "This job has applications and cannot be deleted.";
            $messageType = "error";

        } else {

            $delete = $conn->prepare(
                "DELETE FROM jobs WHERE id = ?"
            );

            $delete->bind_param("i", $job_id);

            if ($delete->execute() && $delete->affected_rows > 0) {
                $message = "Job deleted successfully.";
            } else {
                $message = "Job could not be deleted.";
                $messageType = "error";
            }
        }
    }
}

// Dashboard statistics
$totalJobs = $conn->query(
    "SELECT COUNT(*) AS total FROM jobs"
)->fetch_assoc()["total"];

$totalUsers = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'applicant'"
)->fetch_assoc()["total"];

$totalApplications = $conn->query(
    "SELECT COUNT(*) AS total FROM applications"
)->fetch_assoc()["total"];

// Application status statistics
$statusQuery = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM applications
     GROUP BY status"
);

$statusCounts = [
    "pending" => 0,
    "accepted" => 0,
    "rejected" => 0
];

while ($row = $statusQuery->fetch_assoc()) {
    $statusCounts[$row["status"]] = (int)$row["total"];
}

// Get all jobs
$jobs = $conn->query(
    "SELECT * FROM jobs ORDER BY created_at DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Job Application System</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dashboard-body">

<!-- Sidebar -->
<aside class="sidebar">

    <a href="../index.php" class="logo">
        Job<span>Application.</span>
    </a>

    <p class="sidebar-label">ADMIN MENU</p>

    <a href="dashboard.php" class="side-link active">▦ Dashboard</a>
    <a href="applications.php" class="side-link">▣ Applications</a>
    <a href="users.php" class="side-link">👥 Applicants</a>
    <a href="#analytics" class="side-link">📊 Analytics</a>
    <a href="#add-job" class="side-link">＋ Add Job</a>
    <a href="#manage-jobs" class="side-link">▤ Manage Jobs</a>

    <div class="sidebar-bottom">

        <div class="user-mini">

            <div class="avatar">
                <?php echo strtoupper(substr($_SESSION["full_name"] ?? "A", 0, 1)); ?>
            </div>

            <div>
                <strong><?php echo $adminName; ?></strong>
                <small>Administrator</small>
            </div>

        </div>

        <a href="../logout.php" class="side-link logout-link">
            ↪ Logout
        </a>

    </div>

</aside>

<!-- Main Dashboard -->
<main class="dashboard-main">

    <header class="dashboard-header">

        <div>
            <span class="eyebrow">ADMINISTRATION</span>

            <h1>Admin Dashboard</h1>

            <p>Manage job vacancies and monitor platform activity.</p>
        </div>

        <a href="../index.php" class="secondary-btn">
            Visit Website ↗️
        </a>

    </header>

    <!-- Messages -->
    <?php if ($message !== ""): ?>

        <div class="admin-message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- Dashboard Statistics -->
    <section class="dashboard-stats">

        <div class="dash-stat">
            <span>Total Job Vacancies</span>
            <h2><?php echo $totalJobs; ?></h2>
            <small>Posted opportunities</small>
        </div>

        <div class="dash-stat">
            <span>Registered Applicants</span>
            <h2><?php echo $totalUsers; ?></h2>
            <small>Applicant accounts</small>
        </div>

        <div class="dash-stat">
            <span>Total Applications</span>
            <h2><?php echo $totalApplications; ?></h2>
            <small>Submitted applications</small>
        </div>

    </section>


    <!-- Application Analytics -->
    <section class="dashboard-section" id="analytics">

        <div class="section-top">

            <div>
                <h2>Application Analytics</h2>
                <p>Monitor application status across the platform.</p>
            </div>

        </div>

        <div class="analytics-grid">

            <div class="analytics-card">
                <span>Pending Applications</span>
                <h2><?php echo $statusCounts["pending"]; ?></h2>
                <small>Awaiting review</small>
            </div>

            <div class="analytics-card">
                <span>Accepted Applications</span>
                <h2><?php echo $statusCounts["accepted"]; ?></h2>
                <small>Successfully accepted</small>
            </div>

            <div class="analytics-card">
                <span>Rejected Applications</span>
                <h2><?php echo $statusCounts["rejected"]; ?></h2>
                <small>Not accepted</small>
            </div>

        </div>

        <div class="chart-card">

            <h3>Application Status Overview</h3>

            <div class="chart-container">
                <canvas id="applicationChart"></canvas>
            </div>

        </div>

    </section>


    <!-- Add Job -->
    <section class="dashboard-section" id="add-job">

        <div class="section-top">

            <h2>Post a New Job</h2>

            <p>Create a vacancy for applicants to discover.</p>

        </div>

        <form method="POST" class="admin-job-form">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <label>Job Title</label>

            <input type="text" name="title"
                   placeholder="e.g. Junior Web Developer" required>

            <label>Job Location</label>

            <input type="text" name="location"
                   placeholder="e.g. Mogadishu, Somalia">

            <label>Job Description</label>

            <textarea name="description" rows="5"
                      placeholder="Describe the job responsibilities and requirements..."
                      required></textarea>

            <button type="submit" name="add_job" class="admin-submit">
                + Publish Job Vacancy
            </button>

        </form>

    </section>


    <!-- Manage Jobs -->
    <section class="dashboard-section" id="manage-jobs">

        <div class="section-top">

            <h2>Manage Job Vacancies</h2>

            <p>All opportunities currently listed on the platform.</p>

        </div>

        <div class="application-table">

            <table>

                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Location</th>
                        <th>Date Posted</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($jobs && $jobs->num_rows > 0): ?>

                    <?php while ($job = $jobs->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($job["title"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($job["location"] ?? "Not specified"); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($job["created_at"])); ?>
                            </td>

                            <td>

                                <div style="display:flex; gap:8px; align-items:center;">

                                    <!-- Edit Button -->
                                    <a href="edit_job.php?id=<?php echo (int)$job["id"]; ?>"
                                       class="secondary-btn">
                                        Edit
                                    </a>

                                    <!-- Delete Button -->
                                    <form method="POST"
                                          onsubmit="return confirm('Delete this job vacancy?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="job_id"
                                               value="<?php echo (int)$job["id"]; ?>">

                                        <button type="submit"
                                                name="delete_job"
                                                class="delete-job">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="no-applications">
                            No job vacancies have been posted yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Footer -->
    <footer class="dashboard-footer">
        Job Application System © 2026
    </footer>

</main>


<!-- Application Chart -->
<script>

const applicationData = {

    labels: ["Pending", "Accepted", "Rejected"],

    datasets: [{

        data: [
            <?php echo $statusCounts["pending"]; ?>,
            <?php echo $statusCounts["accepted"]; ?>,
            <?php echo $statusCounts["rejected"]; ?>
        ],

        backgroundColor: [
            "#f5b942",
            "#13a58a",
            "#e46b6b"
        ],

        borderWidth: 0,
        hoverOffset: 8

    }]

};

new Chart(document.getElementById("applicationChart"), {

    type: "doughnut",

    data: applicationData,

    options: {

        responsive: true,
        maintainAspectRatio: false,
        cutout: "68%",

        plugins: {

            legend: {

                position: "bottom",

                labels: {
                    padding: 22,
                    usePointStyle: true
                }

            }

        }

    }

});

</script>

</body>
</html>