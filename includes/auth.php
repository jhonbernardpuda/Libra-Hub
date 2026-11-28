<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If no user_id in session, kick them back to login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>