<?php
// bin.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php"); exit;
}

// Handle Restores & Deletes for Books, Borrowers, and Transactions
if (isset($_GET['restore_book'])) { $pdo->exec("UPDATE books SET deleted_at = NULL WHERE id = " . (int)$_GET['restore_book']); logActivity($pdo, $_SESSION['user_id'], 'Book Restored', "Restored book."); header("Location: bin.php"); exit; }
if (isset($_GET['restore_borrower'])) { $pdo->exec("UPDATE borrowers SET deleted_at = NULL WHERE id = " . (int)$_GET['restore_borrower']); logActivity($pdo, $_SESSION['user_id'], 'Borrower Restored', "Restored borrower."); header("Location: bin.php"); exit; }
if (isset($_GET['restore_tx'])) { $pdo->exec("UPDATE borrow_transactions SET deleted_at = NULL WHERE id = " . (int)$_GET['restore_tx']); logActivity($pdo, $_SESSION['user_id'], 'Transaction Restored', "Restored transaction."); header("Location: bin.php"); exit; }

if (isset($_GET['wipe_book'])) { $pdo->exec("DELETE FROM books WHERE id = " . (int)$_GET['wipe_book']); logActivity($pdo, $_SESSION['user_id'], 'Book Wiped', "Wiped book permanently."); header("Location: bin.php"); exit; }
if (isset($_GET['wipe_borrower'])) { $pdo->exec("DELETE FROM borrowers WHERE id = " . (int)$_GET['wipe_borrower']); logActivity($pdo, $_SESSION['user_id'], 'Borrower Wiped', "Wiped borrower permanently."); header("Location: bin.php"); exit; }
if (isset($_GET['wipe_tx'])) { $pdo->exec("DELETE FROM borrow_transactions WHERE id = " . (int)$_GET['wipe_tx']); logActivity($pdo, $_SESSION['user_id'], 'Transaction Wiped', "Wiped transaction permanently."); header("Location: bin.php"); exit; }

// Fetch everything (Notice Users are removed)
$deletedBooks = $pdo->query("SELECT * FROM books WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")->fetchAll();
$deletedBorrowers = $pdo->query("SELECT * FROM borrowers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")->fetchAll();
$deletedTx = $pdo->query("SELECT bt.id, bt.borrow_date, bk.title, br.full_name FROM borrow_transactions bt JOIN books bk ON bt.book_id = bk.id JOIN borrowers br ON bt.borrower_id = br.id WHERE bt.deleted_at IS NOT NULL ORDER BY bt.deleted_at DESC")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="flex-grow-1">
    <div class="topbar p-3 mb-4 d-flex align-items-center" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Recycle Bin</h5>
    </div>

    <div class="container-fluid px-4 pb-5">
        <div class="row">
            <!-- Deleted Books -->
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white p-3 border-bottom-0"><h6 class="fw-bold mb-0 text-danger"><i class="bi bi-book"></i> Deleted Books</h6></div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light text-muted" style="font-size: 0.85rem;"><tr><th class="ps-3">Title</th><th>Author</th><th class="text-end pe-3">Actions</th></tr></thead>
                            <tbody>
                                <?php if (count($deletedBooks) > 0): foreach ($deletedBooks as $b): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= htmlspecialchars($b['title']) ?></td>
                                        <td><?= htmlspecialchars($b['author']) ?></td>
                                        <td class="text-end pe-3">
                                            <a href="bin.php?restore_book=<?= $b['id'] ?>" class="btn btn-sm btn-outline-success">Restore</a>
                                            <a href="bin.php?wipe_book=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete?');">Wipe</a>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?><tr><td colspan="3" class="text-center py-4 text-muted">Bin is empty.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Deleted Borrowers -->
            <div class="col-md-6 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white p-3 border-bottom-0"><h6 class="fw-bold mb-0 text-danger"><i class="bi bi-people"></i> Deleted Borrowers</h6></div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light text-muted" style="font-size: 0.85rem;"><tr><th class="ps-3">Name</th><th>ID</th><th class="text-end pe-3">Actions</th></tr></thead>
                            <tbody>
                                <?php if (count($deletedBorrowers) > 0): foreach ($deletedBorrowers as $b): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= htmlspecialchars($b['full_name']) ?></td>
                                        <td><?= htmlspecialchars($b['user_id']) ?></td>
                                        <td class="text-end pe-3">
                                            <a href="bin.php?restore_borrower=<?= $b['id'] ?>" class="btn btn-sm btn-outline-success">Restore</a>
                                            <a href="bin.php?wipe_borrower=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete?');">Wipe</a>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?><tr><td colspan="3" class="text-center py-4 text-muted">Bin is empty.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Deleted Transactions -->
            <div class="col-md-12 mb-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white p-3 border-bottom-0"><h6 class="fw-bold mb-0 text-danger"><i class="bi bi-arrow-left-right"></i> Deleted Transactions</h6></div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light text-muted" style="font-size: 0.85rem;"><tr><th class="ps-3">Student</th><th>Book</th><th class="text-end pe-3">Actions</th></tr></thead>
                            <tbody>
                                <?php if (count($deletedTx) > 0): foreach ($deletedTx as $t): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= htmlspecialchars($t['full_name']) ?></td>
                                        <td><?= htmlspecialchars($t['title']) ?></td>
                                        <td class="text-end pe-3">
                                            <a href="bin.php?restore_tx=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success">Restore</a>
                                            <a href="bin.php?wipe_tx=<?= $t['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete?');">Wipe</a>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?><tr><td colspan="3" class="text-center py-4 text-muted">Bin is empty.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>