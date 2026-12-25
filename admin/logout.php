<?php

session_start();

// Remove admin session data
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);


// Destroy session
session_destroy();


// Prevent browser cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");


// Redirect to admin login
header("Location: ../index.php");
exit();

?>