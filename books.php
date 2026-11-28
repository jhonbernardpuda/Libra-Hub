<?php
// books.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $genre = trim($_POST['genre']);
    $copies = (int)$_POST['copies'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, genre = ?, total_copies = ? WHERE id = ?");
        $stmt->execute([$title, $author, $genre, $copies, $id]);
        logActivity($pdo, $_SESSION['user_id'], 'Book Updated', "Updated book: " . $title);
    } else {
        $stmt = $pdo->prepare("INSERT INTO books (title, author, genre, total_copies, available_copies) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $author, $genre, $copies, $copies]);
        logActivity($pdo, $_SESSION['user_id'], 'Book Added', "Added new book: " . $title);
    }
    header("Location: books.php");
    exit;
}

// Handle Soft Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $getTitle = $pdo->prepare("SELECT title FROM books WHERE id = ?");
    $getTitle->execute([$id]);
    $deletedBook = $getTitle->fetch();
    
    // SOFT DELETE: Update deleted_at instead of actually deleting the row
    $stmt = $pdo->prepare("UPDATE books SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($deletedBook) {
        logActivity($pdo, $_SESSION['user_id'], 'Book Deleted', "Moved book to bin: " . $deletedBook['title']);
    }
    header("Location: books.php");
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
// Notice the deleted_at IS NULL condition
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE deleted_at IS NULL AND (title LIKE ? OR author LIKE ? OR genre LIKE ?) ORDER BY title ASC");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM books WHERE deleted_at IS NULL ORDER BY title ASC");
}
$books = $stmt->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="flex-grow-1">
    <div class="topbar p-3 mb-4 d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Books Management</h5>
        <div class="d-flex gap-2">
            <form method="GET" action="" class="d-flex">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search title, author..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary ms-2">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="books.php" class="btn btn-sm btn-outline-danger ms-2">Clear</a>
                <?php endif; ?>
            </form>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBookModal">
                + Add Book
            </button>
        </div>
    </div>

    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Total Copies</th>
                            <th>Available</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($books) > 0): ?>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= htmlspecialchars($book['title']) ?></td>
                                    <td><?= htmlspecialchars($book['author']) ?></td>
                                    <td><?= htmlspecialchars($book['genre']) ?></td>
                                    <td><?= $book['total_copies'] ?></td>
                                    <td><?= $book['available_copies'] ?></td>
                                    <td class="text-end pe-3">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editBook(<?= $book['id'] ?>, '<?= addslashes($book['title']) ?>', '<?= addslashes($book['author']) ?>', '<?= addslashes($book['genre']) ?>', <?= $book['total_copies'] ?>)">Edit</button>
                                        <a href="books.php?delete=<?= $book['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Move this book to the Recycle Bin?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No books found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addBookModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="modalTitle">Add New Book</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id" id="bookId" value="0">
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Title</label>
                <input type="text" class="form-control" name="title" id="bookTitle" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Author</label>
                <input type="text" class="form-control" name="author" id="bookAuthor" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Genre</label>
                <input type="text" class="form-control" name="genre" id="bookGenre">
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Total Copies</label>
                <input type="number" class="form-control" name="copies" id="bookCopies" value="1" min="1" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Book</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editBook(id, title, author, genre, copies) {
    document.getElementById('modalTitle').innerText = 'Edit Book';
    document.getElementById('bookId').value = id;
    document.getElementById('bookTitle').value = title;
    document.getElementById('bookAuthor').value = author;
    document.getElementById('bookGenre').value = genre;
    document.getElementById('bookCopies').value = copies;
    var myModal = new bootstrap.Modal(document.getElementById('addBookModal'));
    myModal.show();
}
</script>

<?php require 'includes/footer.php'; ?>