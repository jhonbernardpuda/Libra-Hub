<?php
// borrow.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'borrow') {
    $book_id = (int)$_POST['book_id'];
    $borrower_id = (int)$_POST['borrower_id'];
    $due_date = $_POST['due_date'];
    $borrow_date = date('Y-m-d');
    $processed_by = $_SESSION['user_id']; 

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO borrow_transactions (book_id, borrower_id, processed_by, borrow_date, due_date, status) VALUES (?, ?, ?, ?, ?, 'borrowed')");
        $stmt->execute([$book_id, $borrower_id, $processed_by, $borrow_date, $due_date]);
        $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
        $stmt->execute([$book_id]);
        $pdo->commit();
        
        $getDetails = $pdo->prepare("SELECT b.title, br.full_name FROM books b, borrowers br WHERE b.id = ? AND br.id = ?");
        $getDetails->execute([$book_id, $borrower_id]);
        $details = $getDetails->fetch();
        if($details) {
            logActivity($pdo, $_SESSION['user_id'], 'Book Borrowed', $details['full_name'] . " borrowed '" . $details['title'] . "'");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error processing borrow: " . $e->getMessage());
    }
    header("Location: borrow.php");
    exit;
}

if (isset($_GET['return'])) {
    $id = (int)$_GET['return'];
    $return_date = date('Y-m-d');

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT book_id FROM borrow_transactions WHERE id = ?");
        $stmt->execute([$id]);
        $tx = $stmt->fetch();
        $stmt = $pdo->prepare("UPDATE borrow_transactions SET return_date = ?, status = 'returned' WHERE id = ?");
        $stmt->execute([$return_date, $id]);
        $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
        $stmt->execute([$tx['book_id']]);
        $pdo->commit();
        
        $getDetails = $pdo->prepare("SELECT b.title, br.full_name FROM borrow_transactions bt JOIN books b ON bt.book_id = b.id JOIN borrowers br ON bt.borrower_id = br.id WHERE bt.id = ?");
        $getDetails->execute([$id]);
        $details = $getDetails->fetch();
        if($details) {
            logActivity($pdo, $_SESSION['user_id'], 'Book Returned', $details['full_name'] . " returned '" . $details['title'] . "'");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error processing return: " . $e->getMessage());
    }
    header("Location: borrow.php");
    exit;
}

// Handle Soft Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("UPDATE borrow_transactions SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$id]);
    logActivity($pdo, $_SESSION['user_id'], 'Transaction Deleted', "Moved transaction #" . $id . " to bin.");
    header("Location: borrow.php");
    exit;
}

$activeStmt = $pdo->query("SELECT bt.id, bt.borrow_date, bt.due_date, bt.status, br.full_name, br.user_id, bk.title FROM borrow_transactions bt JOIN borrowers br ON bt.borrower_id = br.id JOIN books bk ON bt.book_id = bk.id WHERE bt.deleted_at IS NULL AND bt.status IN ('borrowed', 'overdue') ORDER BY bt.due_date ASC");
$activeTransactions = $activeStmt->fetchAll();

$booksStmt = $pdo->query("SELECT id, title, available_copies FROM books WHERE deleted_at IS NULL AND available_copies > 0 ORDER BY title ASC");
$availableBooks = $booksStmt->fetchAll();

$borrowersStmt = $pdo->query("SELECT id, full_name, user_id FROM borrowers WHERE deleted_at IS NULL AND is_active = 1 ORDER BY full_name ASC");
$activeBorrowers = $borrowersStmt->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="flex-grow-1">
    <div class="topbar p-3 mb-4 d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Borrow / Return</h5>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#borrowModal">
            + New Borrow
        </button>
    </div>

    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white p-3 border-bottom-0">
                <h6 class="fw-bold mb-0">Active Transactions</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">Student</th>
                            <th>Book</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($activeTransactions) > 0): ?>
                            <?php foreach ($activeTransactions as $tx): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold"><?= htmlspecialchars($tx['full_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($tx['user_id']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($tx['title']) ?></td>
                                    <td><?= date('M d, Y', strtotime($tx['borrow_date'])) ?></td>
                                    <td><?= date('M d, Y', strtotime($tx['due_date'])) ?></td>
                                    <td>
                                        <?php if ($tx['status'] == 'overdue'): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Borrowed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="borrow.php?return=<?= $tx['id'] ?>" class="btn btn-sm btn-outline-primary" onclick="return confirm('Mark this book as returned?');">Return</a>
                                        <a href="borrow.php?delete=<?= $tx['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Move this transaction to the Bin?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No active transactions.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="borrowModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="">
        <input type="hidden" name="action" value="borrow">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">New Borrow Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Select Borrower</label>
                <select class="form-select" name="borrower_id" id="borrowerSelect" required>
                    <option value="" id="borrowerPlaceholder" selected>Select a Student/Teacher</option>
                    <?php foreach ($activeBorrowers as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['full_name']) ?> (<?= htmlspecialchars($b['user_id']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Select Book</label>
                <select class="form-select" name="book_id" id="bookSelect" required>
                    <option value="" id="bookPlaceholder" selected>Select a Book</option>
                    <?php foreach ($availableBooks as $book): ?>
                        <option value="<?= $book['id'] ?>"><?= htmlspecialchars($book['title']) ?> (<?= $book['available_copies'] ?> available)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Due Date</label>
                <input type="date" class="form-control" name="due_date" required value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Confirm Borrow</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
    // Wait for the page to load
    document.addEventListener("DOMContentLoaded", function() {
        
        // Handle Borrower Dropdown
        const borrowerSelect = document.getElementById('borrowerSelect');
        const borrowerPlaceholder = document.getElementById('borrowerPlaceholder');
        
        borrowerSelect.addEventListener('mousedown', function() {
            if (borrowerPlaceholder) borrowerPlaceholder.style.display = 'none';
        });
        
        borrowerSelect.addEventListener('change', function() {
            if (borrowerPlaceholder) borrowerPlaceholder.style.display = 'none';
        });

        // Handle Book Dropdown
        const bookSelect = document.getElementById('bookSelect');
        const bookPlaceholder = document.getElementById('bookPlaceholder');
        
        bookSelect.addEventListener('mousedown', function() {
            if (bookPlaceholder) bookPlaceholder.style.display = 'none';
        });
        
        bookSelect.addEventListener('change', function() {
            if (bookPlaceholder) bookPlaceholder.style.display = 'none';
        });

        // Reset the dropdowns when the modal is opened again
        const borrowModal = document.getElementById('borrowModal');
        borrowModal.addEventListener('show.bs.modal', function () {
            if (borrowerPlaceholder) borrowerPlaceholder.style.display = 'block';
            if (bookPlaceholder) bookPlaceholder.style.display = 'block';
            borrowerSelect.selectedIndex = 0;
            bookSelect.selectedIndex = 0;
        });
    });
</script>

<?php require 'includes/footer.php'; ?>