<?php
session_start();

// Destroy the session to log the user out
session_unset();
session_destroy();

// Redirect to the login page
 header("Location: admin_login.php"); // For admins, if separate logins are used

exit();
?>
