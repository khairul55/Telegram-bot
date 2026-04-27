<?php
$page_title = '📢 Channel Management';
require_once 'header.php';

$db = getDB();
$msg = '';

// Add channel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $username = trim($_POST['username'] ?? '');
        if ($title && $username) {
            $stmt = $db->prepare("INSERT INTO `channels` (`title`, `username`) VALUES (?, ?)");
            $stmt->execute([$title, $username]);
            $msg = '<div class="alert alert-success">Channel added successfully!</div>';
        }
    }
    if ($_POST['action'] === 'toggle') {
        $id = intval($_POST['id']);
        $db->prepare("UPDATE `channels` SET `active` = NOT `active` WHERE `id` = ?")->execute([$id]);
        $msg = '<div class="alert alert-success">Channel status updated!</div>';
    }
    if ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM `channels` WHERE `id` = ?")->execute([$id]);
        $msg = '<div class="alert alert-success">Channel deleted!</div>';
    }
}

$channels = $db->query("SELECT * FROM `channels` ORDER BY `id` DESC")->fetchAll();
?>

<?= $msg ?>

<div class="card">
    <h2>Add New Channel</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label>Channel Title</label>
                <input type="text" name="title" placeholder="My Channel" required>
            </div>
            <div class="form-group">
                <label>Channel Username</label>
                <input type="text" name="username" placeholder="@channelname" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Add Channel</button>
    </form>
</div>

<div class="card">
    <h2>All Channels (<?= count($channels) ?>)</h2>
    <div class="table-responsive">
    <table>
        <tr><th>ID</th><th>Title</th><th>Username</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($channels as $ch): ?>
        <tr>
            <td><?= $ch['id'] ?></td>
            <td><?= htmlspecialchars($ch['title']) ?></td>
            <td><?= htmlspecialchars($ch['username']) ?></td>
            <td>
                <span class="badge <?= $ch['active'] ? 'badge-success' : 'badge-danger' ?>">
                    <?= $ch['active'] ? 'Active' : 'Inactive' ?>
                </span>
            </td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $ch['id'] ?>">
                    <button type="submit" class="btn btn-warning btn-sm"><?= $ch['active'] ? 'Disable' : 'Enable' ?></button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this channel?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $ch['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($channels)): ?><tr><td colspan="5" style="text-align:center;color:#94a3b8;">No channels added</td></tr><?php endif; ?>
    </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
