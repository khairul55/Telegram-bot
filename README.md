# Telegram Earning Bot

A complete Telegram earning bot with PHP + MySQL and a responsive admin panel.

## Features

- **Task System** - Users complete tasks (visit URLs) and earn rewards
- **Force Join** - Multi-channel force join before using bot
- **Referral System** - Invite friends and earn bonus
- **Daily Bonus** - Daily claimable reward
- **Withdraw System** - bKash/Nagad withdrawal with admin approval
- **Anti-Fraud** - Duplicate task prevention, time-based verification
- **Broadcast** - Send messages to all users
- **Admin Panel** - Full web-based management dashboard

## Requirements

- PHP 7.4+ with PDO MySQL & cURL extensions
- MySQL 5.7+
- SSL certificate (HTTPS required for Telegram webhooks)
- A Telegram Bot Token from [@BotFather](https://t.me/BotFather)

## Installation

### Step 1: Create Database

1. Login to phpMyAdmin or MySQL CLI
2. Import `database.sql`:
   ```
   mysql -u root -p < database.sql
   ```

### Step 2: Configure Database

Edit `config.php` and set your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'earning_bot');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

### Step 3: Upload Files

Upload all files to your web hosting (public_html or a subdomain).

### Step 4: Set Bot Token

1. Go to `https://yourdomain.com/admin/login.php`
2. Login with password: `admin123`
3. Go to **Settings** page
4. Enter your Bot Token and Bot Username
5. Save settings

### Step 5: Set Webhook

Visit this URL in your browser:
```
https://yourdomain.com/set_webhook.php
```

Or set manually via Telegram API:
```
https://api.telegram.org/bot<YOUR_TOKEN>/setWebhook?url=https://yourdomain.com/bot.php
```

**Delete `set_webhook.php` after setup!**

### Step 6: Add Channels

1. Go to Admin Panel > Channels
2. Add your Telegram channels (e.g., `@yourchannel`)
3. Make sure the bot is an admin in those channels

## File Structure

```
telegram-earning-bot/
├── config.php          # Database configuration
├── functions.php       # All helper functions
├── bot.php             # Telegram webhook handler
├── set_webhook.php     # One-time webhook setup
├── database.sql        # Database schema
├── index.php           # Root redirect
└── admin/
    ├── header.php      # Shared header + sidebar
    ├── footer.php      # Shared footer
    ├── login.php       # Admin login
    ├── logout.php      # Admin logout
    ├── index.php       # Dashboard
    ├── channels.php    # Channel management
    ├── tasks.php       # Task management
    ├── users.php       # User management
    ├── withdraw.php    # Withdrawal management
    ├── broadcast.php   # Broadcast messages
    └── settings.php    # Bot settings
```

## Admin Panel

- **URL:** `https://yourdomain.com/admin/`
- **Default Password:** `admin123` (change in Settings!)

## Security Notes

1. Change the default admin password immediately
2. Delete `set_webhook.php` after webhook is set
3. All database queries use PDO prepared statements
4. Input validation on all forms
5. Session-based authentication for admin panel

## Bot Commands

| Command | Description |
|---------|-------------|
| /start | Register & show main menu |
| Home | User dashboard with balance |
| Start Task | View & complete available tasks |
| Withdraw | Request withdrawal (bKash/Nagad) |
| Refer | Get referral link |
| My Withdrawals | View withdrawal history |
| Daily Bonus | Claim daily reward |
| Support | Contact support |

## Withdraw Format

Users send withdrawal requests in this format:
```
amount method phone_number
```
Example: `100 bkash 01712345678`
