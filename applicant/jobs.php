<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";


if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "applicant") {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$query = $conn->prepare("
    SELECT 
        j.id,
        j.title,
        j.description,
        j.location,
        j.created_at,
        a.id AS application_id
    FROM jobs j
    LEFT JOIN applications a
        ON j.id = a.job_id AND a.user_id = ?
    ORDER BY j.created_at DESC
");

$query->bind_param("i", $user_id);
$query->execute();
$jobs = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Jobs | Job Application System</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .jobs-page {
            max-width: 1100px;
            margin: 40px auto;
            padding: 25px;
        }

        .jobs-heading {
            margin-bottom: 30px;
        }

        .jobs-heading h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 22px;
        }

        .job-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .job-card h2 {
            font-size: 21px;
            margin-bottom: 12px;
        }

        .job-location {
            color: #64748b;
            margin-bottom: 15px;
        }

        .job-description {
            line-height: 1.7;
            margin-bottom: 20px;
            color: #475569;
            white-space: pre-line;
        }

        .apply-btn {
            display: inline-block;
            padding: 11px 22px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
        }

        .apply-btn:hover {
            background: #1d4ed8;
        }

        .applied-label {
            color: #15803d;
            font-weight: bold;
        }

        .empty-jobs {
            padding: 35px;
            text-align: center;
            background: #f8fafc;
            border-radius: 12px;
        }

        @media (max-width: 600px) {
            .jobs-page {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="jobs-page">

    <div class="jobs-heading">
        <h1>Explore Available Jobs</h1>
        <p>Find opportunities and take the next step in your career.</p>
    </div>

    <?php if (isset($_GET["message"])): ?>
        <?php if ($_GET["message"] === "success"): ?>
            <p class="applied-label">Application submitted successfully!</p>
        <?php elseif ($_GET["message"] === "already_applied"): ?>
            <p>You have already applied for this job.</p>
        <?php elseif ($_GET["message"] === "invalid_job"): ?>
            <p>This job is no longer available.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($jobs->num_rows > 0): ?>

        <div class="jobs-grid">

            <?php while ($job = $jobs->fetch_assoc()): ?>

                <div class="job-card">

                    <h2>
                        <?= htmlspecialchars($job["title"]) ?>
                    </h2>

                    <p class="job-location">
                        📍 <?= htmlspecialchars($job["location"] ?? "Location not specified") ?>
                    </p>

                    <p class="job-description">
                        <?= htmlspecialchars($job["description"]) ?>
                    </p>

                    <?php if ($job["application_id"]): ?>

                        <span class="applied-label">
                            ✓ Already Applied
                        </span>

                    <?php else: ?>

                        <form action="apply.php" method="POST">
                            <input
                                type="hidden"
                                name="job_id"
                                value="<?= (int)$job["id"] ?>"
                            >

                            <button type="submit" class="apply-btn">
                                Apply Now →
                            </button>
                        </form>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-jobs">
            <h2>No Jobs Available</h2>
            <p>Please check again later for new opportunities.</p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>