<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'librarian'; // Default to librarian if no session
?>
<div class="sidebar bg-white border-end d-flex flex-column" style="width: 250px; height: 100vh; position: sticky; top: 0;">
    
    <!-- Text Logo Area -->
    <div class="p-3 border-bottom d-flex justify-content-center align-items-center" style="height: 70px;">
        <h4 class="fw-bold mb-0" style="letter-spacing: 1px; color: #E83E8C;">LIBRA-HUB</h4>
    </div>
    
    <div class="p-3 border-bottom bg-light">
        <div class="fw-semibold text-dark"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Unknown') ?></div>
        <div class="small text-muted"><?= ucfirst($role) ?></div>
    </div>

    <div class="flex-grow-1 p-2" style="overflow-y: auto;">
        <!-- Notice bg-pink instead of bg-primary -->
        <a href="dashboard.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'dashboard.php' ? 'bg-pink' : 'text-dark' ?>">
            Dashboard
        </a>
        
        <?php if ($role === 'admin'): ?>
            <a href="users.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'users.php' ? 'bg-pink' : 'text-dark' ?>">
                Users
            </a>
        <?php endif; ?>

        <a href="books.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'books.php' ? 'bg-pink' : 'text-dark' ?>">
            Books
        </a>
        <a href="borrowers.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'borrowers.php' ? 'bg-pink' : 'text-dark' ?>">
            Borrowers
        </a>
        <a href="borrow.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'borrow.php' ? 'bg-pink' : 'text-dark' ?>">
            Borrow / Return
        </a>
        <a href="penalties.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'penalties.php' ? 'bg-pink' : 'text-dark' ?>">
            Penalties
        </a>
        <a href="reports.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'reports.php' ? 'bg-pink' : 'text-dark' ?>">
            Reports
        </a>
        
        <?php if ($role === 'admin'): ?>
            <a href="logs.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'logs.php' ? 'bg-pink' : 'text-dark' ?>">
                Activity Logs
            </a>
            <a href="settings.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'settings.php' ? 'bg-pink' : 'text-dark' ?>">
                Penalty Settings
            </a>
            <a href="bin.php" class="nav-link p-2 mb-1 rounded <?= $currentPage == 'bin.php' ? 'bg-pink' : 'text-dark' ?>">
                Bin
            </a>
        <?php endif; ?>
    </div>

    <div class="p-3 border-top bg-white">
        <a href="logout.php" class="btn btn-danger w-100 fw-bold shadow-sm">
            Log Out
        </a>
    </div>
</div>