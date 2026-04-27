<?php
$page_title = '📊 Dashboard';
require_once 'header.php';

$total_users = getTotalUsers();
$total_tasks = getTotalTasks();
$total_withdraw = getTotalWithdrawals();
$pending_withdraw = getPendingWithdrawals();
$total_paid = getTotalPaidAmount();

$db = getDB();
$recent_users = $db->query("SELECT * FROM `users` ORDER BY `created_at` DESC LIMIT 5")->fetchAll();
$recent_withdrawals = $db->query("SELECT w.*, u.first_name FROM `withdrawals` w LEFT JOIN `users` u ON w.user_id = u.id ORDER BY w.id DESC LIMIT 5")->fetchAll();
?>

<div class="stats">
    <div class="stat-card purple">
        <div class="label">Total Users</div>
        <div class="value"><?= number_format($total_users) ?></div>
    </div>
    <div class="stat-card green">
        <div class="label">Total Tasks</div>
        <div class="value"><?= number_format($total_tasks) ?></div>
    </div>
    <div class="stat-card yellow">
        <div class="label">Pending Withdrawals</div>
        <div class="value"><?= number_format($pending_withdraw) ?></div>
    </div>
    <div class="stat-card red">
        <div class="label">Total Paid</div>
        <div class="value"><?= number_format($total_paid, 2) ?> <?= $currency ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="card">
        <h2>Recent Users</h2>
        <div class="table-responsive">
        <table>
            <tr><th>ID</th><th>Name</th><th>Balance</th><th>Date</th></tr>
            <?php foreach ($recent_users as $u): ?>
            <tr>
                <td><code><?= $u['id'] ?></code></td>
                <td><?= htmlspecialchars($u['first_name']) ?></td>
                <td><?= $u['balance'] ?> <?= $currency ?></td>
                <td><?= date('M d', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recent_users)): ?><tr><td colspan="4" style="text-align:center;color:#94a3b8;">No users yet</td></tr><?php endif; ?>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Recent Withdrawals</h2>
        <div class="table-responsive">
        <table>
            <tr><th>User</th><th>Amount</th><th>Method</th><th>Status</th></tr>
            <?php foreach ($recent_withdrawals as $w): ?>
            <tr>
                <td><?= htmlspecialchars($w['first_name'] ?? 'Unknown') ?></td>
                <td><?= $w['amount'] ?> <?= $currency ?></td>
                <td><?= $w['method'] ?></td>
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
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recent_withdrawals)): ?><tr><td colspan="4" style="text-align:center;color:#94a3b8;">No withdrawals yet</td></tr><?php endif; ?>
        </table>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
