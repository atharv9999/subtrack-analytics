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
    <title>SubTrack Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem;
            background: #f5f5f5;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }

        .metric-value {
            font-size: 2rem;
            font-weight: bold;
            color: #007acc;
            margin: 0.5rem 0;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .main-content {
            display: grid;
            grid-template-rows: auto auto;
            gap: 2rem;
        }

        .sidebar {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .section {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }

        .section h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 2px solid #007acc;
            padding-bottom: 0.5rem;
        }

        .subscriber-item, .event-item {
            padding: 0.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .subscriber-item:last-child, .event-item:last-child {
            border-bottom: none;
        }

        .plan-badge {
            background: #28a745;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        .event-type {
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .event-type.subscribed { background: #28a745; color: white; }
        .event-type.cancelled { background: #dc3545; color: white; }
        .event-type.upgraded { background: #ffc107; color: black; }
        .event-type.downgraded { background: #6c757d; color: white; }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .chart-container {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .status-connected { color: #28a745; }
        .status-disconnected { color: #ffc107; }
        .status-error { color: #dc3545; }

        .add-subscriber-form {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-group input.error {
            border-color: #dc3545;
        }

        .field-error {
            color: #dc3545;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .btn {
            background: #007acc;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn:hover {
            background: #005a9e;
        }

        .date {
            color: #666;
            font-size: 0.9rem;
        }

        .event-desc {
            flex: 1;
            margin: 0 1rem;
        }

        .event-time {
            color: #666;
            font-size: 0.9rem;
        }

        .message {
            padding: 0.75rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            font-weight: bold;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <h1>SubTrack Dashboard</h1>
        <div>
            <span id="connection-status" class="status-disconnected">WebSocket: connecting...</span>
            <br>
            <a href="logout.php">Logout</a> | <a href="add_subscriber.php">Add Subscriber</a>
        </div>
    </div>

    <div id="metrics-container" class="metrics-grid">
        <!-- Metrics will be loaded here -->
    </div>

    <div class="content-grid">
        <div class="main-content">
            <div class="section">
                <h3>Charts</h3>
                <div id="charts-container" class="charts-grid">
                    <div class="chart-container">
                        <canvas id="bar-chart"></canvas>
                    </div>
                    <div class="chart-container">
                        <canvas id="line-chart"></canvas>
                    </div>
                    <div class="chart-container">
                        <canvas id="pie-chart"></canvas>
                    </div>
                </div>
            </div>

            <div class="section">
                <h3>Add New Subscriber</h3>
                <form id="add-subscriber-form" class="add-subscriber-form" method="post" action="add_subscriber.php">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="plan_id">Subscription Plan</label>
                        <select id="plan_id" name="plan_id" required>
                            <option value="">Select a plan...</option>
                            <!-- Plans will be loaded dynamically -->
                        </select>
                    </div>
                    <button type="submit" class="btn">Add Subscriber</button>
                </form>
            </div>
        </div>

        <div class="sidebar">
            <div class="section">
                <h3>Active Subscribers</h3>
                <ul id="subscribers-list">
                    <!-- Subscribers will be loaded here -->
                </ul>
            </div>

            <div class="section">
                <h3>Recent Events</h3>
                <ul id="events-list">
                    <!-- Events will be loaded here -->
                </ul>
            </div>
        </div>
    </div>

    <!-- Load JavaScript files -->
    <script src="js/charts.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
