<?php

session_start();

// Remove all session variables
session_unset();

// Destroy session
session_destroy();

// Redirect to home page
header("Location: ../index.php");

exit();

?>