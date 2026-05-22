<?php
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Include a connection to the database if necessary (e.g., if you want to display some stats)
// include('db.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            text-align: center;
        }
        nav {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        a {
            text-decoration: none;
            color: #fff;
            background-color: #4CAF50;
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            display: block;
            text-align: center;
            width: 200px;
        }
        a:hover {
            background-color: #45a049;
        }
        .logout {
            background-color: #f44336;
        }
        .logout:hover {
            background-color: #d32f2f;
        }
    </style>
</head>
<body>
    <h1>Admin Control Panel</h1>
    <nav>
        <a href="manage_admins.php">Manage Administrators</a>
        <a href="manage_positions.php">Manage Positions</a>
        <a href="manage_candidates.php">Manage Candidates</a>
        <a href="poll_results.php">View Poll Results</a>
        <a href="logout.php" class="logout">Logout</a>
    </nav>
</body>
</html>
