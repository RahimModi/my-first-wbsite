
<?php

session_start();

// Remove all session variables
session_unset();

// Destroy the current session
session_destroy();

// Redirect to home page
header("Location: /sglasses/index.php");
exit;

?>