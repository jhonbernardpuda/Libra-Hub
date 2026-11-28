<?php
// users.php
require 'includes/auth.php';
require 'db.php';
require 'includes/functions.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $password = trim($_POST['password']);

    if ($id > 0) {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, password=?, role=? WHERE id=?");
            $stmt->execute([$full_name, $username, $hashed, $role, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, role=? WHERE id=?");
            $stmt->execute([$full_name, $username, $role, $id]);
        }
        if ($id === $_SESSION['user_id']) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = $role;
        }
        logActivity($pdo, $_SESSION['user_id'], 'User Updated', "Updated user: " . $username);
    } else {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$full_name, $username, $hashed, $role]);
            logActivity($pdo, $_SESSION['user_id'], 'User Added', "Added user: " . $username);
        }
    }
    header("Location: users.php");
    exit;
}

// Handle Soft Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== $_SESSION['user_id']) {
        $getUsername = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $getUsername->execute([$id]);
        $deletedUser = $getUsername->fetch();
        
        $stmt = $pdo->prepare("UPDATE users SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$id]);
        
        if ($deletedUser) {
            logActivity($pdo, $_SESSION['user_id'], 'User Deleted', "Moved user to bin: " . $deletedUser['username']);
        }
    }
    header("Location: users.php");
    exit;
}

// Notice deleted_at IS NULL
$stmt = $pdo->query("SELECT id, full_name, username, role, is_active FROM users WHERE deleted_at IS NULL ORDER BY full_name ASC");
$users = $stmt->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<!-- The HTML layout stays exactly the same as your current users.php -->
<div class="flex-grow-1">
    <div class="topbar p-3 mb-4 d-flex align-items-center justify-content-between" style="height: 60px;">
        <h5 class="mb-0 fw-bold text-dark">Users Management</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
            + Add User
        </button>
    </div>

    <div class="container-fluid px-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light text-muted" style="font-size: 0.85rem;">
                        <tr>
                            <th class="ps-3">Full Name</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($users) > 0): ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                                    <td><?= htmlspecialchars($u['username']) ?></td>
                                    <td>
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <span class="badge bg-primary">Admin</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Librarian</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editUser(<?= $u['id'] ?>, '<?= addslashes($u['full_name']) ?>', '<?= addslashes($u['username']) ?>', '<?= $u['role'] ?>')">Edit</button>
                                        
                                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                            <a href="users.php?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Move this user to the Bin?');">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="modalTitle">Add New User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id" id="userId" value="0">
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Full Name</label>
                <input type="text" class="form-control" name="full_name" id="uFullName" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Username</label>
                <input type="text" class="form-control" name="username" id="uUsername" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Password</label>
                <input type="password" class="form-control" name="password" id="uPassword">
                <small class="text-muted" style="font-size: 0.75rem;" id="passwordHelp">Required for new users. Leave blank when editing to keep current.</small>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small fw-bold">Role</label>
                <select class="form-select" name="role" id="uRole">
                    <option value="librarian">Librarian</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function editUser(id, fullName, username, role) {
    document.getElementById('modalTitle').innerText = 'Edit User';
    document.getElementById('userId').value = id;
    document.getElementById('uFullName').value = fullName;
    document.getElementById('uUsername').value = username;
    document.getElementById('uRole').value = role;
    document.getElementById('uPassword').value = '';
    document.getElementById('uPassword').required = false;
    document.getElementById('passwordHelp').innerText = 'Leave blank to keep current password.';
    var myModal = new bootstrap.Modal(document.getElementById('addUserModal'));
    myModal.show();
}
document.getElementById('addUserModal').addEventListener('show.bs.modal', function (event) {
    if (!event.relatedTarget) return;
    document.getElementById('modalTitle').innerText = 'Add New User';
    document.getElementById('userId').value = '0';
    document.getElementById('uFullName').value = '';
    document.getElementById('uUsername').value = '';
    document.getElementById('uPassword').value = '';
    document.getElementById('uRole').value = 'librarian';
    document.getElementById('uPassword').required = true;
    document.getElementById('passwordHelp').innerText = 'Required for new users.';
});
</script>

<?php require 'includes/footer.php'; ?>