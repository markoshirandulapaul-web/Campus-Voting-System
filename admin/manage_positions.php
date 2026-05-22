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

// Handle adding a new position
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_position'])) {
    $position_name = trim($_POST['position_name']);

    // Validate the position name
    if (empty($position_name)) {
        $addError = "Position name is required.";
    } else {
        // Check if the position already exists
        $stmt = $conn->prepare("SELECT position_id FROM positions WHERE position_name = ?");
        $stmt->bind_param("s", $position_name);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $addError = "This position already exists.";
        } else {
            // Insert the new position
            $stmt = $conn->prepare("INSERT INTO positions (position_name) VALUES (?)");
            $stmt->bind_param("s", $position_name);

            if ($stmt->execute()) {
                $addSuccess = "Position added successfully.";
            } else {
                $addError = "Error adding position.";
            }
        }

        $stmt->close();
    }
}

// Handle updating a position
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_position'])) {
    $position_id = $_POST['position_id'];
    $new_position_name = trim($_POST['new_position_name']);

    // Validate the new position name
    if (empty($new_position_name)) {
        $updateError = "New position name is required.";
    } else {
        // Check if the new position name already exists
        $stmt = $conn->prepare("SELECT position_id FROM positions WHERE position_name = ? AND position_id != ?");
        $stmt->bind_param("si", $new_position_name, $position_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $updateError = "This position name already exists.";
        } else {
            // Update the position name
            $stmt = $conn->prepare("UPDATE positions SET position_name = ? WHERE position_id = ?");
            $stmt->bind_param("si", $new_position_name, $position_id);

            if ($stmt->execute()) {
                $updateSuccess = "Position updated successfully.";
            } else {
                $updateError = "Error updating position.";
            }
        }

        $stmt->close();
    }
}

// Handle deleting a position
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_position'])) {
    $position_id = $_POST['position_id'];

    // Check if the position exists and delete it
    $stmt = $conn->prepare("DELETE FROM positions WHERE position_id = ?");
    $stmt->bind_param("i", $position_id);

    if ($stmt->execute()) {
        $deleteSuccess = "Position deleted successfully.";
    } else {
        $deleteError = "Error deleting position.";
    }

    $stmt->close();
}

// Fetch all positions
$positions = [];
$result = $conn->query("SELECT position_id, position_name FROM positions");
while ($row = $result->fetch_assoc()) {
    $positions[] = $row;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Positions</title>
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
        input[type="text"], select {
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
    <h2>Manage Positions</h2>

    <!-- Add Position Form -->
    <form action="manage_positions.php" method="POST">
        <h3>Add New Position</h3>
        <?php if (!empty($addError)): ?>
            <p class="error"><?php echo $addError; ?></p>
        <?php endif; ?>
        <?php if (!empty($addSuccess)): ?>
            <p class="success"><?php echo $addSuccess; ?></p>
        <?php endif; ?>

        <label for="position_name">Position Name:</label>
        <input type="text" name="position_name" id="position_name" required>

        <button type="submit" name="add_position">Add Position</button>
    </form>

    <!-- Update Position Form -->
    <form action="manage_positions.php" method="POST">
        <h3>Update Position</h3>
        <?php if (!empty($updateError)): ?>
            <p class="error"><?php echo $updateError; ?></p>
        <?php endif; ?>
        <?php if (!empty($updateSuccess)): ?>
            <p class="success"><?php echo $updateSuccess; ?></p>
        <?php endif; ?>

        <label for="position_id">Select Position:</label>
        <select name="position_id" id="position_id" required>
            <option value="">Select a position</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>"><?php echo $position['position_name']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="new_position_name">New Position Name:</label>
        <input type="text" name="new_position_name" id="new_position_name" required>

        <button type="submit" name="update_position">Update Position</button>
    </form>

    <!-- Delete Position Form -->
    <form action="manage_positions.php" method="POST">
        <h3>Delete Position</h3>
        <?php if (!empty($deleteError)): ?>
            <p class="error"><?php echo $deleteError; ?></p>
        <?php endif; ?>
        <?php if (!empty($deleteSuccess)): ?>
            <p class="success"><?php echo $deleteSuccess; ?></p>
        <?php endif; ?>

        <label for="position_id_delete">Select Position:</label>
        <select name="position_id" id="position_id_delete" required>
            <option value="">Select a position</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>"><?php echo $position['position_name']; ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" name="delete_position">Delete Position</button>
    </form>

    <!-- Display Current Positions -->
    <h3>Current Positions</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Position Name</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($positions as $position): ?>
                <tr>
                    <td><?php echo $position['position_id']; ?></td>
                    <td><?php echo $position['position_name']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
