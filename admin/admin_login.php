<?php
session_start();
include('db.php');

// Initialize variables for error messages
$loginError = "";

// Process the login form when submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Validate input
    if (empty($username) || empty($password)) {
        $loginError = "Please enter both username and password.";
    } else {
        // Check if the username exists in the admins table
        $query = "SELECT admin_id, password FROM admins WHERE username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($admin_id, $hashed_password);
        $stmt->fetch();
        $stmt->close();

        // Verify the password
       if ($admin_id && password_verify($password, $hashed_password)) {
            // Store admin information in session
            $_SESSION['admin_id'] = $admin_id;
            $_SESSION['username'] = $username;

            // Redirect to the admin control panel
            header("Location: admin_panel.php");
            exit();
        } else {
            $loginError = "Invalid username or password.";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 400px;
            margin: 0 auto;
            padding: 20px;
        }
        form {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
        }
        input[type="text"],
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
    </style>
</head>
<body>
    <h2>Admin Login</h2>

    <?php if (!empty($loginError)): ?>
        <p class="error"><?php echo $loginError; ?></p>
    <?php endif; ?>

    <form action="admin_login.php" method="POST">
        <label for="username">Username:</label>
        <input type="text" name="username" id="username" required>

        <label for="password">Password:</label>
        <input type="password" name="password" id="password" required>

        <button type="submit">Login</button>
    </form>
</body>
</html>
