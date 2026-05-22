<?php
include('db.php'); // Include the database connection

// Define registration start and end times (adjust format and values as needed)
$registration_start = strtotime("2026-04-14 08:00:00"); // Start time
$registration_end = strtotime("2026-04-14 12:00:00"); // End time
$current_time = time(); // Current server time

// Check voting status
$is_registration_open = ($current_time >= $registration_start && $current_time <= $registration_end);

// Initialize variables for error messages
$studentNumberError = $firstnameError = $lastnameError = $emailError = $passwordError = $confirmPasswordError = $registrationError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the form data
    $student_number = trim($_POST['student_number']);
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate the form data
    if (empty($student_number)) {
        $studentNumberError = "Student Number is required";
    }

    if (empty($firstname)) {
        $firstnameError = "First name is required";
    }

    if (empty($lastname)) {
        $lastnameError = "Last name is required";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emailError = "Valid email is required";
    } else {
        // Check if the email already exists
        $emailCheckQuery = "SELECT * FROM students WHERE email='$email'";
        $result = $conn->query($emailCheckQuery);
        if ($result->num_rows > 0) {
            $emailError = "Email is already registered";
        }
    }

    if (empty($password)) {
        $passwordError = "Password is required";
    } elseif (strlen($password) < 6) {
        $passwordError = "Password must be at least 6 characters long";
    }

    if ($password !== $confirm_password) {
        $confirmPasswordError = "Passwords do not match";
    }

    // If there are no errors, insert the data into the database
    if (empty($studentNumberError) && empty($firstnameError) && empty($lastnameError) && empty($emailError) && empty($passwordError) && empty($confirmPasswordError)) {
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Prepare the SQL statement
        $stmt = $conn->prepare("INSERT INTO students (student_number, firstname, lastname, email, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $student_number, $firstname, $lastname, $email, $hashedPassword);

        if ($stmt->execute()) {
            echo "Registration successful!";
            // Optionally redirect to a login page or student home page
            header("Location: login.php");
        } else {
            $registrationError = "Error: " . $stmt->error;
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
    <title>Student Registration</title>
    <style>
        /* Basic styling for the form */
        form {
            max-width: 500px;
            margin: auto;
            padding: 1em;
            background: #f9f9f9;
            border-radius: 5px;
        }

        input[type="text"],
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
        #timer {
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
    <script>
        function startCountdown(registrationStart, registrationEnd) {
            const currentTime = Math.floor(Date.now() / 1000);
            let startDiff = registrationStart - currentTime;
            let endDiff = registrationEnd - currentTime;

            const timerElement = document.getElementById('timer');

            function updateTimer() {
                const now = Math.floor(Date.now() / 1000);

                if (now < registrationStart) {
                    startDiff--;
                    timerElement.innerHTML = `Registration starts in: ${formatTime(startDiff)}`;
                } else if (now >= registrationStart && now <= registrationEnd) {
                    endDiff--;
                    timerElement.innerHTML = `Registration ends in: ${formatTime(endDiff)}`;
                } else {
                    timerElement.innerHTML = "Registration has ended.";
                    clearInterval(timerInterval);
                }
            }

            function formatTime(seconds) {
                const days = Math.floor(seconds / (3600 * 24));
                seconds %= (3600 * 24);
                const hours = Math.floor(seconds / 3600);
                seconds %= 3600;
                const minutes = Math.floor(seconds / 60);
                const secs = seconds % 60;
                return `${days}d ${hours}h ${minutes}m ${secs}s`;
            }

            const timerInterval = setInterval(updateTimer, 1000);
            updateTimer(); // Initial call to set timer immediately
        }
    </script>
</head>
<body onload="startCountdown(<?php echo $registration_start; ?>, <?php echo $registration_end; ?>)">
    <h2>Student Registration</h2>
    <div id="timer"></div><br>

    <form action="register.php" method="POST">
        <label for="student_number">Student Number</label>
        <input type="text" name="student_number" id="student_number" value="<?php echo isset($student_number) ? $student_number : ''; ?>">
        <span class="error"><?php echo $studentNumberError; ?></span>

        <label for="firstname">First Name</label>
        <input type="text" name="firstname" id="firstname" value="<?php echo isset($firstname) ? $firstname : ''; ?>">
        <span class="error"><?php echo $firstnameError; ?></span>

        <label for="lastname">Last Name</label>
        <input type="text" name="lastname" id="lastname" value="<?php echo isset($lastname) ? $lastname : ''; ?>">
        <span class="error"><?php echo $lastnameError; ?></span>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="<?php echo isset($email) ? $email : ''; ?>">
        <span class="error"><?php echo $emailError; ?></span>

        <label for="password">Password</label>
        <input type="password" name="password" id="password">
        <span class="error"><?php echo $passwordError; ?></span>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password">
        <span class="error"><?php echo $confirmPasswordError; ?></span>

        <button type="submit" <?php echo !$is_registration_open ? 'disabled' : ''; ?>>Register Account</button>
        <span class="error"><?php echo $registrationError; ?></span>
    </form>
</body>
</html>
