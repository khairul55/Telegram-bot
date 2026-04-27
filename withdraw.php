<?php
$page_title = '💰 Withdrawal Management';
require_once 'header.php';

$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $wid = intval($_POST['wid'] ?? 0);

    if ($_POST['action'] === 'approve') {
        $db->prepare("UPDATE `withdrawals` SET `status` = 'approved' WHERE `id` = ? AND `status` = 'pending'")->execute([$wid]);
        $w = $db->prepare("SELECT * FROM `withdrawals` WHERE `id` = ?");
        $w->execute([$wid]);
        $wd = $w->fetch();
        if ($wd) {
            sendMessage($wd['user_id'], "✅ <b>Withdrawal Approved!</b>\n\n💰 Amount: {$wd['amount']} {$currency}\n📱 Method: {$wd['method']}\n📞 Number: {$wd['number']}\n\nThank you for using our bot!");
        }
        $msg = '<div class="alert alert-success">Withdrawal approved & user notified!</div>';
    }

    if ($_POST['action'] === 'reject') {
        $w = $db->prepare("SELECT * FROM `withdrawals` WHERE `id` = ? AND `status` = 'pending'");
        $w->execute([$wid]);
        $wd = $w->fetch();
        if ($wd) {
            $db->prepare("UPDATE `withdrawals` SET `status` = 'rejected' WHERE `id` = ?")->execute([$wid]);
            $db->prepare("UPDATE `users` SET `balance` = `balance` + ? WHERE `id` = ?")->execute([$wd['amount'], $wd['user_id']]);
            sendMessage($wd['user_id'], "❌ <b>Withdrawal Rejected</b>\n\n💰 Amount: {$wd['amount']} {$currency}\nYour balance has been refunded.");
        }
        $msg = '<div class="alert alert-success">Withdrawal rejected & balance refunded!</div>';
    }

    if ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM `withdrawals` WHERE `id` = ?")->execute([$wid]);
        $msg = '<div class="alert alert-success">Withdrawal record deleted!</div>';
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';
if ($filter === 'pending') {
    $withdrawals = $db->query("SELECT w.*, u.first_name, u.username FROM `withdrawals` w LEFT JOIN `users` u ON w.user_id = u.id WHERE w.status = 'pending' ORDER BY w.id DESC")->fetchAll();
} elseif ($filter === 'approved') {
    $withdrawals = $db->query("SELECT w.*, u.first_name, u.username FROM `withdrawals` w LEFT JOIN `users` u ON w.user_id = u.id WHERE w.status = 'approved' ORDER BY w.id DESC")->fetchAll();
} elseif ($filter === 'rejected') {
    $withdrawals = $db->query("SELECT w.*, u.first_name, u.username FROM `withdrawals` w LEFT JOIN `users` u ON w.user_id = u.id WHERE w.status = 'rejected' ORDER BY w.id DESC")->fetchAll();
} else {
    $withdrawals = $db->query("SELECT w.*, u.first_name, u.username FROM `withdrawals` w LEFT JOIN `users` u ON w.user_id = u.id ORDER BY w.id DESC")->fetchAll();
}
?>

<?= $msg ?>

<div style="margin-bottom:15px;display:flex;gap:8px;flex-wrap:wrap;">
    <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-warning' ?>">All</a>
    <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-warning' ?>">Pending (<?= getPendingWithdrawals() ?>)</a>
    <a href="?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-primary' : 'btn-warning' ?>">Approved</a>
    <a href="?filter=rejected" class="btn <?= $filter === 'rejected' ? 'btn-primary' : 'btn-warning' ?>">Rejected</a>
</div>

<div class="card">
    <h2>Withdrawals (<?= count($withdrawals) ?>)</h2>
    <div class="table-responsive">
    <table>
        <tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Number</th><th>Status</th><th>Date</th><th>Actions</th></tr>
        <?php foreach ($withdrawals as $w): ?>
        <tr>
            <td>#<?= $w['id'] ?></td>
            <td>
                <?= htmlspecialchars($w['first_name'] ?? '') ?>
                <br><small style="color:#94a3b8;"><?= $w['user_id'] ?></small>
            </td>
            <td><b><?= $w['amount'] ?> <?= $currency ?></b></td>
            <td><?= htmlspecialchars($w['method']) ?></td>
            <td><code><?= htmlspecialchars($w['number']) ?></code></td>
            <td>
                <?php
                $badge = match($w['status']) {
                    'approved' => 'badge-success',
                    'pending' => 'badge-warning',
                    'rejected' => 'badge-danger',
                    default => 'badge-info'
                };
                ?>
                <span class="badge <?= $badge ?>"><?= $w['status'] ?></span>
            </td>
            <td><?= date('M d, H:i', strtotime($w['created_at'])) ?></td>
            <td>
                <?php if ($w['status'] === 'pending'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="wid" value="<?= $w['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="wid" value="<?= $w['id'] ?>">
                        <button type="submit" class="btn btn-warning btn-sm">Reject</button>
                    </form>
                <?php endif; ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this record?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="wid" value="<?= $w['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($withdrawals)): ?><tr><td colspan="8" style="text-align:center;color:#94a3b8;">No withdrawals</td></tr><?php endif; ?>
    </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
