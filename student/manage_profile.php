<?php
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

include('db.php');

// Initialize variables for error messages and success message
$emailError = $currentPasswordError = $newPasswordError = $confirmPasswordError = $updateError = $updateSuccess = "";

// Fetch current student information
$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT email FROM students WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($current_email);
$stmt->fetch();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate email
    if (empty($email)) {
        $emailError = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emailError = "Invalid email format.";
    }

    // Validate current password if changing password
    if (!empty($new_password) || !empty($confirm_password)) {
        if (empty($current_password)) {
            $currentPasswordError = "Current password is required to change password.";
        } else {
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM students WHERE student_id = ?");
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $stmt->bind_result($db_password);
            $stmt->fetch();
            $stmt->close();

            if (!password_verify($current_password, $db_password)) {
                $currentPasswordError = "Current password is incorrect.";
            }
        }

        // Validate new password
        if (empty($new_password)) {
            $newPasswordError = "New password is required.";
        } elseif (strlen($new_password) < 6) {
            $newPasswordError = "Password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $confirmPasswordError = "Passwords do not match.";
        }
    }

    // If no errors, update the information
    if (empty($emailError) && empty($currentPasswordError) && empty($newPasswordError) && empty($confirmPasswordError)) {
        $updateQuery = "UPDATE students SET email = ?";

        // If new password is provided and validated, update it as well
        if (!empty($new_password)) {
            $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $updateQuery .= ", password = ?";
        }

        $updateQuery .= " WHERE student_id = ?";
        $stmt = $conn->prepare($updateQuery);

        if (!empty($new_password)) {
            $stmt->bind_param("ssi", $email, $new_password_hashed, $student_id);
        } else {
            $stmt->bind_param("si", $email, $student_id);
        }

        if ($stmt->execute()) {
            $updateSuccess = "Profile updated successfully!";
        } else {
            $updateError = "Error updating profile. Please try again.";
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Profile</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        form {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
        .error {
            color: red;
            font-size: 0.9em;
        }
        .success {
            color: green;
            font-size: 1em;
        }
    </style>
</head>
<body>
    <h2>Manage Profile</h2>

    <?php if (!empty($updateSuccess)): ?>
        <p class="success"><?php echo $updateSuccess; ?></p>
    <?php endif; ?>

    <?php if (!empty($updateError)): ?>
        <p class="error"><?php echo $updateError; ?></p>
    <?php endif; ?>

    <form action="manage_profile.php" method="POST">
        <label for="email">Email:</label>
        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($current_email); ?>">
        <span class="error"><?php echo $emailError; ?></span>

        <label for="current_password">Current Password:</label>
        <input type="password" name="current_password" id="current_password">
        <span class="error"><?php echo $currentPasswordError; ?></span>

        <label for="new_password">New Password:</label>
        <input type="password" name="new_password" id="new_password">
        <span class="error"><?php echo $newPasswordError; ?></span>

        <label for="confirm_password">Confirm New Password:</label>
        <input type="password" name="confirm_password" id="confirm_password">
        <span class="error"><?php echo $confirmPasswordError; ?></span>

        <button type="submit">Update Profile</button>
    </form>
</body>
</html>
