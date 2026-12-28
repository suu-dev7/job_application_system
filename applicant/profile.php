<?php
session_start();
require_once "../config/session_timeout.php";
require_once "../config/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "applicant") {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($full_name === "") {
        $message = "Name cannot be empty.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "UPDATE users SET full_name = ?, phone = ? WHERE id = ?"
        );
        $stmt->bind_param("ssi", $full_name, $phone, $user_id);

        if ($stmt->execute()) {

            $_SESSION["full_name"] = $full_name;

            // Profile picture upload
            if (isset($_FILES["profile_picture"]) &&
                $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {

                $file = $_FILES["profile_picture"];

                if ($file["error"] !== UPLOAD_ERR_OK) {
                    $message = "Image upload failed.";
                    $message_type = "error";

                } elseif ($file["size"] > 2 * 1024 * 1024) {
                    $message = "Image must be smaller than 2MB.";
                    $message_type = "error";

                } else {

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file["tmp_name"]);

                    $allowed = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    if (!isset($allowed[$mime])) {
                        $message = "Only JPG, PNG and WEBP images are allowed.";
                        $message_type = "error";

                    } else {

                        $uploadDir = "../uploads/profiles/";

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        $fileName = bin2hex(random_bytes(16))
                            . "." . $allowed[$mime];

                        $destination = $uploadDir . $fileName;
                        $databasePath = "uploads/profiles/" . $fileName;

                        if (move_uploaded_file($file["tmp_name"], $destination)) {

                            $imageStmt = $conn->prepare(
                                "UPDATE users SET profile_picture = ? WHERE id = ?"
                            );

                            $imageStmt->bind_param(
                                "si",
                                $databasePath,
                                $user_id
                            );

                            if ($imageStmt->execute()) {
                                $message = "Profile and picture updated successfully!";
                                $message_type = "success";
                            } else {
                                unlink($destination);
                                $message = "Could not save picture information.";
                                $message_type = "error";
                            }

                        } else {
                            $message = "Could not upload your picture.";
                            $message_type = "error";
                        }
                    }
                }
            } else {
                $message = "Profile updated successfully!";
                $message_type = "success";
            }
        } else {
            $message = "Unable to update profile.";
            $message_type = "error";
        }
    }
}

$stmt = $conn->prepare(
    "SELECT full_name, first_name, last_name, username,
            email, phone, profile_picture
     FROM users WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User account not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Job Application System</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .profile-wrapper {
            max-width: 750px;
            margin: 40px auto;
            padding: 25px;
        }

        .profile-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.06);
        }

        .profile-card input {
            width: 100%;
            padding: 12px;
            margin: 10px 0 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .profile-picture {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 20px;
        }

        .success { color: green; }
        .error { color: red; }
    </style>
</head>

<body>

<div class="profile-wrapper">
    <div class="profile-card">

        <h1>My Profile</h1>
        <p>Manage your personal account information.</p>

        <?php if ($message): ?>
            <p class="<?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($user["profile_picture"])): ?>
            <img
                src="../<?= htmlspecialchars($user["profile_picture"]) ?>"
                alt="Profile picture"
                class="profile-picture"
            >
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Full Name</label>
            <input type="text" name="full_name"
                value="<?= htmlspecialchars($user["full_name"]) ?>"
                required>

            <label>First Name</label>
            <input type="text"
                value="<?= htmlspecialchars($user["first_name"] ?? "") ?>"
                readonly>

            <label>Last Name</label>
            <input type="text"
                value="<?= htmlspecialchars($user["last_name"] ?? "") ?>"
                readonly>

            <label>Username</label>
            <input type="text"
                value="<?= htmlspecialchars($user["username"] ?? "") ?>"
                readonly>

            <label>Email Address</label>
            <input type="email"
                value="<?= htmlspecialchars($user["email"]) ?>"
                readonly>

            <label>Phone Number</label>
            <input type="tel" name="phone"
                value="<?= htmlspecialchars($user["phone"] ?? "") ?>">

            <label>Change Profile Picture</label>
            <input type="file" name="profile_picture"
                accept="image/jpeg,image/png,image/webp">

            <button type="submit" class="admin-submit">
                Update Profile
            </button>

        </form>

        <br>

        <a href="dashboard.php" class="admin-submit">
            Back to Dashboard
        </a>

    </div>
</div>

</body>
</html>