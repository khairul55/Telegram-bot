<?php
require_once __DIR__ . '/functions.php';

$input = file_get_contents('php://input');
$update = json_decode($input, true);

if (!$update) exit;

// Bot status check
if (getSetting('bot_status') !== 'on') exit;

$currency = getSetting('currency');
$bot_username = getSetting('bot_username');

// ==================== HANDLE MESSAGE ====================
if (isset($update['message'])) {
    $message = $update['message'];
    $chat_id = $message['chat']['id'];
    $user_id = $message['from']['id'];
    $first_name = $message['from']['first_name'] ?? 'User';
    $username = $message['from']['username'] ?? '';
    $text = trim($message['text'] ?? '');

    // Register or get user
    $user = getUser($user_id);
    if (!$user) {
        $refer_by = null;
        if (strpos($text, '/start ') === 0) {
            $ref = str_replace('/start ', '', $text);
            if (is_numeric($ref) && $ref != $user_id) {
                $refer_by = intval($ref);
            }
        }
        $user = createUser($user_id, $first_name, $username, $refer_by);
        $text = '/start';
    }

    // Update name/username
    if ($user['first_name'] !== $first_name || $user['username'] !== $username) {
        updateUser($user_id, ['first_name' => $first_name, 'username' => $username]);
    }

    // Check banned
    if ($user['banned']) {
        sendMessage($chat_id, "🚫 You are banned from using this bot.");
        exit;
    }

    // Force join check
    $notJoined = checkForceJoin($user_id);
    if (!empty($notJoined) && $text !== '/start') {
        sendMessage($chat_id, "⚠️ You must join all required channels to use this bot!", forceJoinKeyboard($notJoined));
        exit;
    }

    // ==================== COMMANDS ====================

    if ($text === '/start') {
        if (!empty($notJoined)) {
            sendMessage($chat_id,
                "👋 Welcome <b>{$first_name}</b>!\n\n" .
                "📢 Please join all required channels first:",
                forceJoinKeyboard($notJoined)
            );
        } else {
            updateUser($user_id, ['joined' => 1]);
            sendMessage($chat_id,
                "👋 Welcome <b>{$first_name}</b>!\n\n" .
                "💰 Complete tasks and earn money!\n" .
                "🎁 Daily bonus available!\n" .
                "👥 Invite friends for extra rewards!\n\n" .
                "Use the menu below to get started! 👇",
                mainMenuKeyboard()
            );
        }
        exit;
    }

    // Home
    if ($text === '🏠 Home') {
        $referrals = getReferralCount($user_id);
        sendMessage($chat_id,
            "🏠 <b>Your Dashboard</b>\n\n" .
            "👤 Name: <b>{$first_name}</b>\n" .
            "🆔 ID: <code>{$user_id}</code>\n" .
            "💰 Balance: <b>{$user['balance']} {$currency}</b>\n" .
            "📊 Total Earned: <b>{$user['total_earned']} {$currency}</b>\n" .
            "👥 Referrals: <b>{$referrals}</b>",
            mainMenuKeyboard()
        );
        exit;
    }

    // Start Task
    if ($text === '📋 Start Task') {
        $tasks = getActiveTasks();
        if (empty($tasks)) {
            sendMessage($chat_id, "😔 No tasks available right now. Check back later!", mainMenuKeyboard());
            exit;
        }

        $buttons = [];
        foreach ($tasks as $task) {
            if (hasCompletedTask($user_id, $task['id'])) continue;
            $remaining = $task['total_limit'] - $task['completed'];
            $buttons[] = [[
                'text' => "📋 {$task['title']} (+{$task['reward']} {$currency})",
                'callback_data' => "task_{$task['id']}"
            ]];
        }

        if (empty($buttons)) {
            sendMessage($chat_id, "✅ You've completed all available tasks! Check back later.", mainMenuKeyboard());
            exit;
        }

        sendMessage($chat_id,
            "📋 <b>Available Tasks</b>\n\nSelect a task to start earning:",
            ['inline_keyboard' => $buttons]
        );
        exit;
    }

    // Withdraw
    if ($text === '💰 Withdraw') {
        $min = getSetting('min_withdraw');
        $user = getUser($user_id);

        if ($user['balance'] < floatval($min)) {
            sendMessage($chat_id,
                "💰 <b>Withdraw</b>\n\n" .
                "Your balance: <b>{$user['balance']} {$currency}</b>\n" .
                "Minimum withdraw: <b>{$min} {$currency}</b>\n\n" .
                "❌ Insufficient balance. Keep completing tasks!",
                mainMenuKeyboard()
            );
            exit;
        }

        if (hasPendingWithdrawal($user_id)) {
            sendMessage($chat_id, "⏳ You already have a pending withdrawal request. Please wait for it to be processed.", mainMenuKeyboard());
            exit;
        }

        sendMessage($chat_id,
            "💰 <b>Withdraw Funds</b>\n\n" .
            "Balance: <b>{$user['balance']} {$currency}</b>\n" .
            "Minimum: <b>{$min} {$currency}</b>\n\n" .
            "Select payment method:",
            ['inline_keyboard' => [
                [['text' => '📱 bKash', 'callback_data' => 'withdraw_bkash']],
                [['text' => '📱 Nagad', 'callback_data' => 'withdraw_nagad']],
                [['text' => '❌ Cancel', 'callback_data' => 'cancel_withdraw']]
            ]]
        );
        exit;
    }

    // Refer
    if ($text === '👥 Refer') {
        $referrals = getReferralCount($user_id);
        $bonus = getSetting('referral_bonus');
        $link = "https://t.me/{$bot_username}?start={$user_id}";
        sendMessage($chat_id,
            "👥 <b>Referral Program</b>\n\n" .
            "🔗 Your referral link:\n<code>{$link}</code>\n\n" .
            "💰 Earn <b>{$bonus} {$currency}</b> for each friend!\n" .
            "👥 Total referrals: <b>{$referrals}</b>\n\n" .
            "Share your link and start earning!",
            mainMenuKeyboard()
        );
        exit;
    }

    // My Withdrawals
    if ($text === '📊 My Withdrawals') {
        $withdrawals = getUserWithdrawals($user_id);
        if (empty($withdrawals)) {
            sendMessage($chat_id, "📊 You have no withdrawal history yet.", mainMenuKeyboard());
            exit;
        }

        $msg = "📊 <b>Your Withdrawals</b>\n\n";
        foreach ($withdrawals as $w) {
            $status_icon = match($w['status']) {
                'pending' => '⏳',
                'approved' => '✅',
                'rejected' => '❌',
                default => '❓'
            };
            $msg .= "{$status_icon} #{$w['id']} | {$w['amount']} {$currency} | {$w['method']} | {$w['status']}\n";
        }
        sendMessage($chat_id, $msg, mainMenuKeyboard());
        exit;
    }

    // Daily Bonus
    if ($text === '🎁 Daily Bonus') {
        if (canClaimDailyBonus($user_id)) {
            $bonus = claimDailyBonus($user_id);
            sendMessage($chat_id,
                "🎁 <b>Daily Bonus Claimed!</b>\n\n" .
                "💰 You received <b>{$bonus} {$currency}</b>!\n" .
                "Come back tomorrow for more!",
                mainMenuKeyboard()
            );
        } else {
            sendMessage($chat_id,
                "🎁 <b>Daily Bonus</b>\n\n" .
                "❌ You already claimed today's bonus.\n" .
                "⏰ Come back tomorrow!",
                mainMenuKeyboard()
            );
        }
        exit;
    }

    // Support
    if ($text === '📞 Support') {
        $support = getSetting('support_username');
        sendMessage($chat_id,
            "📞 <b>Support</b>\n\n" .
            "For any issues or queries, contact:\n{$support}",
            mainMenuKeyboard()
        );
        exit;
    }

    // Handle withdraw amount input (stored in session via callback state)
    // We use a simple pattern: "amount method" stored after callback
    if (preg_match('/^(\d+(\.\d{1,2})?)\s+(bkash|nagad)\s+(\d{11})$/', $text, $matches)) {
        $amount = floatval($matches[1]);
        $method = $matches[3];
        $number = $matches[4];
        $min = floatval(getSetting('min_withdraw'));

        if ($amount < $min) {
            sendMessage($chat_id, "❌ Minimum withdrawal is {$min} {$currency}.", mainMenuKeyboard());
            exit;
        }

        $user = getUser($user_id);
        if ($user['balance'] < $amount) {
            sendMessage($chat_id, "❌ Insufficient balance.", mainMenuKeyboard());
            exit;
        }

        $wid = createWithdrawal($user_id, $amount, $method, $number);
        if ($wid) {
            sendMessage($chat_id,
                "✅ <b>Withdrawal Request Submitted!</b>\n\n" .
                "🆔 Request ID: #{$wid}\n" .
                "💰 Amount: {$amount} {$currency}\n" .
                "📱 Method: {$method}\n" .
                "📞 Number: {$number}\n\n" .
                "⏳ Please wait for admin approval.",
                mainMenuKeyboard()
            );
        } else {
            sendMessage($chat_id, "❌ Failed to process withdrawal. Insufficient balance.", mainMenuKeyboard());
        }
        exit;
    }
}

// ==================== HANDLE CALLBACK QUERY ====================
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $callback_id = $callback['id'];
    $chat_id = $callback['message']['chat']['id'];
    $message_id = $callback['message']['message_id'];
    $user_id = $callback['from']['id'];
    $data = $callback['data'];

    $user = getUser($user_id);
    if (!$user || $user['banned']) {
        answerCallback($callback_id, '🚫 You are banned.', true);
        exit;
    }

    // Check join
    if ($data === 'check_join') {
        $notJoined = checkForceJoin($user_id);
        if (empty($notJoined)) {
            updateUser($user_id, ['joined' => 1]);
            answerCallback($callback_id, '✅ Verified! Welcome!');
            editMessage($chat_id, $message_id,
                "✅ <b>Verified!</b> You've joined all channels.\n\nUse the menu below to start! 👇"
            );
            sendMessage($chat_id, "🏠 Main Menu", mainMenuKeyboard());
        } else {
            answerCallback($callback_id, '❌ You haven\'t joined all channels!', true);
        }
        exit;
    }

    // Task selection
    if (preg_match('/^task_(\d+)$/', $data, $m)) {
        $task_id = intval($m[1]);
        $task = getTask($task_id);

        if (!$task || !$task['status'] || $task['completed'] >= $task['total_limit']) {
            answerCallback($callback_id, '❌ Task no longer available.', true);
            exit;
        }

        if (hasCompletedTask($user_id, $task_id)) {
            answerCallback($callback_id, '❌ Already completed this task.', true);
            exit;
        }

        if (!hasStartedTask($user_id, $task_id)) {
            startTask($user_id, $task_id);
        }

        answerCallback($callback_id);
        editMessage($chat_id, $message_id,
            "📋 <b>{$task['title']}</b>\n\n" .
            "🔗 Visit the link below and stay for <b>{$task['duration']} seconds</b>\n" .
            "💰 Reward: <b>{$task['reward']} {$currency}</b>\n\n" .
            "⏳ Click the link, wait {$task['duration']}s, then click 'Done'",
            ['inline_keyboard' => [
                [['text' => '🔗 Open Link', 'url' => $task['url']]],
                [['text' => "✅ Done (wait {$task['duration']}s)", 'callback_data' => "done_{$task_id}"]],
                [['text' => '🔙 Back', 'callback_data' => 'back_tasks']]
            ]]
        );
        exit;
    }

    // Task completion
    if (preg_match('/^done_(\d+)$/', $data, $m)) {
        $task_id = intval($m[1]);
        $task = getTask($task_id);

        if (!$task) {
            answerCallback($callback_id, '❌ Task not found.', true);
            exit;
        }

        if (hasCompletedTask($user_id, $task_id)) {
            answerCallback($callback_id, '❌ Already completed.', true);
            exit;
        }

        $started = hasStartedTask($user_id, $task_id);
        if (!$started) {
            answerCallback($callback_id, '❌ You must start the task first.', true);
            exit;
        }

        $elapsed = time() - strtotime($started['started_at']);
        if ($elapsed < $task['duration']) {
            $remaining = $task['duration'] - $elapsed;
            answerCallback($callback_id, "⏳ Please wait {$remaining} more seconds!", true);
            exit;
        }

        $reward = completeTask($user_id, $task_id);
        if ($reward !== false) {
            answerCallback($callback_id, "✅ +{$reward} {$currency} earned!");
            editMessage($chat_id, $message_id,
                "✅ <b>Task Completed!</b>\n\n" .
                "💰 Earned: <b>{$reward} {$currency}</b>\n" .
                "Keep completing tasks to earn more!",
                ['inline_keyboard' => [
                    [['text' => '📋 More Tasks', 'callback_data' => 'back_tasks']]
                ]]
            );
        } else {
            answerCallback($callback_id, '❌ Error completing task.', true);
        }
        exit;
    }

    // Back to tasks
    if ($data === 'back_tasks') {
        $tasks = getActiveTasks();
        $buttons = [];
        foreach ($tasks as $task) {
            if (hasCompletedTask($user_id, $task['id'])) continue;
            $buttons[] = [[
                'text' => "📋 {$task['title']} (+{$task['reward']} {$currency})",
                'callback_data' => "task_{$task['id']}"
            ]];
        }

        if (empty($buttons)) {
            editMessage($chat_id, $message_id, "✅ You've completed all available tasks!");
        } else {
            editMessage($chat_id, $message_id,
                "📋 <b>Available Tasks</b>\n\nSelect a task:",
                ['inline_keyboard' => $buttons]
            );
        }
        answerCallback($callback_id);
        exit;
    }

    // Withdraw method selection
    if (preg_match('/^withdraw_(bkash|nagad)$/', $data, $m)) {
        $method = $m[1];
        $min = getSetting('min_withdraw');
        answerCallback($callback_id);
        editMessage($chat_id, $message_id,
            "📱 <b>Withdraw via {$method}</b>\n\n" .
            "Send your details in this format:\n" .
            "<code>amount {$method} phone_number</code>\n\n" .
            "Example: <code>{$min} {$method} 01712345678</code>\n\n" .
            "Minimum: {$min} {$currency}"
        );
        exit;
    }

    // Cancel withdraw
    if ($data === 'cancel_withdraw') {
        answerCallback($callback_id, 'Cancelled');
        editMessage($chat_id, $message_id, "❌ Withdrawal cancelled.");
        exit;
    }

    answerCallback($callback_id);
}
