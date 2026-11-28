<?php
session_start();
require 'db.php';

// Log the logout activity before destroying session
if (isset($_SESSION['user_id'])) {
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, detail) VALUES (?, 'Logout', ?)");
    $logStmt->execute([$_SESSION['user_id'], $_SESSION['full_name'] . " signed out."]);
}

// Destroy the session and go to login page
session_destroy();
header("Location: index.php");
exit;
?>