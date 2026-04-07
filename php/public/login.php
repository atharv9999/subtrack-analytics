<?php

/**
 * login.php
 *
 * Day 2 core PHP example: login page with variables, constants,
 * string handling, arrays, control structures, and form submission.
 */

define('SESSION_NAME', 'subtrack_user_session');
session_start();

$validUsers = [
    'admin' => 'secret123',
    'editor' => 'editme',
    'guest' => 'guest123',
];

$loginMessage = '';
$username = '';
$role = 'Guest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $normalizedUsername = strtolower($username);

    if (strlen($username) === 0) {
        $loginMessage = 'Please enter your username.';
    } elseif (!array_key_exists($normalizedUsername, $validUsers)) {
        $loginMessage = 'Unknown user. Try admin, editor, or guest.';
    } elseif ($validUsers[$normalizedUsername] !== $password) {
        $loginMessage = 'Invalid password. Please try again.';
    } else {
        $_SESSION[SESSION_NAME] = $normalizedUsername;

        switch ($normalizedUsername) {
            case 'admin':
                $role = 'Administrator';
                break;
            case 'editor':
                $role = 'Content Editor';
                break;
            default:
                $role = 'Viewer';
                break;
        }

        $loginMessage = sprintf(
            'Welcome, %s! You are signed in as %s.',
            htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
            $role
        );
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SubTrack Login</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 720px; margin: 2rem auto; padding: 1rem; }
        input[type="text"], input[type="password"] { width: 100%; padding: 0.5rem; margin: 0.5rem 0; }
        button { padding: 0.75rem 1.5rem; }
        .message { margin: 1rem 0; padding: 0.75rem; background: #f4f4f4; border-left: 4px solid #007acc; }
    </style>
</head>
<body>
    <h1>SubTrack Login</h1>

    <div class="message">
        <?php echo $loginMessage ?: 'Enter your credentials to continue.'; ?>
    </div>

    <form method="post" action="login.php">
        <label>
            Username<br>
            <input type="text" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
        </label>

        <label>
            Password<br>
            <input type="password" name="password">
        </label>

        <button type="submit">Sign In</button>
    </form>

    <?php if (isset($_SESSION[SESSION_NAME])): ?>
        <section>
            <h2>Session Data</h2>
            <p>Session constant: <strong><?php echo SESSION_NAME; ?></strong></p>
            <p>Logged in user: <strong><?php echo htmlspecialchars($_SESSION[SESSION_NAME], ENT_QUOTES, 'UTF-8'); ?></strong></p>
            <p><a href="logout.php">Logout</a> | <a href="admin.php">Admin</a></p>
        </section>
    <?php endif; ?>

    <section>
        <h2>Available Users</h2>
        <p><?php echo implode(', ', array_map('htmlspecialchars', array_keys($validUsers))); ?></p>
    </section>
</body>
</html>
