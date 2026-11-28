<?php
// dashboard.php
require 'includes/auth.php';
require 'db.php';
require 'includes/header.php';
require 'includes/sidebar.php';

// Get the user's first name
$fullName = $_SESSION['full_name'];
$nameParts = explode(' ', trim($fullName));
$firstName = $nameParts[0];

// 1. Fetch Summary Data (Only counting active items!)
$bookStats = $pdo->query("SELECT SUM(total_copies) as total, SUM(available_copies) as available FROM books WHERE deleted_at IS NULL")->fetch();
$totalBooks = $bookStats['total'] ?? 0;
$availableBooks = $bookStats['available'] ?? 0;

$borrowerStats = $pdo->query("SELECT COUNT(*) as total, SUM(is_active) as active FROM borrowers WHERE deleted_at IS NULL")->fetch();
$totalBorrowers = $borrowerStats['total'] ?? 0;
$activeBorrowers = $borrowerStats['active'] ?? 0;

// Notice: We also filter out deleted transactions from the active borrows count
$borrowStats = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue FROM borrow_transactions WHERE deleted_at IS NULL AND status IN ('borrowed', 'overdue')")->fetch();
$activeBorrows = $borrowStats['total'] ?? 0;
$overdueCount = $borrowStats['overdue'] ?? 0;

// 2. Fetch Recent Transactions (Only show active ones)
$recentStmt = $pdo->query("
    SELECT br.full_name, br.user_id, bk.title, bt.borrow_date, bt.due_date, bt.status
    FROM borrow_transactions bt
    JOIN borrowers br ON bt.borrower_id = br.id
    JOIN books bk ON bt.book_id = bk.id
    WHERE bt.deleted_at IS NULL
    ORDER BY bt.borrow_date DESC LIMIT 5
");
$recentTransactions = $recentStmt->fetchAll();
?>

<!-- Main Content Area -->
<div class="flex-grow-1">
    <!-- Topbar -->
    <div class="topbar p-3 mb-4 d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Dashboard</h5>
    </div>

    <!-- Page Content -->
    <div class="container-fluid px-4 pb-5">
        <h2 class="mb-4 fw-bold">Welcome back, <?= htmlspecialchars($firstName) ?>!</h2>
        
        <!-- Summary Cards Row -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">TOTAL BOOKS</h6>
                        <h2 class="fw-bold mb-1 text-primary"><?= $totalBooks ?></h2>
                        <small class="text-muted"><?= $availableBooks ?> available</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">TOTAL BORROWERS</h6>
                        <h2 class="fw-bold mb-1 text-success"><?= $totalBorrowers ?></h2>
                        <small class="text-muted"><?= $activeBorrowers ?> active</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">ACTIVE BORROWS</h6>
                        <h2 class="fw-bold mb-1 text-warning"><?= $activeBorrows ?></h2>
                        <small class="text-danger"><?= $overdueCount ?> overdue</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card h-100 border-0">
                    <div class="card-body">
                        <h6 class="text-muted fw-bold mb-2" style="font-size: 0.8rem;">TOTAL PENALTIES</h6>
                        <h2 class="fw-bold mb-1 text-danger">₱0.00</h2>
                        <small class="text-muted">Check Penalties tab for details</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions Table -->
        <div class="card border-0 mb-4">
            <div class="card-header bg-white p-3">
                <h6 class="fw-bold mb-0">Recent Transactions</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3">Student</th>
                            <th>Student ID</th>
                            <th>Book</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentTransactions) > 0): ?>
                            <?php foreach ($recentTransactions as $tx): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= htmlspecialchars($tx['full_name']) ?></td>
                                    <td><?= htmlspecialchars($tx['user_id']) ?></td>
                                    <td><?= htmlspecialchars($tx['title']) ?></td>
                                    <td><?= date('M d, Y', strtotime($tx['borrow_date'])) ?></td>
                                    <td><?= date('M d, Y', strtotime($tx['due_date'])) ?></td>
                                    <td>
                                        <?php if ($tx['status'] == 'returned'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Returned</span>
                                        <?php elseif ($tx['status'] == 'overdue'): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning">Borrowed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No recent transactions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>