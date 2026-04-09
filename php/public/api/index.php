<?php

declare(strict_types=1);

$composerAutoload = __DIR__ . '/../../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'SubTrack\\';
        $baseDir = __DIR__ . '/../../src/';

        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

use SubTrack\Api\SubscriberController;
use SubTrack\Api\MetricsController;
use SubTrack\Api\PlanController;
use SubTrack\Api\EventController;
use SubTrack\Database\ODBCConnection;

$config = require __DIR__ . '/../../src/Config.php';
$db = new ODBCConnection($config['database']);

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = substr((string) $uri, strlen('/api'));
$path = trim($path, '/');
$segments = $path === '' ? [] : explode('/', $path);
$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;

try {
    switch ($resource) {
        case 'subscribers':
            $controller = new SubscriberController($db);
            if ($method === 'GET' && $id === null) {
                sendJson($controller->index());
            }
            if ($method === 'POST' && $id === null) {
                sendJson($controller->store(getJsonBody()), 201);
            }
            if ($method === 'PATCH' && $id !== null) {
                sendJson($controller->update($id, getJsonBody()));
            }
            break;

        case 'metrics':
            if ($method === 'GET') {
                $controller = new MetricsController($db);
                if ($id === 'history') {
                    sendJson($controller->history());
                } else {
                    sendJson($controller->index());
                }
            }
            break;

        case 'plans':
            if ($method === 'GET') {
                $controller = new PlanController($db);
                if ($id === 'breakdown') {
                    sendJson($controller->breakdown());
                } else {
                    sendJson($controller->index());
                }
            }
            break;

        case 'events':
            if ($method === 'GET') {
                $controller = new EventController($db);
                sendJson($controller->index());
            }
            break;

        default:
            if ($resource === '') {
                sendJson(['message' => 'SubTrack API is running'], 200);
            }
            sendJson(['error' => 'Endpoint not found'], 404);
    }
} catch (Exception $e) {
    sendJson(['error' => $e->getMessage()], 400);
}

function getJsonBody(): array
{
    $body = file_get_contents('php://input');
    if ($body === false || trim($body) === '') {
        return [];
    }

    $data = json_decode($body, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return $data;
    }

    parse_str($body, $parsed);
    return $parsed;
}

function sendJson(array $payload, int $status = 200): void
{
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($status);
    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
}
