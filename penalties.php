<?php
// penalties.php
require 'includes/auth.php';
require 'db.php';
require 'includes/header.php';
require 'includes/sidebar.php';

// 1. Fetch the current penalty rate from the settings table
$rateStmt = $pdo->query("SELECT value FROM settings WHERE name = 'penalty_rate'");
$penaltyRate = (float)$rateStmt->fetchColumn();

// 2. Automatically update any 'borrowed' books that are past their due date to 'overdue'
$today = date('Y-m-d');
$pdo->exec("UPDATE borrow_transactions SET status = 'overdue' WHERE return_date IS NULL AND due_date < '$today' AND status = 'borrowed'");

// 3. Fetch all overdue transactions
$overdueStmt = $pdo->query("
    SELECT bt.id, bt.due_date, br.full_name, br.user_id, bk.title,
           DATEDIFF(CURDATE(), bt.due_date) as days_overdue
    FROM borrow_transactions bt
    JOIN borrowers br ON bt.borrower_id = br.id
    JOIN books bk ON bt.book_id = bk.id
    WHERE bt.return_date IS NULL AND bt.status = 'overdue'
    ORDER BY bt.due_date ASC
");
$overdueList = $overdueStmt->fetchAll();

// 4. Calculate totals for the summary cards
$totalPenalty = 0;
foreach ($overdueList as $row) {
    $totalPenalty += ($row['days_overdue'] * $penaltyRate);
}
$totalOverdueRecords = count($overdueList);
?>

<!-- Main Content Area -->
<div class="flex-grow-1">
    <!-- Topbar -->
    <div class="bg-white border-bottom p-3 mb-4 shadow-sm d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Penalties Management</h5>
    </div>

    <!-- Page Content -->
    <div class="container-fluid px-4">
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">OVERDUE RECORDS</h6>
                        <h2 class="fw-bold mb-1 text-danger"><?= $totalOverdueRecords ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">TOTAL PENALTY OWED</h6>
                        <h2 class="fw-bold mb-1 text-danger">₱<?= number_format($totalPenalty, 2) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">CURRENT PENALTY RATE</h6>
                        <h2 class="fw-bold mb-1 text-dark">₱<?= number_format($penaltyRate, 2) ?><span class="fs-6 text-muted fw-normal">/day</span></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overdue Table -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white p-3 border-bottom-0">
                <h6 class="fw-bold mb-0">Overdue Books</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">Student</th>
                            <th>Book</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Penalty Fee</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($overdueList) > 0): ?>
                            <?php foreach ($overdueList as $row): ?>
                                <?php $penalty = $row['days_overdue'] * $penaltyRate; ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold"><?= htmlspecialchars($row['full_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($row['user_id']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= date('M d, Y', strtotime($row['due_date'])) ?></td>
                                    <td><span class="badge bg-danger"><?= $row['days_overdue'] ?> days</span></td>
                                    <td class="fw-bold text-danger">₱<?= number_format($penalty, 2) ?></td>
                                    <td class="text-end pe-3">
                                        <!-- Link to return the book and settle the penalty -->
                                        <a href="borrow.php?return=<?= $row['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Mark as returned and settle penalty of ₱<?= number_format($penalty, 2) ?>?');">Mark Returned</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No overdue books! Everyone is returning on time.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>