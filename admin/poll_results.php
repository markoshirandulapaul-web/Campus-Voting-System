<?php
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include('db.php');

// Initialize variables for error and success messages
$resultsError = $resultsSuccess = "";

// Fetch all positions
$positions = [];
$result = $conn->query("SELECT position_id, position_name FROM positions");
while ($row = $result->fetch_assoc()) {
    $positions[] = $row;
}

// Fetch poll results for selected position
$results = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['position_id'])) {
    $position_id = $_POST['position_id'];

    if (empty($position_id)) {
        $resultsError = "Please select a position.";
    } else {
        // Fetch the candidates and their vote counts for the selected position
        $stmt = $conn->prepare("
            SELECT candidates.candidate_name AS candidate_name, COUNT(votes.candidate_id) AS vote_count
            FROM candidates
            LEFT JOIN votes ON candidates.candidate_id = votes.candidate_id
            WHERE candidates.position_id = ?
            GROUP BY candidates.candidate_id
            ORDER BY vote_count DESC
        ");
        $stmt->bind_param("i", $position_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        } else {
            $resultsError = "No results found for the selected position.";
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
    <title>Poll Results</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        h2 {
            text-align: center;
        }
        form {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        select {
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table, th, td {
            border: 1px solid #ccc;
        }
        th, td {
            padding: 10px;
            text-align: center;
        }
    </style>
</head>
<body>
    <h2>Poll Results</h2>

    <!-- Select Position Form -->
    <form action="poll_results.php" method="POST">
        <h3>Select Position to View Results</h3>
        <?php if (!empty($resultsError)): ?>
            <p class="error"><?php echo $resultsError; ?></p>
        <?php endif; ?>

        <label for="position_id">Select Position:</label>
        <select name="position_id" id="position_id" required>
            <option value="">Select a position</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>"><?php echo $position['position_name']; ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">View Results</button>
    </form>

    <!-- Display Poll Results -->
    <?php if (!empty($results)): ?>
        <h3>Results for Position ID: <?php echo htmlspecialchars($_POST['position_id']); ?></h3>
        <table>
            <thead>
                <tr>
                    <th>Candidate Name</th>
                    <th>Vote Count</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $result): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($result['candidate_name']); ?></td>
                        <td><?php echo htmlspecialchars($result['vote_count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
