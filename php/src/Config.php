<?php

/**
 * config.php
 *
 * Database configuration for SubTrack.
 * In production, load from .env file.
 */

return [
    'database' => [
        'host' => getenv('DB_HOST'),
        'port' => getenv('DB_PORT'),
        'database' => getenv('DB_NAME'),
        'user' => getenv('DB_USER'),
        'password' => getenv('DB_PASSWORD'),
    ],
];
