<?php
include('db.php'); // Include the database connection
session_start();

// Initialize variables for error messages
$emailError = $passwordError = $loginError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the form data
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validate the form data
    if (empty($email)) {
        $emailError = "Email or Username is required";
    }

    if (empty($password)) {
        $passwordError = "Password is required";
    }

    // If no errors, check the credentials
    if (empty($emailError) && empty($passwordError)) {
        // Check if the email/username exists in the database
        $stmt = $conn->prepare("SELECT student_id, email, password FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($student_id, $db_email, $db_password);
        $stmt->fetch();

        if ($stmt->num_rows > 0 && password_verify($password, $db_password)) {
            // If credentials are correct, start a session and redirect to student home page
            $_SESSION['student_id'] = $student_id;
            header("Location: student_home.php");
            exit();
        } else {
            $loginError = "Invalid email/username or password!";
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
    <title>Student Login</title>
    <style>
        /* Basic styling for the form */
        form {
            max-width: 400px;
            margin: auto;
            padding: 1em;
            background: #f9f9f9;
            border-radius: 5px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 0.5em;
            margin: 0.5em 0;
        }

        .error {
            color: red;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <h2>Student Login</h2>
    <form action="login.php" method="POST">
        <label for="email">Email/Username</label>
        <input type="email" name="email" id="email" value="<?php echo isset($email) ? $email : ''; ?>">
        <span class="error"><?php echo $emailError; ?></span>

        <label for="password">Password</label>
        <input type="password" name="password" id="password">
        <span class="error"><?php echo $passwordError; ?></span>

        <button type="submit">Login</button>
        <span class="error"><?php echo $loginError; ?></span>
    </form>
</body>
</html>
