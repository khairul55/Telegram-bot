<?php
session_start();
require_once __DIR__ . '/../functions.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
        header('Location: login.php');
        exit;
    }
}

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$currency = getSetting('currency');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Earning Bot</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --success: #22c55e;
            --warning: #eab308;
            --danger: #ef4444;
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #1e293b;
            --text-light: #64748b;
            --border: #e2e8f0;
            --sidebar: #1e293b;
        }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: var(--bg); color: var(--text); }
        a { text-decoration: none; color: inherit; }

        /* Sidebar */
        .sidebar {
            position: fixed; top: 0; left: 0; width: 250px; height: 100vh;
            background: var(--sidebar); color: white; padding: 20px 0; z-index: 100;
            transition: transform 0.3s;
        }
        .sidebar .logo { padding: 0 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 20px; font-weight: 700; }
        .sidebar .logo span { color: var(--primary); }
        .sidebar nav { padding: 15px 0; }
        .sidebar nav a {
            display: flex; align-items: center; gap: 12px; padding: 12px 20px;
            color: #94a3b8; transition: all 0.2s; font-size: 14px;
        }
        .sidebar nav a:hover, .sidebar nav a.active { color: white; background: rgba(255,255,255,0.08); }
        .sidebar nav a.active { border-left: 3px solid var(--primary); }

        /* Main content */
        .main { margin-left: 250px; padding: 20px; min-height: 100vh; }
        .topbar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);
        }
        .topbar h1 { font-size: 24px; }
        .topbar .logout-btn {
            padding: 8px 16px; background: var(--danger); color: white;
            border: none; border-radius: 6px; cursor: pointer; font-size: 13px;
        }

        /* Cards */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card {
            background: var(--card); border-radius: 12px; padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .stat-card .label { font-size: 13px; color: var(--text-light); margin-bottom: 5px; }
        .stat-card .value { font-size: 28px; font-weight: 700; }
        .stat-card.purple .value { color: var(--primary); }
        .stat-card.green .value { color: var(--success); }
        .stat-card.yellow .value { color: var(--warning); }
        .stat-card.red .value { color: var(--danger); }

        /* Table */
        .card { background: var(--card); border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card h2 { font-size: 18px; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 10px 12px; background: var(--bg); font-size: 13px; color: var(--text-light); font-weight: 600; }
        td { padding: 10px 12px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tr:last-child td { border-bottom: none; }

        /* Buttons */
        .btn {
            display: inline-block; padding: 6px 14px; border-radius: 6px;
            font-size: 13px; font-weight: 500; border: none; cursor: pointer; transition: 0.2s;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-success { background: var(--success); color: white; }
        .btn-warning { background: var(--warning); color: #000; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }

        /* Forms */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 14px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 12px; border: 1px solid var(--border);
            border-radius: 8px; font-size: 14px; background: var(--bg);
        }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        /* Badges */
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 20px;
            font-size: 12px; font-weight: 600;
        }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-warning { background: #fef9c3; color: #a16207; }
        .badge-danger { background: #fecaca; color: #dc2626; }
        .badge-info { background: #dbeafe; color: #2563eb; }

        /* Alert */
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fecaca; color: #dc2626; border: 1px solid #fca5a5; }

        /* Hamburger */
        .hamburger { display: none; background: var(--sidebar); color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 20px; cursor: pointer; }
        .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99; }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .overlay.open { display: block; }
            .main { margin-left: 0; }
            .hamburger { display: inline-block; }
            .form-row { grid-template-columns: 1fr; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            td, th { padding: 8px 6px; font-size: 12px; }
            .table-responsive { overflow-x: auto; }
        }
    </style>
</head>
<body>
<?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']): ?>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
<div class="sidebar" id="sidebar">
    <div class="logo">🤖 <span>Earning</span> Bot</div>
    <nav>
        <a href="index.php" class="<?= $current_page === 'index' ? 'active' : '' ?>">📊 Dashboard</a>
        <a href="channels.php" class="<?= $current_page === 'channels' ? 'active' : '' ?>">📢 Channels</a>
        <a href="tasks.php" class="<?= $current_page === 'tasks' ? 'active' : '' ?>">📋 Tasks</a>
        <a href="users.php" class="<?= $current_page === 'users' ? 'active' : '' ?>">👥 Users</a>
        <a href="withdraw.php" class="<?= $current_page === 'withdraw' ? 'active' : '' ?>">💰 Withdrawals</a>
        <a href="broadcast.php" class="<?= $current_page === 'broadcast' ? 'active' : '' ?>">📣 Broadcast</a>
        <a href="settings.php" class="<?= $current_page === 'settings' ? 'active' : '' ?>">⚙️ Settings</a>
    </nav>
</div>
<div class="main">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:10px;">
            <button class="hamburger" onclick="toggleSidebar()">☰</button>
            <h1><?= $page_title ?? 'Dashboard' ?></h1>
        </div>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
<?php endif; ?>
