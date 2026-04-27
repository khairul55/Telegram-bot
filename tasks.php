<?php
$page_title = '📋 Task Management';
require_once 'header.php';

$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $duration = intval($_POST['duration'] ?? 10);
        $reward = floatval($_POST['reward'] ?? 0);
        $limit = intval($_POST['total_limit'] ?? 100);

        if ($title && $url && $reward > 0) {
            $stmt = $db->prepare("INSERT INTO `tasks` (`title`, `url`, `duration`, `reward`, `total_limit`) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $url, $duration, $reward, $limit]);
            $msg = '<div class="alert alert-success">Task added!</div>';
        }
    }
    if ($_POST['action'] === 'toggle') {
        $id = intval($_POST['id']);
        $db->prepare("UPDATE `tasks` SET `status` = NOT `status` WHERE `id` = ?")->execute([$id]);
        $msg = '<div class="alert alert-success">Task status updated!</div>';
    }
    if ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM `tasks` WHERE `id` = ?")->execute([$id]);
        $msg = '<div class="alert alert-success">Task deleted!</div>';
    }
    if ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $duration = intval($_POST['duration'] ?? 10);
        $reward = floatval($_POST['reward'] ?? 0);
        $limit = intval($_POST['total_limit'] ?? 100);
        $stmt = $db->prepare("UPDATE `tasks` SET `title`=?, `url`=?, `duration`=?, `reward`=?, `total_limit`=? WHERE `id`=?");
        $stmt->execute([$title, $url, $duration, $reward, $limit, $id]);
        $msg = '<div class="alert alert-success">Task updated!</div>';
    }
}

$tasks = $db->query("SELECT * FROM `tasks` ORDER BY `id` DESC")->fetchAll();
$editing = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $stmt = $db->prepare("SELECT * FROM `tasks` WHERE `id` = ?");
    $stmt->execute([$eid]);
    $editing = $stmt->fetch();
}
?>

<?= $msg ?>

<div class="card">
    <h2><?= $editing ? 'Edit Task #' . $editing['id'] : 'Add New Task' ?></h2>
    <form method="POST">
        <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= $editing['id'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Task Title</label>
                <input type="text" name="title" placeholder="Visit Website" value="<?= htmlspecialchars($editing['title'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Task URL</label>
                <input type="url" name="url" placeholder="https://example.com" value="<?= htmlspecialchars($editing['url'] ?? '') ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Duration (seconds)</label>
                <input type="number" name="duration" min="5" value="<?= $editing['duration'] ?? 10 ?>" required>
            </div>
            <div class="form-group">
                <label>Reward (<?= $currency ?>)</label>
                <input type="number" name="reward" step="0.01" min="0.01" value="<?= $editing['reward'] ?? '' ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Total Limit (max completions)</label>
            <input type="number" name="total_limit" min="1" value="<?= $editing['total_limit'] ?? 100 ?>" required>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Task' : 'Add Task' ?></button>
        <?php if ($editing): ?><a href="tasks.php" class="btn btn-warning" style="margin-left:8px;">Cancel</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <h2>All Tasks (<?= count($tasks) ?>)</h2>
    <div class="table-responsive">
    <table>
        <tr><th>ID</th><th>Title</th><th>Reward</th><th>Duration</th><th>Progress</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($tasks as $t): ?>
        <tr>
            <td><?= $t['id'] ?></td>
            <td><?= htmlspecialchars($t['title']) ?></td>
            <td><?= $t['reward'] ?> <?= $currency ?></td>
            <td><?= $t['duration'] ?>s</td>
            <td><?= $t['completed'] ?>/<?= $t['total_limit'] ?></td>
            <td>
                <span class="badge <?= $t['status'] ? 'badge-success' : 'badge-danger' ?>">
                    <?= $t['status'] ? 'Active' : 'Inactive' ?>
                </span>
            </td>
            <td>
                <a href="tasks.php?edit=<?= $t['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button type="submit" class="btn btn-warning btn-sm"><?= $t['status'] ? 'Disable' : 'Enable' ?></button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this task?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($tasks)): ?><tr><td colspan="7" style="text-align:center;color:#94a3b8;">No tasks yet</td></tr><?php endif; ?>
    </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
