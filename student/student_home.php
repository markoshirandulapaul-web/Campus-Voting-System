<?php
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

// Get the student's information (you can fetch more details if needed)
include('db.php');

$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT firstname, lastname FROM students WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($firstname, $lastname);
$stmt->fetch();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Home Page</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        h2 {
            color: #333;
        }
        nav a {
            display: inline-block;
            margin: 10px 0;
            padding: 10px 15px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        nav a:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <h2>Welcome, <?php echo htmlspecialchars($firstname . " " . $lastname); ?>!</h2>
    <p>Welcome to the Student Voting System. Use the links below to navigate:</p>

    <nav>
        <a href="current_polls.php">Current Polls</a><br>
        <a href="manage_profile.php">Manage Profile</a><br>
        <a href="logout.php">Logout</a>
    </nav>
</body>
</html>
