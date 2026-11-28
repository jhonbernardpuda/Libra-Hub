<?php
// reports.php
require 'includes/auth.php';
require 'db.php';
require 'includes/header.php';
require 'includes/sidebar.php';

// 1. Top 5 Most Borrowed Books
$topBooksStmt = $pdo->query("
    SELECT b.title, COUNT(bt.id) as count
    FROM borrow_transactions bt
    JOIN books b ON bt.book_id = b.id
    WHERE bt.deleted_at IS NULL AND b.deleted_at IS NULL
    GROUP BY b.id, b.title
    ORDER BY count DESC
    LIMIT 5
");
$topBooks = $topBooksStmt->fetchAll();

// 2. Top 5 Most Active Students
$topStudentsStmt = $pdo->query("
    SELECT br.full_name, br.user_id, COUNT(bt.id) as count
    FROM borrow_transactions bt
    JOIN borrowers br ON bt.borrower_id = br.id
    WHERE bt.deleted_at IS NULL AND br.deleted_at IS NULL
    GROUP BY br.id, br.full_name, br.user_id
    ORDER BY count DESC
    LIMIT 5
");
$topStudents = $topStudentsStmt->fetchAll();

// 3. Overall Stats (Only counting active items)
$totalBooks = $pdo->query("SELECT SUM(total_copies) FROM books WHERE deleted_at IS NULL")->fetchColumn() ?? 0;
$totalBorrowers = $pdo->query("SELECT COUNT(*) FROM borrowers WHERE deleted_at IS NULL")->fetchColumn() ?? 0;
$totalTransactions = $pdo->query("SELECT COUNT(*) FROM borrow_transactions WHERE deleted_at IS NULL")->fetchColumn() ?? 0;
?>

<!-- Main Content Area -->
<div class="flex-grow-1">
    <!-- Topbar -->
    <div class="topbar p-3 mb-4 d-flex align-items-center" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Reports & Analytics</h5>
    </div>

    <!-- Page Content -->
    <div class="container-fluid px-4 pb-5">
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100 bg-primary text-white">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2 opacity-75">TOTAL BOOK COPIES</h6>
                        <h2 class="fw-bold mb-0"><?= $totalBooks ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100 bg-success text-white">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2 opacity-75">TOTAL BORROWERS</h6>
                        <h2 class="fw-bold mb-0"><?= $totalBorrowers ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100 bg-warning text-dark">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2 opacity-75">TOTAL TRANSACTIONS</h6>
                        <h2 class="fw-bold mb-0"><?= $totalTransactions ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top Books -->
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white p-3 border-bottom-0">
                        <h6 class="fw-bold mb-0">Top 5 Most Borrowed Books</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light text-muted" style="font-size: 0.85rem;">
                                <tr>
                                    <th class="ps-3">Book Title</th>
                                    <th class="text-end pe-3">Times Borrowed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($topBooks) > 0): ?>
                                    <?php foreach ($topBooks as $book): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold"><?= htmlspecialchars($book['title']) ?></td>
                                            <td class="text-end pe-3"><span class="badge bg-primary rounded-pill"><?= $book['count'] ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" class="text-center py-4 text-muted">Not enough data yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Students -->
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white p-3 border-bottom-0">
                        <h6 class="fw-bold mb-0">Top 5 Most Active Borrowers</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light text-muted" style="font-size: 0.85rem;">
                                <tr>
                                    <th class="ps-3">Student Name</th>
                                    <th>Student ID</th>
                                    <th class="text-end pe-3">Total Borrows</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($topStudents) > 0): ?>
                                    <?php foreach ($topStudents as $student): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold"><?= htmlspecialchars($student['full_name']) ?></td>
                                            <td><?= htmlspecialchars($student['user_id']) ?></td>
                                            <td class="text-end pe-3"><span class="badge bg-success rounded-pill"><?= $student['count'] ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center py-4 text-muted">Not enough data yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require 'includes/footer.php'; ?>