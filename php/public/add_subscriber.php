<?php

/**
 * add_subscriber.php
 *
 * Day 3: Enhanced form handling with database integration and file logging.
 */

require_once __DIR__ . '/../src/Config.php';
require_once __DIR__ . '/../src/Database/ODBCConnection.php';
require_once __DIR__ . '/../src/SubscriberHelper.php';

use SubTrack\Database\ODBCConnection;
use SubTrack\Helpers\SubscriberHelper;


session_start();

// Cookie for last viewed plan filter
$lastPlanFilter = $_COOKIE['subtrack_last_plan'] ?? 'all';
setcookie('subtrack_last_plan', $lastPlanFilter, time() + 86400 * 30); // 30 days

$config = require __DIR__ . '/../src/Config.php';
$db = new ODBCConnection($config['database']);

$errors = [];
$subscriber = null;
$summaryText = '';
$selectedPlan = 'basic';
$email = '';
const MAX_EMAIL_LENGTH = 255;

// Fetch plans from database
$plans = [];
$result = $db->query('SELECT * FROM plans ORDER BY price ASC');
$plans = $db->fetchAll($result);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = SubscriberHelper::normalizeEmail($_POST['email'] ?? '');
    $selectedPlan = $_POST['plan_id'] ?? SubscriberHelper::DEFAULT_PLAN;
    $createdAt = date('Y-m-d H:i:s');

    if (strlen($email) === 0) {
        $errors[] = 'Email is required.';
    } elseif (strlen($email) > MAX_EMAIL_LENGTH) {
        $errors[] = 'Email must be at most ' . MAX_EMAIL_LENGTH . ' characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is not valid.';
    }

    $plan = SubscriberHelper::getPlanById($plans, $selectedPlan);
    if ($plan === null) {
        $errors[] = 'Please choose a valid plan.';
    }

    if (empty($errors)) {
        try {
            // Insert subscriber
            $subscriberId = $db->insert('subscribers', [
                'email' => $email,
                'plan_id' => (int) $plan['id'],
                'status' => 'active',
                'created_at' => $createdAt,
            ]);

            // Log event to file
            $logEntry = sprintf(
                "[%s] New subscriber %d added: %s on plan %s\n",
                date('Y-m-d H:i:s'),
                $subscriberId,
                $email,
                $plan['name']
            );
            file_put_contents(__DIR__ . '/../../logs/events.log', $logEntry, FILE_APPEND);

            $subscriber = [
                'id' => $subscriberId,
                'email' => $email,
                'plan_id' => $selectedPlan,
                'plan_name' => $plan['name'],
                'plan_price' => (float) $plan['price'],
                'status' => 'active',
                'created_at' => $createdAt,
            ];

            $summaryText = SubscriberHelper::createSubscriberSummary($subscriber);

            // Check if this is an AJAX request
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

            if ($isAjax) {
                // Return JSON response
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'subscriber' => $subscriber,
                    'message' => $summaryText
                ]);
                exit;
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();

            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'errors' => $errors
                ]);
                exit;
            }
        }
    } elseif (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX error response
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'errors' => $errors
        ]);
        exit;
    }
}

$activePlans = SubscriberHelper::filterActivePlans($plans);
$planNames = SubscriberHelper::getPlanNames($activePlans);
$planCount = count($activePlans);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Subscriber - SubTrack</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 760px; margin: 2rem auto; padding: 1rem; }
        label { display: block; margin: 0.75rem 0 0.25rem; }
        input[type="email"] { width: 100%; padding: 0.5rem; }
        button { padding: 0.75rem 1.25rem; margin-top: 1rem; }
        .error { color: #b00020; }
        .success { border: 1px solid #007acc; background: #eef6ff; padding: 1rem; margin: 1rem 0; }
    </style>
</head>
<body>
    <h1>SubTrack — Add Subscriber</h1>

    <?php if (!empty($errors)): ?>
        <section class="error">
            <h2>Form validation errors</h2>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <form method="post" action="add_subscriber.php">
        <label for="email">Subscriber Email</label>
        <input id="email" type="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>

        <fieldset>
            <legend>Choose a plan</legend>
            <?php echo SubscriberHelper::buildPlanOptions($plans, $selectedPlan); ?>
        </fieldset>

        <button type="submit">Create Subscriber</button>
    </form>

    <?php if ($subscriber !== null): ?>
        <section class="success">
            <?php echo nl2br(htmlspecialchars($summaryText, ENT_QUOTES, 'UTF-8')); ?>
            <p><?php printf('Subscriber count: %d active plan(s).', (int) $planCount); ?></p>
            <pre><?php echo htmlspecialchars(<<<TEXT
ID: {$subscriber['id']}
Email: {$subscriber['email']}
Plan: {$subscriber['plan_name']}
Price: {$subscriber['plan_price']}
Status: {$subscriber['status']}
Joined: {$subscriber['created_at']}
TEXT
, ENT_QUOTES, 'UTF-8'); ?></pre>
        </section>
    <?php endif; ?>

    <section>
        <h2>Active Plans</h2>
        <p>There are <?php echo number_format($planCount); ?> active plans.</p>
        <ul>
            <?php foreach ($activePlans as $plan): ?>
                <li><?php echo htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8'); ?> — <?php echo SubscriberHelper::formatCurrency((float)$plan['price']); ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section>
        <h2>Plan Names</h2>
        <p><?php echo implode(', ', array_map('htmlspecialchars', $planNames)); ?></p>
    </section>

    <p><a href="index.php">Back to Home</a></p>
</body>
</html>
