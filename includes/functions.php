<?php
// includes/functions.php

/**
 * Logs an activity to the database.
 */
function logActivity($pdo, $userId, $action, $detail) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, detail) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $action, $detail]);
    } catch (Exception $e) {
        // Fail silently so logging never crashes the app
    }
}
?>