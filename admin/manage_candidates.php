<?php
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include('db.php');

// Initialize variables for error and success messages
$addError = $updateError = $deleteError = $addSuccess = $updateSuccess = $deleteSuccess = "";

// Handle adding a new candidate
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_candidate'])) {
    $position_id = $_POST['position_id'];
    $candidate_name = trim($_POST['candidate_name']);

    // Validate inputs
    if (empty($position_id) || empty($candidate_name)) {
        $addError = "Position and candidate name are required.";
    } else {
        // Check if the candidate already exists for this position
        $stmt = $conn->prepare("SELECT candidate_id FROM candidates WHERE position_id = ? AND candidate_name = ?");
        $stmt->bind_param("is", $position_id, $candidate_name);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $addError = "This candidate already exists for the selected position.";
        } else {
            // Insert the new candidate
            $stmt = $conn->prepare("INSERT INTO candidates (position_id, candidate_name) VALUES (?, ?)");
            $stmt->bind_param("is", $position_id, $candidate_name);

            if ($stmt->execute()) {
                $addSuccess = "Candidate added successfully.";
            } else {
                $addError = "Error adding candidate.";
            }
        }

        $stmt->close();
    }
}

// Handle updating a candidate
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_candidate'])) {
    $candidate_id = $_POST['candidate_id'];
    $position_id = $_POST['position_id'];
    $candidate_name = trim($_POST['candidate_name']);

    // Validate inputs
    if (empty($candidate_id) || empty($position_id) || empty($candidate_name)) {
        $updateError = "Candidate ID, position, and candidate name are required.";
    } else {
        // Update the candidate
        $stmt = $conn->prepare("UPDATE candidates SET position_id = ?, candidate_name = ? WHERE candidate_id = ?");
        $stmt->bind_param("isi", $position_id, $candidate_name, $candidate_id);

        if ($stmt->execute()) {
            $updateSuccess = "Candidate updated successfully.";
        } else {
            $updateError = "Error updating candidate.";
        }

        $stmt->close();
    }
}

// Handle deleting a candidate
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_candidate'])) {
    $candidate_id = $_POST['candidate_id'];

    // Check if the candidate exists and delete it
    $stmt = $conn->prepare("DELETE FROM candidates WHERE candidate_id = ?");
    $stmt->bind_param("i", $candidate_id);

    if ($stmt->execute()) {
        $deleteSuccess = "Candidate deleted successfully.";
    } else {
        $deleteError = "Error deleting candidate.";
    }

    $stmt->close();
}

// Fetch all positions
$positions = [];
$result = $conn->query("SELECT position_id, position_name FROM positions");
while ($row = $result->fetch_assoc()) {
    $positions[] = $row;
}

// Fetch all candidates
$candidates = [];
$result = $conn->query("SELECT candidate_id, position_id, candidate_name FROM candidates");
while ($row = $result->fetch_assoc()) {
    $candidates[] = $row;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates</title>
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
        input[type="text"],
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
    <h2>Manage Candidates</h2>

    <!-- Add Candidate Form -->
    <form action="manage_candidates.php" method="POST">
        <h3>Add New Candidate</h3>
        <?php if (!empty($addError)): ?>
            <p class="error"><?php echo $addError; ?></p>
        <?php endif; ?>
        <?php if (!empty($addSuccess)): ?>
            <p class="success"><?php echo $addSuccess; ?></p>
        <?php endif; ?>

        <label for="position_id">Select Position:</label>
        <select name="position_id" id="position_id" required>
            <option value="">Select a position</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>"><?php echo $position['position_name']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="candidate_name">Candidate Name:</label>
        <input type="text" name="candidate_name" id="candidate_name" required>

        <button type="submit" name="add_candidate">Add Candidate</button>
    </form>

    <!-- Update Candidate Form -->
    <form action="manage_candidates.php" method="POST">
        <h3>Update Candidate</h3>
        <?php if (!empty($updateError)): ?>
            <p class="error"><?php echo $updateError; ?></p>
        <?php endif; ?>
        <?php if (!empty($updateSuccess)): ?>
            <p class="success"><?php echo $updateSuccess; ?></p>
        <?php endif; ?>

        <label for="candidate_id">Select Candidate:</label>
        <select name="candidate_id" id="candidate_id" required>
            <option value="">Select a candidate</option>
            <?php foreach ($candidates as $candidate): ?>
                <option value="<?php echo $candidate['candidate_id']; ?>">
                    <?php echo $candidate['candidate_name'] . " (Position ID: " . $candidate['position_id'] . ")"; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="position_id">Select Position:</label>
        <select name="position_id" id="position_id" required>
            <option value="">Select a position</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>"><?php echo $position['position_name']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="candidate_name">New Candidate Name:</label>
        <input type="text" name="candidate_name" id="candidate_name" required>

        <button type="submit" name="update_candidate">Update Candidate</button>
    </form>

    <!-- Delete Candidate Form -->
    <form action="manage_candidates.php" method="POST">
        <h3>Delete Candidate</h3>
        <?php if (!empty($deleteError)): ?>
            <p class="error"><?php echo $deleteError; ?></p>
        <?php endif; ?>
        <?php if (!empty($deleteSuccess)): ?>
            <p class="success"><?php echo $deleteSuccess; ?></p>
        <?php endif; ?>

        <label for="candidate_id">Select Candidate:</label>
        <select name="candidate_id" id="candidate_id" required>
            <option value="">Select a candidate</option>
            <?php foreach ($candidates as $candidate): ?>
                <option value="<?php echo $candidate['candidate_id']; ?>">
                    <?php echo $candidate['candidate_name'] . " (Position ID: " . $candidate['position_id'] . ")"; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" name="delete_candidate">Delete Candidate</button>
    </form>

    <!-- Display Current Candidates -->
    <h3>Current Candidates</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Position ID</th>
                <th>Candidate Name</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($candidates as $candidate): ?>
                <tr>
                    <td><?php echo $candidate['candidate_id']; ?></td>
                    <td><?php echo $candidate['position_id']; ?></td>
                    <td><?php echo $candidate['candidate_name']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
