<?php
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include('db.php');

// Initialize variables for error messages and success messages
$addError = $editError = $deleteError = $addSuccess = $editSuccess = $deleteSuccess = "";

// Handle adding a new administrator
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate inputs
    if (empty($username) || empty($password) || empty($confirm_password)) {
        $addError = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $addError = "Passwords do not match.";
    } else {
        // Check if the username already exists
        $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $addError = "Username already exists.";
        } else {
            // Insert the new admin
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed_password);

            if ($stmt->execute()) {
                $addSuccess = "Administrator added successfully.";
            } else {
                $addError = "Error adding administrator.";
            }
        }

        $stmt->close();
    }
}

// Handle editing an existing administrator
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_admin'])) {
    $admin_id = $_POST['admin_id'];
    $new_username = trim($_POST['new_username']);
    $new_password = trim($_POST['new_password']);
    $confirm_new_password = trim($_POST['confirm_new_password']);

    // Validate inputs
    if (empty($new_username) || empty($new_password) || empty($confirm_new_password)) {
        $editError = "All fields are required.";
    } elseif ($new_password !== $confirm_new_password) {
        $editError = "Passwords do not match.";
    } else {
        // Update the admin's username and password
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET username = ?, password = ? WHERE admin_id = ?");
        $stmt->bind_param("ssi", $new_username, $hashed_new_password, $admin_id);

        if ($stmt->execute()) {
            $editSuccess = "Administrator updated successfully.";
        } else {
            $editError = "Error updating administrator.";
        }

        $stmt->close();
    }
}

// Handle deleting an administrator
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_admin'])) {
    $admin_id = $_POST['admin_id'];

    // Prevent the current admin from deleting themselves
    if ($admin_id == $_SESSION['admin_id']) {
        $deleteError = "You cannot delete your own account.";
    } else {
        $stmt = $conn->prepare("DELETE FROM admins WHERE admin_id = ?");
        $stmt->bind_param("i", $admin_id);

        if ($stmt->execute()) {
            $deleteSuccess = "Administrator deleted successfully.";
        } else {
            $deleteError = "Error deleting administrator.";
        }

        $stmt->close();
    }
}

// Fetch all administrators
$admins = [];
$result = $conn->query("SELECT admin_id, username FROM admins");
while ($row = $result->fetch_assoc()) {
    $admins[] = $row;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Administrators</title>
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
        .actions {
            display: flex;
            justify-content: center;
            gap: 10px;
        }
    </style>
</head>
<body>
    <h2>Manage Administrators</h2>

    <!-- Add Administrator Form -->
    <form action="manage_admins.php" method="POST">
        <h3>Add New Administrator</h3>
        <?php if (!empty($addError)): ?>
            <p class="error"><?php echo $addError; ?></p>
        <?php endif; ?>
        <?php if (!empty($addSuccess)): ?>
            <p class="success"><?php echo $addSuccess; ?></p>
        <?php endif; ?>

        <label for="username">Username:</label>
        <input type="text" name="username" id="username" required>

        <label for="password">Password:</label>
        <input type="password" name="password" id="password" required>

        <label for="confirm_password">Confirm Password:</label>
        <input type="password" name="confirm_password" id="confirm_password" required>

        <button type="submit" name="add_admin">Add Administrator</button>
    </form>

    <!-- Edit Administrator Form -->
    <form action="manage_admins.php" method="POST">
        <h3>Edit Administrator</h3>
        <?php if (!empty($editError)): ?>
            <p class="error"><?php echo $editError; ?></p>
        <?php endif; ?>
        <?php if (!empty($editSuccess)): ?>
            <p class="success"><?php echo $editSuccess; ?></p>
        <?php endif; ?>

        <label for="admin_id">Select Administrator:</label>
        <select name="admin_id" id="admin_id" required>
            <option value="">Select an admin</option>
            <?php foreach ($admins as $admin): ?>
                <option value="<?php echo $admin['admin_id']; ?>"><?php echo $admin['username']; ?></option>
            <?php endforeach; ?>
        </select>

        <label for="new_username">New Username:</label>
        <input type="text" name="new_username" id="new_username" required>

        <label for="new_password">New Password:</label>
        <input type="password" name="new_password" id="new_password" required>

        <label for="confirm_new_password">Confirm New Password:</label>
        <input type="password" name="confirm_new_password" id="confirm_new_password" required>

        <button type="submit" name="edit_admin">Edit Administrator</button>
    </form>

    <!-- Delete Administrator Form -->
    <form action="manage_admins.php" method="POST">
        <h3>Delete Administrator</h3>
        <?php if (!empty($deleteError)): ?>
            <p class="error"><?php echo $deleteError; ?></p>
        <?php endif; ?>
        <?php if (!empty($deleteSuccess)): ?>
            <p class="success"><?php echo $deleteSuccess; ?></p>
        <?php endif; ?>

        <label for="admin_id_delete">Select Administrator:</label>
        <select name="admin_id" id="admin_id_delete" required>
            <option value="">Select an admin</option>
            <?php foreach ($admins as $admin): ?>
                <option value="<?php echo $admin['admin_id']; ?>"><?php echo $admin['username']; ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" name="delete_admin">Delete Administrator</button>
    </form>

    <!-- Display Current Administrators -->
    <h3>Current Administrators</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admins as $admin): ?>
                <tr>
                    <td><?php echo $admin['admin_id']; ?></td>
                    <td><?php echo $admin['username']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
