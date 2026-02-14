<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'gimnasio_app',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'max_login_attempts' => 3,
        'lockout_minutes' => 15,
        'reset_token_expiry_minutes' => 30,
    ],
    'app' => [
        'base_url' => 'http://localhost:8000',
    ],
];
