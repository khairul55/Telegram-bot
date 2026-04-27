<?php
$page_title = '👥 User Management';
require_once 'header.php';

$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $uid = intval($_POST['user_id'] ?? 0);
    if ($_POST['action'] === 'ban') {
        $db->prepare("UPDATE `users` SET `banned` = 1 WHERE `id` = ?")->execute([$uid]);
        $msg = '<div class="alert alert-success">User banned!</div>';
    }
    if ($_POST['action'] === 'unban') {
        $db->prepare("UPDATE `users` SET `banned` = 0 WHERE `id` = ?")->execute([$uid]);
        $msg = '<div class="alert alert-success">User unbanned!</div>';
    }
    if ($_POST['action'] === 'set_balance') {
        $balance = floatval($_POST['balance'] ?? 0);
        $db->prepare("UPDATE `users` SET `balance` = ? WHERE `id` = ?")->execute([$balance, $uid]);
        $msg = '<div class="alert alert-success">Balance updated!</div>';
    }
}

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;
$total = getTotalUsers();
$total_pages = ceil($total / $per_page);

// Search
$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $db->prepare("SELECT * FROM `users` WHERE `id` LIKE ? OR `first_name` LIKE ? OR `username` LIKE ? ORDER BY `created_at` DESC LIMIT ? OFFSET ?");
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like, $per_page, $offset]);
} else {
    $stmt = $db->prepare("SELECT * FROM `users` ORDER BY `created_at` DESC LIMIT ? OFFSET ?");
    $stmt->execute([$per_page, $offset]);
}
$users = $stmt->fetchAll();
?>

<?= $msg ?>

<div class="card">
    <h2>Search Users</h2>
    <form method="GET" style="display:flex;gap:10px;">
        <input type="text" name="search" placeholder="Search by ID, name, or username..." value="<?= htmlspecialchars($search) ?>" style="flex:1;padding:10px;border:1px solid var(--border);border-radius:8px;">
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search): ?><a href="users.php" class="btn btn-warning">Clear</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <h2>All Users (<?= number_format($total) ?>)</h2>
    <div class="table-responsive">
    <table>
        <tr><th>ID</th><th>Name</th><th>Username</th><th>Balance</th><th>Earned</th><th>Referrer</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><code><?= $u['id'] ?></code></td>
            <td><?= htmlspecialchars($u['first_name']) ?></td>
            <td><?= $u['username'] ? '@' . htmlspecialchars($u['username']) : '-' ?></td>
            <td><?= $u['balance'] ?> <?= $currency ?></td>
            <td><?= $u['total_earned'] ?> <?= $currency ?></td>
            <td><?= $u['refer_by'] ?: '-' ?></td>
            <td>
                <span class="badge <?= $u['banned'] ? 'badge-danger' : 'badge-success' ?>">
                    <?= $u['banned'] ? 'Banned' : 'Active' ?>
                </span>
            </td>
            <td>
                <!-- Balance edit -->
                <form method="POST" style="display:inline-flex;gap:4px;align-items:center;">
                    <input type="hidden" name="action" value="set_balance">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <input type="number" name="balance" value="<?= $u['balance'] ?>" step="0.01" style="width:80px;padding:4px 6px;border:1px solid var(--border);border-radius:4px;font-size:12px;">
                    <button type="submit" class="btn btn-primary btn-sm">Set</button>
                </form>
                <!-- Ban/Unban -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <?php if ($u['banned']): ?>
                        <input type="hidden" name="action" value="unban">
                        <button type="submit" class="btn btn-success btn-sm">Unban</button>
                    <?php else: ?>
                        <input type="hidden" name="action" value="ban">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Ban this user?')">Ban</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?><tr><td colspan="8" style="text-align:center;color:#94a3b8;">No users found</td></tr><?php endif; ?>
    </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div style="margin-top:15px;display:flex;gap:5px;flex-wrap:wrap;">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
               class="btn <?= $i === $page ? 'btn-primary' : 'btn-warning' ?> btn-sm"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
