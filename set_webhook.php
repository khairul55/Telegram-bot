<?php
// Run this file ONCE to set webhook
// Usage: https://yourdomain.com/set_webhook.php

require_once __DIR__ . '/config.php';

$token = getSetting('bot_token');
$webhook_url = "https://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/bot.php";

$url = "https://api.telegram.org/bot{$token}/setWebhook?url=" . urlencode($webhook_url);

$response = file_get_contents($url);
$result = json_decode($response, true);

echo "<h2>Webhook Setup</h2>";
echo "<p><b>URL:</b> {$webhook_url}</p>";

if ($result['ok'] ?? false) {
    echo "<p style='color:green;'><b>Success!</b> " . ($result['description'] ?? '') . "</p>";
} else {
    echo "<p style='color:red;'><b>Failed!</b> " . ($result['description'] ?? 'Unknown error') . "</p>";
}

echo "<p><b>Tip:</b> Delete this file after setting the webhook for security.</p>";
