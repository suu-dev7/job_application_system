<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";

// Admin access protection
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$message = "";
$messageType = "success";

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle account actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $user_id = (int)($_POST["user_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    // Prevent admin from managing their own account here
    if ($user_id <= 0 || $user_id === (int)$_SESSION["user_id"]) {
        $message = "Invalid account selected.";
        $messageType = "error";

    } elseif ($action === "activate" || $action === "deactivate") {

        $newStatus = ($action === "activate") ? "active" : "not active";

        $stmt = $conn->prepare(
            "UPDATE users SET status = ?
             WHERE id = ? AND role = 'applicant'"
        );

        $stmt->bind_param("si", $newStatus, $user_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Applicant account status updated successfully.";
        } else {
            $message = "Account status could not be updated.";
            $messageType = "error";
        }

    } elseif ($action === "delete") {

        $check = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM applications
             WHERE user_id = ?"
        );

        $check->bind_param("i", $user_id);
        $check->execute();

        $applicationCount = (int)$check->get_result()->fetch_assoc()["total"];

        if ($applicationCount > 0) {

            $message = "This applicant has applications and cannot be deleted.";
            $messageType = "error";

        } else {

            $delete = $conn->prepare(
                "DELETE FROM users
                 WHERE id = ? AND role = 'applicant'"
            );

            $delete->bind_param("i", $user_id);

            if ($delete->execute() && $delete->affected_rows > 0) {
                $message = "Applicant deleted successfully.";
            } else {
                $message = "Applicant could not be deleted.";
                $messageType = "error";
            }
        }
    }
}

// Search applicants
$search = trim($_GET["search"] ?? "");
$searchTerm = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT id, full_name, first_name, last_name,
            username, email, phone, profile_picture,
            status, created_at
     FROM users
     WHERE role = 'applicant'
     AND (
        full_name LIKE ?
        OR username LIKE ?
        OR email LIKE ?
     )
     ORDER BY created_at DESC"
);

$stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
$stmt->execute();

$users = $stmt->get_result();

// Applicant count
$totalApplicants = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'applicant'"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Applicants | Job Application System</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .users-summary {
            background: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .users-summary h2 {
            margin: 8px 0;
        }

        .user-search {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .user-search input {
            flex: 1;
            min-width: 200px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .user-search button,
        .action-btn {
            padding: 10px 14px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
        }

        .user-search button {
            background: #173f35;
            color: white;
        }

        .action-btn {
            margin: 3px;
            color: white;
        }

        .activate-btn {
            background: #159b72;
        }

        .deactivate-btn {
            background: #d99a28;
        }

        .delete-btn {
            background: #d9534f;
        }

        .status-label {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .active-status {
            background: #d8f5e8;
            color: #13764e;
        }

        .inactive-status {
            background: #ffe2e2;
            color: #b42318;
        }

        .user-photo {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-actions form {
            display: inline-block;
        }

        .admin-message {
            margin-bottom: 20px;
        }
    </style>
</head>

<body class="dashboard-body">

<aside class="sidebar">

    <a href="../index.php" class="logo">
        Job<span>Application.</span>
    </a>

    <p class="sidebar-label">ADMIN MENU</p>

    <a href="dashboard.php" class="side-link">▦ Dashboard</a>

    <a href="applications.php" class="side-link">▣ Applications</a>

    <a href="users.php" class="side-link active">👥 Applicants</a>

    <a href="dashboard.php#analytics" class="side-link">📊 Analytics</a>

    <a href="dashboard.php#add-job" class="side-link">＋ Add Job</a>

    <a href="dashboard.php#manage-jobs" class="side-link">▤ Manage Jobs</a>

    <div class="sidebar-bottom">

        <div class="user-mini">
            <div class="avatar">
                <?php echo strtoupper(substr($_SESSION["full_name"] ?? "A", 0, 1)); ?>
            </div>

            <div>
                <strong><?php echo htmlspecialchars($_SESSION["full_name"] ?? "Admin"); ?></strong>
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
            <h1>Manage Applicants</h1>
            <p>View and manage registered applicant accounts.</p>
        </div>

        <a href="dashboard.php" class="secondary-btn">
            ← Dashboard
        </a>

    </header>

    <?php if ($message !== ""): ?>

        <div class="admin-message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <section class="users-summary">

        <span>Total Registered Applicants</span>

        <h2><?php echo (int)$totalApplicants; ?></h2>

        <small>Applicant accounts on the platform</small>

    </section>

    <!-- Search -->
    <form method="GET" class="user-search">

        <input
            type="text"
            name="search"
            placeholder="Search by name, username or email..."
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">Search</button>

        <a href="users.php" class="secondary-btn">Reset</a>

    </form>

    <!-- Applicants Table -->
    <div class="application-table">

        <table>

            <thead>

                <tr>
                    <th>Photo</th>
                    <th>Applicant</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

            <?php if ($users && $users->num_rows > 0): ?>

                <?php while ($user = $users->fetch_assoc()): ?>

                    <tr>

                        <td>

                            <?php if (!empty($user["profile_picture"])): ?>

                                <img
                                    src="../<?php echo htmlspecialchars($user["profile_picture"]); ?>"
                                    class="user-photo"
                                    alt="Applicant photo"
                                >

                            <?php else: ?>

                                <div class="avatar">
                                    <?php echo strtoupper(substr($user["full_name"] ?? "U", 0, 1)); ?>
                                </div>

                            <?php endif; ?>

                        </td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($user["full_name"]); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["username"] ?? "—"); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["email"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user["phone"] ?? "—"); ?>
                        </td>

                        <td>

                            <?php if ($user["status"] === "active"): ?>

                                <span class="status-label active-status">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="status-label inactive-status">
                                    Not Active
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($user["created_at"])); ?>
                        </td>

                        <td class="user-actions">

                            <?php if ($user["status"] === "active"): ?>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden" name="user_id"
                                           value="<?php echo (int)$user["id"]; ?>">

                                    <button type="submit"
                                            name="action"
                                            value="deactivate"
                                            class="action-btn deactivate-btn">
                                        Deactivate
                                    </button>
                                </form>

                            <?php else: ?>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden" name="user_id"
                                           value="<?php echo (int)$user["id"]; ?>">

                                    <button type="submit"
                                            name="action"
                                            value="activate"
                                            class="action-btn activate-btn">
                                        Activate
                                    </button>
                                </form>

                            <?php endif; ?>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this applicant?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                <input type="hidden" name="user_id"
                                       value="<?php echo (int)$user["id"]; ?>">

                                <button type="submit"
                                        name="action"
                                        value="delete"
                                        class="action-btn delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="no-applications">
                        No applicants found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <footer class="dashboard-footer">
        Job Application System © 2026
    </footer>

</main>

</body>
</html>