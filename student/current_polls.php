<?php
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

include('db.php');

// Initialize variables
$positions = [];
$candidates = [];
$position_id = 0;
$voteSuccess = $voteError = "";

// Define voting start and end times (adjust format and values as needed)
$voting_start = strtotime("2026-04-14 09:00:00"); // Start time
$voting_end = strtotime("2026-04-14 16:00:00"); // End time
$current_time = time(); // Current server time

// Check voting status
$is_voting_open = ($current_time >= $voting_start && $current_time <= $voting_end);

// Fetch all available positions
$positionQuery = "SELECT * FROM positions";
$positionResult = $conn->query($positionQuery);

if ($positionResult->num_rows > 0) {
    while ($row = $positionResult->fetch_assoc()) {
        $positions[] = $row;
    }
}

// Handle position selection and candidate fetching
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['position_id'])) {
    $position_id = intval($_POST['position_id']);

    // Fetch candidates for the selected position
    $candidateQuery = "SELECT * FROM candidates WHERE position_id = ?";
    $stmt = $conn->prepare($candidateQuery);
    $stmt->bind_param("i", $position_id);
    $stmt->execute();
    $candidateResult = $stmt->get_result();

    if ($candidateResult->num_rows > 0) {
        while ($row = $candidateResult->fetch_assoc()) {
            $candidates[] = $row;
        }
    }
    $stmt->close();
}

// Handle voting
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['candidate_id'])) {
    $candidate_id = intval($_POST['candidate_id']);
    $student_id = $_SESSION['student_id'];

    // Determine the position of the selected candidate
    $positionQuery = "SELECT position_id FROM candidates WHERE candidate_id = ?";
    $stmt = $conn->prepare($positionQuery);
    $stmt->bind_param("i", $candidate_id);
    $stmt->execute();
    $stmt->bind_result($position_id);
    $stmt->fetch();
    $stmt->close();

    // Check if the student has already voted for this position
    $voteCheckQuery = "SELECT * FROM votes WHERE student_id = ? AND candidate_id IN (SELECT candidate_id FROM candidates WHERE position_id = ?)";
    $stmt = $conn->prepare($voteCheckQuery);
    $stmt->bind_param("ii", $student_id, $position_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $voteError = "You have already voted for this position!";
    } else {
        // Insert the vote
        $voteQuery = "INSERT INTO votes (student_id, candidate_id) VALUES (?, ?)";
        $stmt = $conn->prepare($voteQuery);
        $stmt->bind_param("ii", $student_id, $candidate_id);

        if ($stmt->execute()) {
            $voteSuccess = "Your vote has been cast successfully!";
        } else {
            $voteError = "There was an error casting your vote. Please try again.";
        }
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Polls</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .message {
            color: green;
            margin-top: 10px;
        }
        .error {
            color: red;
            margin-top: 10px;
        }
        #timer {
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
    <script>
        function startCountdown(votingStart, votingEnd) {
            const currentTime = Math.floor(Date.now() / 1000);
            let startDiff = votingStart - currentTime;
            let endDiff = votingEnd - currentTime;

            const timerElement = document.getElementById('timer');

            function updateTimer() {
                const now = Math.floor(Date.now() / 1000);

                if (now < votingStart) {
                    startDiff--;
                    timerElement.innerHTML = `Voting starts in: ${formatTime(startDiff)}`;
                } else if (now >= votingStart && now <= votingEnd) {
                    endDiff--;
                    timerElement.innerHTML = `Voting ends in: ${formatTime(endDiff)}`;
                } else {
                    timerElement.innerHTML = "Voting has ended.";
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
<body onload="startCountdown(<?php echo $voting_start; ?>, <?php echo $voting_end; ?>)">
    <h2>Current Polls</h2>
    <div id="timer"></div><br>

    <form method="POST" action="current_polls.php">
        <label for="position">Select Position:</label>
        <select name="position_id" id="position" onchange="this.form.submit()">
            <option value="">--Select Position--</option>
            <?php foreach ($positions as $position): ?>
                <option value="<?php echo $position['position_id']; ?>" <?php echo ($position_id == $position['position_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($position['position_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!empty($candidates)): ?>
        <h3>Candidates for <?php echo htmlspecialchars($positions[array_search($position_id, array_column($positions, 'position_id'))]['position_name']); ?>:</h3>
        <form method="POST" action="current_polls.php">
            <?php foreach ($candidates as $candidate): ?>
                <input type="radio" name="candidate_id" value="<?php echo $candidate['candidate_id']; ?>" id="candidate_<?php echo $candidate['candidate_id']; ?>">
                <label for="candidate_<?php echo $candidate['candidate_id']; ?>"><?php echo htmlspecialchars($candidate['candidate_name']); ?></label><br>
            <?php endforeach; ?>
            <button type="submit" <?php echo !$is_voting_open ? 'disabled' : ''; ?>>Vote</button>
        </form>
    <?php else: ?>
        <p>No candidates available for the selected position.</p>
    <?php endif; ?>

    <?php if (!empty($voteSuccess)): ?>
        <p class="message"><?php echo $voteSuccess; ?></p>
    <?php endif; ?>

    <?php if (!empty($voteError)): ?>
        <p class="error"><?php echo $voteError; ?></p>
    <?php endif; ?>

   <script>
        // Enable the vote button only if a candidate is selected
        document.querySelectorAll('input[name="candidate_id"]').forEach(input => {
            input.addEventListener('change', function() {
                document.getElementById('voteButton').disabled = false;
            });
        });
   </script>
</body>
</html>
