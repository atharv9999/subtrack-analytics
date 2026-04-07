<?php

/**
 * index.php
 *
 * Simple landing page for Day 2 demonstrating PHP output and arrays.
 */

$pages = [
    ['url' => 'login.php', 'title' => 'Login'],
    ['url' => 'add_subscriber.php', 'title' => 'Add Subscriber'],
    ['url' => 'cancel_subscriber.php', 'title' => 'Cancel Subscriber'],
    ['url' => 'admin.php', 'title' => 'Admin Dashboard'],
];

$welcome = 'Welcome to SubTrack!';
$subtitle = 'A small PHP application built for Day 2 core fundamentals.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SubTrack Landing</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 1rem; }
        nav ul { list-style: none; padding: 0; }
        nav li { margin: 0.5rem 0; }
        a { color: #007acc; text-decoration: none; }
    </style>
</head>
<body>
    <h1><?php echo htmlspecialchars($welcome, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></p>

    <nav>
        <h2>Pages</h2>
        <ul>
            <?php foreach ($pages as $page): ?>
                <li><a href="<?php echo htmlspecialchars($page['url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <section>
        <h2>Learning Concepts</h2>
        <ul>
            <li>PHP variables, strings, and constants</li>
            <li>Arrays, loops, and control structures</li>
            <li>Form handling and basic validation</li>
            <li>Formatting output with echo, printf, and heredoc</li>
        </ul>
    </section>
</body>
</html>
