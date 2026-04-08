<?php

/**
 * admin.php
 *
 * Day 3: Admin page to view file logs.
 * Demonstrates file_get_contents(), explode(), and displaying log entries.
 */

session_start();

// Simple auth check
if (!isset($_SESSION['subtrack_user_session'])) {
    header('Location: login.php');
    exit;
}

$logFile = __DIR__ . '/../../logs/events.log';
$logEntries = [];

if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    if ($logContent) {
        $logEntries = explode("\n", trim($logContent));
        $logEntries = array_reverse($logEntries); // Show latest first
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - SubTrack</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 1rem; }
        .log-entry { margin: 0.5rem 0; padding: 0.5rem; background: #f9f9f9; border-left: 4px solid #28a745; }
        pre { white-space: pre-wrap; word-wrap: break-word; }
    </style>
</head>
<body>
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['subtrack_user_session'], ENT_QUOTES, 'UTF-8'); ?> | <a href="logout.php">Logout</a></p>

    <section>
        <h2>Event Logs</h2>
        <?php if (empty($logEntries)): ?>
            <p>No events logged yet.</p>
        <?php else: ?>
            <?php foreach ($logEntries as $entry): ?>
                <?php if (trim($entry)): ?>
                    <div class="log-entry">
                        <pre><?php echo htmlspecialchars($entry, ENT_QUOTES, 'UTF-8'); ?></pre>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <p><a href="index.php">Back to Home</a></p>
</body>
</html>
