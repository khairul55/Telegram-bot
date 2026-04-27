<?php
$page_title = '⚙️ Settings';
require_once 'header.php';

$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['bot_status', 'reward_per_task', 'min_withdraw', 'referral_bonus', 'daily_bonus', 'currency', 'support_username', 'admin_password', 'bot_token', 'bot_username'];
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            updateSetting($field, trim($_POST[$field]));
        }
    }
    $msg = '<div class="alert alert-success">Settings updated successfully!</div>';
}

$settings = [];
$rows = $db->query("SELECT * FROM `settings`")->fetchAll();
foreach ($rows as $r) {
    $settings[$r['key_name']] = $r['value'];
}
?>

<?= $msg ?>

<form method="POST">
<div class="card">
    <h2>Bot Settings</h2>
    <div class="form-row">
        <div class="form-group">
            <label>Bot Status</label>
            <select name="bot_status">
                <option value="on" <?= ($settings['bot_status'] ?? '') === 'on' ? 'selected' : '' ?>>ON</option>
                <option value="off" <?= ($settings['bot_status'] ?? '') === 'off' ? 'selected' : '' ?>>OFF</option>
            </select>
        </div>
        <div class="form-group">
            <label>Currency</label>
            <input type="text" name="currency" value="<?= htmlspecialchars($settings['currency'] ?? 'BDT') ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Bot Token</label>
            <input type="text" name="bot_token" value="<?= htmlspecialchars($settings['bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF...">
        </div>
        <div class="form-group">
            <label>Bot Username (without @)</label>
            <input type="text" name="bot_username" value="<?= htmlspecialchars($settings['bot_username'] ?? '') ?>" placeholder="YourBotUsername">
        </div>
    </div>
</div>

<div class="card">
    <h2>Reward Settings</h2>
    <div class="form-row">
        <div class="form-group">
            <label>Default Reward per Task</label>
            <input type="number" name="reward_per_task" step="0.01" value="<?= htmlspecialchars($settings['reward_per_task'] ?? '5') ?>">
        </div>
        <div class="form-group">
            <label>Minimum Withdraw</label>
            <input type="number" name="min_withdraw" step="0.01" value="<?= htmlspecialchars($settings['min_withdraw'] ?? '100') ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Referral Bonus</label>
            <input type="number" name="referral_bonus" step="0.01" value="<?= htmlspecialchars($settings['referral_bonus'] ?? '10') ?>">
        </div>
        <div class="form-group">
            <label>Daily Bonus</label>
            <input type="number" name="daily_bonus" step="0.01" value="<?= htmlspecialchars($settings['daily_bonus'] ?? '2') ?>">
        </div>
    </div>
</div>

<div class="card">
    <h2>Other Settings</h2>
    <div class="form-row">
        <div class="form-group">
            <label>Support Username</label>
            <input type="text" name="support_username" value="<?= htmlspecialchars($settings['support_username'] ?? '') ?>" placeholder="@admin">
        </div>
        <div class="form-group">
            <label>Admin Password</label>
            <input type="text" name="admin_password" value="<?= htmlspecialchars($settings['admin_password'] ?? '') ?>">
        </div>
    </div>
</div>

<button type="submit" class="btn btn-primary" style="margin-bottom:20px;">💾 Save All Settings</button>
</form>

<?php require_once 'footer.php'; ?>
