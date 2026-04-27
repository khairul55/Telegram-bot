<?php
$page_title = '📣 Broadcast';
require_once 'header.php';

$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $broadcast_msg = trim($_POST['message']);
    if ($broadcast_msg) {
        $users = $db->query("SELECT `id` FROM `users` WHERE `banned` = 0")->fetchAll();
        $sent = 0;
        $failed = 0;

        foreach ($users as $u) {
            $result = sendMessage($u['id'], $broadcast_msg);
            if ($result && ($result['ok'] ?? false)) {
                $sent++;
            } else {
                $failed++;
            }
            usleep(50000); // 50ms delay to avoid rate limits
        }

        $stmt = $db->prepare("INSERT INTO `broadcast_logs` (`message`, `total_sent`, `total_failed`, `status`) VALUES (?, ?, ?, 'completed')");
        $stmt->execute([$broadcast_msg, $sent, $failed]);

        $msg = "<div class=\"alert alert-success\">Broadcast complete! Sent: {$sent}, Failed: {$failed}</div>";
    }
}

$logs = $db->query("SELECT * FROM `broadcast_logs` ORDER BY `id` DESC LIMIT 10")->fetchAll();
?>

<?= $msg ?>

<div class="card">
    <h2>Send Broadcast Message</h2>
    <form method="POST" onsubmit="return confirm('Send this message to all users?')">
        <div class="form-group">
            <label>Message (HTML supported)</label>
            <textarea name="message" placeholder="Type your broadcast message here... HTML tags like <b>bold</b> and <i>italic</i> are supported." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">📣 Send to All Users</button>
    </form>
</div>

<div class="card">
    <h2>Broadcast History</h2>
    <div class="table-responsive">
    <table>
        <tr><th>ID</th><th>Message</th><th>Sent</th><th>Failed</th><th>Date</th></tr>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= $log['id'] ?></td>
            <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(substr($log['message'], 0, 100)) ?></td>
            <td><span class="badge badge-success"><?= $log['total_sent'] ?></span></td>
            <td><span class="badge badge-danger"><?= $log['total_failed'] ?></span></td>
            <td><?= date('M d, H:i', strtotime($log['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?><tr><td colspan="5" style="text-align:center;color:#94a3b8;">No broadcasts yet</td></tr><?php endif; ?>
    </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
