<?php
// search.php (Public Book Search - No Login Required)
require 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT title, author, genre, available_copies FROM books WHERE deleted_at IS NULL AND (title LIKE ? OR author LIKE ? OR genre LIKE ?) ORDER BY title ASC");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT title, author, genre, available_copies FROM books WHERE deleted_at IS NULL ORDER BY title ASC");
}
$books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Books - LIBRA-HUB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F3F4F6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header-bar { background-color: #eb25a6; color: white; padding: 20px 0; text-align: center; margin-bottom: 30px; }
    </style>
</head>
<body>

<div class="header-bar">
    <h2 class="mb-0 fw-bold">LIBRA-HUB</h2>
    <p class="mb-0">Public Book Availability Search</p>
</div>

<div class="container pb-5">
    <div class="row justify-content-center mb-4">
        <div class="col-md-8">
            <form method="GET" action="" class="d-flex shadow-sm">
                <input type="text" name="search" class="form-control form-control-lg" placeholder="Search by book title, author, or genre..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-lg ms-2 px-4 text-white" style="background-color: #E83E8C; border-color: #E83E8C;">Search</button>
            </form>
            <?php if(!empty($search)): ?>
                <div class="text-center mt-2">
                    <a href="search.php" class="text-muted text-decoration-none small">Clear Search</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white p-3">
                    <h6 class="fw-bold mb-0">Available Books (<?= count($books) ?>)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light text-muted" style="font-size: 0.85rem;">
                            <tr>
                                <th class="ps-3">Title</th>
                                <th>Author</th>
                                <th>Genre</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($books) > 0): ?>
                                <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= htmlspecialchars($book['title']) ?></td>
                                        <td><?= htmlspecialchars($book['author']) ?></td>
                                        <td><?= htmlspecialchars($book['genre']) ?></td>
                                        <td>
                                            <?php if ($book['available_copies'] > 0): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success">Available (<?= $book['available_copies'] ?>)</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Not Available</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No books found matching your search.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </div>
</div>

</body>
</html>