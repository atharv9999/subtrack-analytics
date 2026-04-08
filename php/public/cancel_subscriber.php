<?php

/**
 * cancel_subscriber.php
 *
 * Day 3: Form handling for cancelling subscribers.
 * Demonstrates GET + POST combined, database updates, file logging.
 */

require_once __DIR__ . '/../src/Config.php';
require_once __DIR__ . '/../src/Database/ODBCConnection.php';
require_once __DIR__ . '/../src/SubscriberHelper.php';

use SubTrack\Database\ODBCConnection;
use SubTrack\Helpers\SubscriberHelper;

session_start();

$config = require __DIR__ . '/../src/Config.php';
$db = new ODBCConnection($config['database']);

$message = '';
$subscriber = null;

// Handle GET: Fetch subscriber by ID
if (isset($_GET['id'])) {
    $subscriberId = (int) $_GET['id'];
    $result = $db->query('SELECT * FROM subscribers WHERE id = :id', ['id' => $subscriberId]);
    $subscriber = $db->fetchOne($result);
    if (!$subscriber) {
        $message = 'Subscriber not found.';
    }
}

// Handle POST: Cancel subscriber
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscriber_id'])) {
    $subscriberId = (int) $_POST['subscriber_id'];
    $reason = trim($_POST['reason'] ?? '');

    try {
        // Update subscriber status
        $db->query(
            'UPDATE subscribers SET status = \'cancelled\', cancelled_at = NOW() WHERE id = :id',
            ['id' => $subscriberId]
        );

        // Log event to file
        $logEntry = sprintf(
            "[%s] Subscriber %d cancelled. Reason: %s\n",
            date('Y-m-d H:i:s'),
            $subscriberId,
            $reason ?: 'No reason provided'
        );
        file_put_contents(__DIR__ . '/../../logs/events.log', $logEntry, FILE_APPEND);

        $message = 'Subscriber cancelled successfully.';
        $subscriber = null; // Clear form
    } catch (Exception $e) {
        $message = 'Error cancelling subscriber: ' . $e->getMessage();
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Subscriber - SubTrack</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 720px; margin: 2rem auto; padding: 1rem; }
        .message { margin: 1rem 0; padding: 0.75rem; background: #f4f4f4; border-left: 4px solid #007acc; }
        label { display: block; margin: 0.75rem 0 0.25rem; }
        textarea { width: 100%; height: 100px; padding: 0.5rem; }
        button { padding: 0.75rem 1.25rem; margin-top: 1rem; }
    </style>
</head>
<body>
    <h1>Cancel Subscriber</h1>

    <?php if ($message): ?>
        <div class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if ($subscriber): ?>
        <section>
            <h2>Subscriber Details</h2>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($subscriber['email'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($subscriber['status'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Created:</strong> <?php echo htmlspecialchars($subscriber['created_at'], ENT_QUOTES, 'UTF-8'); ?></p>
        </section>

        <form method="post" action="cancel_subscriber.php">
            <input type="hidden" name="subscriber_id" value="<?php echo (int) $subscriber['id']; ?>">

            <label for="reason">Cancellation Reason (optional)</label>
            <textarea id="reason" name="reason" placeholder="Why is this subscriber cancelling?"></textarea>

            <button type="submit">Confirm Cancellation</button>
        </form>
    <?php else: ?>
        <form method="get" action="cancel_subscriber.php">
            <label for="id">Subscriber ID</label>
            <input id="id" type="number" name="id" required>
            <button type="submit">Find Subscriber</button>
        </form>
    <?php endif; ?>

    <p><a href="index.php">Back to Home</a></p>
</body>
</html>
