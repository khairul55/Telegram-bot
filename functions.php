<?php
require_once __DIR__ . '/config.php';

// ==================== TELEGRAM API ====================

function apiRequest($method, $params = []) {
    $token = getBotToken();
    $url = "https://api.telegram.org/bot{$token}/{$method}";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

function sendMessage($chat_id, $text, $keyboard = null, $parse_mode = 'HTML') {
    $params = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => $parse_mode
    ];
    if ($keyboard) {
        $params['reply_markup'] = json_encode($keyboard);
    }
    return apiRequest('sendMessage', $params);
}

function editMessage($chat_id, $message_id, $text, $keyboard = null) {
    $params = [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    if ($keyboard) {
        $params['reply_markup'] = json_encode($keyboard);
    }
    return apiRequest('editMessageText', $params);
}

function answerCallback($callback_id, $text = '', $show_alert = false) {
    return apiRequest('answerCallbackQuery', [
        'callback_query_id' => $callback_id,
        'text' => $text,
        'show_alert' => $show_alert
    ]);
}

function getChatMember($chat_id, $user_id) {
    return apiRequest('getChatMember', [
        'chat_id' => $chat_id,
        'user_id' => $user_id
    ]);
}

// ==================== KEYBOARDS ====================

function mainMenuKeyboard() {
    return [
        'keyboard' => [
            [['text' => '🏠 Home'], ['text' => '📋 Start Task']],
            [['text' => '💰 Withdraw'], ['text' => '👥 Refer']],
            [['text' => '📊 My Withdrawals'], ['text' => '🎁 Daily Bonus']],
            [['text' => '📞 Support']]
        ],
        'resize_keyboard' => true
    ];
}

function forceJoinKeyboard($channels) {
    $buttons = [];
    foreach ($channels as $ch) {
        $buttons[] = [['text' => "📢 Join {$ch['title']}", 'url' => "https://t.me/" . ltrim($ch['username'], '@')]];
    }
    $buttons[] = [['text' => '✅ I Joined', 'callback_data' => 'check_join']];
    return ['inline_keyboard' => $buttons];
}

// ==================== USER FUNCTIONS ====================

function getUser($user_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM `users` WHERE `id` = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

function createUser($user_id, $first_name, $username, $refer_by = null) {
    $db = getDB();
    $stmt = $db->prepare("INSERT IGNORE INTO `users` (`id`, `first_name`, `username`, `refer_by`) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $first_name, $username, $refer_by]);

    if ($stmt->rowCount() > 0 && $refer_by) {
        $bonus = floatval(getSetting('referral_bonus'));
        addBalance($refer_by, $bonus);
        sendMessage($refer_by, "🎉 New referral! You earned <b>{$bonus} " . getSetting('currency') . "</b>!");
    }

    return getUser($user_id);
}

function updateUser($user_id, $data) {
    $db = getDB();
    $sets = [];
    $values = [];
    foreach ($data as $key => $val) {
        $sets[] = "`{$key}` = ?";
        $values[] = $val;
    }
    $values[] = $user_id;
    $stmt = $db->prepare("UPDATE `users` SET " . implode(', ', $sets) . " WHERE `id` = ?");
    return $stmt->execute($values);
}

function addBalance($user_id, $amount) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE `users` SET `balance` = `balance` + ?, `total_earned` = `total_earned` + ? WHERE `id` = ?");
    return $stmt->execute([$amount, $amount, $user_id]);
}

function deductBalance($user_id, $amount) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE `users` SET `balance` = `balance` - ? WHERE `id` = ? AND `balance` >= ?");
    $stmt->execute([$amount, $user_id, $amount]);
    return $stmt->rowCount() > 0;
}

// ==================== CHANNEL / FORCE JOIN ====================

function getActiveChannels() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM `channels` WHERE `active` = 1");
    return $stmt->fetchAll();
}

function checkForceJoin($user_id) {
    $channels = getActiveChannels();
    $notJoined = [];

    foreach ($channels as $ch) {
        $result = getChatMember($ch['username'], $user_id);
        if (!$result || !$result['ok']) {
            $notJoined[] = $ch;
            continue;
        }
        $status = $result['result']['status'] ?? '';
        if (in_array($status, ['left', 'kicked'])) {
            $notJoined[] = $ch;
        }
    }

    return $notJoined;
}

// ==================== TASK FUNCTIONS ====================

function getActiveTasks() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM `tasks` WHERE `status` = 1 AND `completed` < `total_limit` ORDER BY `id` DESC");
    return $stmt->fetchAll();
}

function getTask($task_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM `tasks` WHERE `id` = ?");
    $stmt->execute([$task_id]);
    return $stmt->fetch();
}

function hasCompletedTask($user_id, $task_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM `task_logs` WHERE `user_id` = ? AND `task_id` = ? AND `status` = 'completed'");
    $stmt->execute([$user_id, $task_id]);
    return $stmt->fetchColumn() > 0;
}

function hasStartedTask($user_id, $task_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM `task_logs` WHERE `user_id` = ? AND `task_id` = ? AND `status` = 'started'");
    $stmt->execute([$user_id, $task_id]);
    return $stmt->fetch();
}

function startTask($user_id, $task_id) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO `task_logs` (`user_id`, `task_id`, `status`) VALUES (?, ?, 'started')");
    return $stmt->execute([$user_id, $task_id]);
}

function completeTask($user_id, $task_id) {
    $db = getDB();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("UPDATE `task_logs` SET `status` = 'completed', `completed_at` = NOW() WHERE `user_id` = ? AND `task_id` = ? AND `status` = 'started'");
        $stmt->execute([$user_id, $task_id]);

        $stmt2 = $db->prepare("UPDATE `tasks` SET `completed` = `completed` + 1 WHERE `id` = ?");
        $stmt2->execute([$task_id]);

        $task = getTask($task_id);
        addBalance($user_id, $task['reward']);

        $db->commit();
        return $task['reward'];
    } catch (Exception $e) {
        $db->rollBack();
        return false;
    }
}

// ==================== WITHDRAW FUNCTIONS ====================

function createWithdrawal($user_id, $amount, $method, $number) {
    if (!deductBalance($user_id, $amount)) {
        return false;
    }
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO `withdrawals` (`user_id`, `amount`, `method`, `number`) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $amount, $method, $number]);
    return $db->lastInsertId();
}

function getUserWithdrawals($user_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM `withdrawals` WHERE `user_id` = ? ORDER BY `id` DESC LIMIT 20");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function hasPendingWithdrawal($user_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM `withdrawals` WHERE `user_id` = ? AND `status` = 'pending'");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn() > 0;
}

// ==================== DAILY BONUS ====================

function canClaimDailyBonus($user_id) {
    $user = getUser($user_id);
    if (!$user['last_bonus']) return true;
    return $user['last_bonus'] < date('Y-m-d');
}

function claimDailyBonus($user_id) {
    $bonus = floatval(getSetting('daily_bonus'));
    addBalance($user_id, $bonus);
    $db = getDB();
    $stmt = $db->prepare("UPDATE `users` SET `last_bonus` = CURDATE() WHERE `id` = ?");
    $stmt->execute([$user_id]);
    return $bonus;
}

// ==================== STATS ====================

function getTotalUsers() {
    return getDB()->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
}

function getTotalTasks() {
    return getDB()->query("SELECT COUNT(*) FROM `tasks`")->fetchColumn();
}

function getTotalWithdrawals() {
    return getDB()->query("SELECT COUNT(*) FROM `withdrawals`")->fetchColumn();
}

function getPendingWithdrawals() {
    return getDB()->query("SELECT COUNT(*) FROM `withdrawals` WHERE `status` = 'pending'")->fetchColumn();
}

function getTotalPaidAmount() {
    return getDB()->query("SELECT COALESCE(SUM(`amount`), 0) FROM `withdrawals` WHERE `status` = 'approved'")->fetchColumn();
}

function getReferralCount($user_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM `users` WHERE `refer_by` = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}
