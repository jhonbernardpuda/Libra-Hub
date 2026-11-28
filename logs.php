<?php
// logs.php
require 'includes/auth.php';
require 'db.php';
require 'includes/header.php';
require 'includes/sidebar.php';

// Only Admins can access this page
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Handle Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT al.*, u.full_name 
        FROM activity_logs al
        JOIN users u ON al.user_id = u.id
        WHERE al.action LIKE ? OR al.detail LIKE ? OR u.full_name LIKE ?
        ORDER BY al.log_time DESC LIMIT 100
    ");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT al.*, u.full_name 
        FROM activity_logs al
        JOIN users u ON al.user_id = u.id
        ORDER BY al.log_time DESC LIMIT 100
    ");
}
$logs = $stmt->fetchAll();
?>

<!-- Main Content Area -->
<div class="flex-grow-1">
    <!-- Topbar -->
    <div class="bg-white border-bottom p-3 mb-4 shadow-sm d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Activity Logs</h5>
        <form method="GET" action="" class="d-flex">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search logs..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-sm btn-outline-secondary ms-2">Search</button>
            <?php if(!empty($search)): ?>
                <a href="logs.php" class="btn btn-sm btn-outline-danger ms-2">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Page Content -->
    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">Date & Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="ps-3 text-muted"><?= date('M d, Y h:i A', strtotime($log['log_time'])) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($log['full_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($log['action']) ?></span></td>
                                    <td><?= htmlspecialchars($log['detail']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No activity logs found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>