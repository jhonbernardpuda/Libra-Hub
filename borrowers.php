<?php
// borrowers.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id']);
    $full_name = trim($_POST['full_name']);
    $type = $_POST['type'];
    $course = trim($_POST['course']);
    $year_level = trim($_POST['year_level']);
    $email = trim($_POST['email']);
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    // Check for duplicate User ID (excluding the current one if editing)
    $checkStmt = $pdo->prepare("SELECT id FROM borrowers WHERE user_id = ? AND id != ? AND deleted_at IS NULL");
    $checkStmt->execute([$user_id, $id]);
    
    if ($checkStmt->rowCount() > 0) {
        // Duplicate found! Redirect with an error flag
        header("Location: borrowers.php?error=duplicate_id");
        exit;
    }

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE borrowers SET user_id=?, full_name=?, type=?, course=?, year_level=?, email=? WHERE id=?");
        $stmt->execute([$user_id, $full_name, $type, $course, $year_level, $email, $id]);
        logActivity($pdo, $_SESSION['user_id'], 'Borrower Updated', "Updated borrower: " . $full_name);
    } else {
        $stmt = $pdo->prepare("INSERT INTO borrowers (user_id, full_name, type, course, year_level, email) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $full_name, $type, $course, $year_level, $email]);
        logActivity($pdo, $_SESSION['user_id'], 'Borrower Added', "Added borrower: " . $full_name);
    }
    header("Location: borrowers.php");
    exit;
}

// Handle Soft Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $getName = $pdo->prepare("SELECT full_name FROM borrowers WHERE id = ?");
    $getName->execute([$id]);
    $deletedBorrower = $getName->fetch();
    
    $stmt = $pdo->prepare("UPDATE borrowers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($deletedBorrower) {
        logActivity($pdo, $_SESSION['user_id'], 'Borrower Deleted', "Moved borrower to bin: " . $deletedBorrower['full_name']);
    }
    header("Location: borrowers.php");
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';

$query = "SELECT * FROM borrowers WHERE deleted_at IS NULL";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE ? OR user_id LIKE ? OR course LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter) && $filter !== 'All') {
    $query .= " AND type = ?";
    $params[] = $filter;
}

$query .= " ORDER BY user_id ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$borrowers = $stmt->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<!-- Error Handling Script -->
<?php if (isset($_GET['error']) && $_GET['error'] === 'duplicate_id'): ?>
<script>
    alert("Error: This User/Student ID is already registered to another borrower!");
    // Clean the URL so the error doesn't pop up again on refresh
    window.history.replaceState({}, document.title, window.location.pathname);
</script>
<?php endif; ?>

<div class="flex-grow-1">
    <div class="topbar p-3 mb-4 d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Borrowers Management</h5>
        <div class="d-flex gap-2 align-items-center">
            
            <form method="GET" action="" class="d-flex gap-2">
                <select name="filter" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                    <option value="All" <?= $filter === 'All' ? 'selected' : '' ?>>All Types</option>
                    <option value="Student" <?= $filter === 'Student' ? 'selected' : '' ?>>Students</option>
                    <option value="Teacher" <?= $filter === 'Teacher' ? 'selected' : '' ?>>Teachers</option>
                </select>

                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name, ID..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                
                <?php if(!empty($search) || (!empty($filter) && $filter !== 'All')): ?>
                    <a href="borrowers.php" class="btn btn-sm btn-outline-danger">Clear</a>
                <?php endif; ?>
            </form>

            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addBorrowerModal">
                + Add Borrower
            </button>
        </div>
    </div>

    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">ID</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Email</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($borrowers) > 0): ?>
                            <?php foreach ($borrowers as $b): ?>
                                <tr>
                                    <td class="ps-3"><?= htmlspecialchars($b['user_id']) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($b['full_name']) ?></td>
                                    <td>
                                        <?php if ($b['type'] == 'Student'): ?>
                                            <span class="badge bg-info text-dark">Student</span>
                                        <?php elseif ($b['type'] == 'Teacher'): ?>
                                            <span class="badge bg-primary">Teacher</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($b['course']) ?></td>
                                    <td><?= htmlspecialchars($b['year_level']) ?></td>
                                    <td><?= htmlspecialchars($b['email']) ?></td>
                                    <td class="text-end pe-3">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editBorrower(<?= $b['id'] ?>, '<?= addslashes($b['user_id']) ?>', '<?= addslashes($b['full_name']) ?>', '<?= $b['type'] ?>', '<?= addslashes($b['course']) ?>', '<?= addslashes($b['year_level']) ?>', '<?= addslashes($b['email']) ?>')">Edit</button>
                                        <a href="borrowers.php?delete=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Move this borrower to the Recycle Bin?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No borrowers found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addBorrowerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="modalTitle">Add New Borrower</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id" id="borrowerId" value="0">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted small fw-bold">User ID</label>
                    <input type="text" class="form-control" name="user_id" id="bUserId" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted small fw-bold">Type</label>
                    <select class="form-select" name="type" id="bType" onchange="toggleStudentFields()">
                        <option value="Student">Student</option>
                        <option value="Teacher">Teacher</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Full Name</label>
                <input type="text" class="form-control" name="full_name" id="bFullName" required>
            </div>
            <div class="row" id="studentFields">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted small fw-bold">Course</label>
                    <input type="text" class="form-control" name="course" id="bCourse">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-muted small fw-bold">Year Level</label>
                    <select class="form-select" name="year_level" id="bYearLevel">
                        <option value="">Select...</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Email</label>
                <input type="email" class="form-control" name="email" id="bEmail">
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Borrower</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleStudentFields() {
    const type = document.getElementById('bType').value;
    const studentFields = document.getElementById('studentFields');
    if (type === 'Student') {
        studentFields.style.display = 'flex';
    } else {
        studentFields.style.display = 'none';
    }
}

function editBorrower(id, userId, fullName, type, course, yearLevel, email) {
    document.getElementById('modalTitle').innerText = 'Edit Borrower';
    document.getElementById('borrowerId').value = id;
    document.getElementById('bUserId').value = userId;
    document.getElementById('bFullName').value = fullName;
    document.getElementById('bType').value = type;
    document.getElementById('bCourse').value = course;
    document.getElementById('bYearLevel').value = yearLevel;
    document.getElementById('bEmail').value = email;
    toggleStudentFields();
    var myModal = new bootstrap.Modal(document.getElementById('addBorrowerModal'));
    myModal.show();
}
</script>

<?php require 'includes/footer.php'; ?>