<?php
// settings.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

// Restrict to Admin only
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$messageType = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newRate = trim($_POST['penalty_rate']);
    
    if (is_numeric($newRate) && $newRate >= 0) {
        $formattedRate = number_format((float)$newRate, 2, '.', '');
        
        $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE name = 'penalty_rate'");
        $stmt->execute([$formattedRate]);
        
        logActivity($pdo, $_SESSION['user_id'], 'Settings Updated', "Penalty rate changed to ₱" . $formattedRate);
        $message = "Penalty rate updated successfully!";
        $messageType = "success";
    } else {
        $message = "Please enter a valid number.";
        $messageType = "danger";
    }
}

// Fetch current rate
$rateStmt = $pdo->query("SELECT value FROM settings WHERE name = 'penalty_rate'");
$currentRate = $rateStmt->fetchColumn();

// --- NOW IT IS SAFE TO LOAD HTML ---
require 'includes/header.php';
require 'includes/sidebar.php';
?>

<!-- Main Content Area -->
<div class="flex-grow-1">
    <!-- Topbar -->
    <div class="topbar p-3 mb-4 d-flex align-items-center" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Penalty Settings</h5>
    </div>

    <!-- Page Content -->
    <div class="container-fluid px-4">
        <div class="row">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Penalty Fee</h5>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-<?= $messageType ?> py-2"><?= htmlspecialchars($message) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">Penalty Rate (₱ per day)</label>
                                <div class="input-group">
                                    <span class="input-group-text">₱</span>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-lg" name="penalty_rate" value="<?= htmlspecialchars($currentRate) ?>" required>
                                </div>
                                <small class="text-muted">This rate will be applied to all overdue books dynamically.</small>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Settings</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>