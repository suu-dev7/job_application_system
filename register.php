<?php
session_start();
require_once "config/db.php";

$message = "";
$message_type = "";

$old = [
    "first_name" => "",
    "last_name" => "",
    "sex" => "",
    "username" => "",
    "phone" => "",
    "email" => ""
];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!is_string($submittedToken) || !hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $message = "Invalid request. Please refresh the page and try again.";
        $message_type = "error";
    } else {
        $first_name = trim($_POST["first_name"] ?? "");
        $last_name = trim($_POST["last_name"] ?? "");
        $full_name = $first_name . " " . $last_name;
        $sex = $_POST["sex"] ?? "";
        $username = trim($_POST["username"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $email = strtolower(trim($_POST["email"] ?? ""));
        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        $old = [
            "first_name" => $first_name,
            "last_name" => $last_name,
            "sex" => $sex,
            "username" => $username,
            "phone" => $phone,
            "email" => $email
        ];

        if (
            $first_name === "" || $last_name === "" ||
            $sex === "" || $username === "" ||
            $phone === "" || $email === "" ||
            $password === "" || $confirm_password === ""
        ) {
            $message = "Please fill in all required fields.";
            $message_type = "error";
        } elseif (
            !preg_match("/^[a-zA-Z .'-]{2,50}$/", $first_name) ||
            !preg_match("/^[a-zA-Z .'-]{2,50}$/", $last_name)
        ) {
            $message = "Please enter valid first and last names.";
            $message_type = "error";
        } elseif (!in_array($sex, ["Male", "Female"], true)) {
            $message = "Please select a valid option.";
            $message_type = "error";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
            $message_type = "error";
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
            $message = "Username must be 3-30 characters and contain only letters, numbers, dots, underscores or hyphens.";
            $message_type = "error";
        } elseif (!preg_match('/^[0-9+() -]{7,20}$/', $phone)) {
            $message = "Please enter a valid phone number.";
            $message_type = "error";
        } elseif (strlen($password) < 8) {
            $message = "Password must be at least 8 characters.";
            $message_type = "error";
        } elseif ($password !== $confirm_password) {
            $message = "Passwords do not match.";
            $message_type = "error";
        } elseif (
            !isset($_FILES["profile_picture"]) ||
            $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_OK
        ) {
            $message = "Please upload a profile picture.";
            $message_type = "error";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $message = "This email is already registered.";
                $message_type = "error";
            } else {
                $checkUser = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
                $checkUser->bind_param("s", $username);
                $checkUser->execute();

                if ($checkUser->get_result()->num_rows > 0) {
                    $message = "This username is already taken.";
                    $message_type = "error";
                } else {
                    $file = $_FILES["profile_picture"];

                    if ($file["size"] > 2 * 1024 * 1024) {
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
                            $uploadDir = __DIR__ . "/uploads/profiles/";

                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0755, true);
                            }

                            $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
                            $filePath = $uploadDir . $fileName;
                            $databasePath = "uploads/profiles/" . $fileName;

                            if (move_uploaded_file($file["tmp_name"], $filePath)) {
                                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                                $role = "applicant";
                                $status = "active";

                                $stmt = $conn->prepare(
                                    "INSERT INTO users
                                    (full_name, first_name, last_name, sex,
                                     username, phone, email, password,
                                     profile_picture, role, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                                );

                                $stmt->bind_param(
                                    "sssssssssss",
                                    $full_name,
                                    $first_name,
                                    $last_name,
                                    $sex,
                                    $username,
                                    $phone,
                                    $email,
                                    $hashed_password,
                                    $databasePath,
                                    $role,
                                    $status
                                );

                                if ($stmt->execute()) {
                                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                                    header("Location: login.php?registered=1");
                                    exit;
                                } else {
                                    if (file_exists($filePath)) {
                                        unlink($filePath);
                                    }
                                    $message = "Registration failed. Please try again.";
                                    $message_type = "error";
                                }

                                $stmt->close();
                            } else {
                                $message = "Could not upload your picture.";
                                $message_type = "error";
                            }
                        }
                    }
                }

                $checkUser->close();
            }

            $check->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Job Application System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-form form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .auth-form input,
        .auth-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .auth-form label {
            font-weight: 600;
        }
        .auth-form input[type="file"] {
            padding: 9px;
            background: #f8fafc;
        }
    </style>
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-image">
        <img src="assets/images/interview.jpg" alt="Professional job interview">
        <div class="auth-image-text">
            <h2>Your next opportunity begins here.</h2>
            <p>Create your account and take the first step toward your career.</p>
        </div>
    </div>
    <div class="auth-form">
        <a href="index.php" class="logo">
            Job<span>Application.</span>
        </a>
        <h1>Create your account</h1>
        <p class="auth-subtitle">
            Join us and discover new opportunities.
        </p>
        <?php if (!empty($message)): ?>
            <div class="message <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <label>First Name</label>
            <input type="text" name="first_name" placeholder="Enter first name" value="<?= htmlspecialchars($old["first_name"]) ?>" required>
            <label>Last Name</label>
            <input type="text" name="last_name" placeholder="Enter last name" value="<?= htmlspecialchars($old["last_name"]) ?>" required>
            <label>Sex</label>
            <select name="sex" required>
                <option value="" <?= $old["sex"] === "" ? "selected" : "" ?>>Select</option>
                <option value="Male" <?= $old["sex"] === "Male" ? "selected" : "" ?>>Male</option>
                <option value="Female" <?= $old["sex"] === "Female" ? "selected" : "" ?>>Female</option>
            </select>
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a username" value="<?= htmlspecialchars($old["username"]) ?>" minlength="3" maxlength="30" required>
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="Enter phone number" value="<?= htmlspecialchars($old["phone"]) ?>" required>
            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="<?= htmlspecialchars($old["email"]) ?>" required>
            <label>Password</label>
            <input type="password" name="password" placeholder="At least 8 characters" minlength="8" required>
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm your password" minlength="8" required>
            <label>Profile Picture</label>
            <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp" required>
            <button type="submit" class="auth-submit">
                Create Account →
            </button>
        </form>
        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Login</a>
        </p>
        <a href="index.php" class="back-home">
            ← Back to homepage
        </a>
    </div>
</div>
</body>
</html>