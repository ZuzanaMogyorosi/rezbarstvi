<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json');
echo json_encode(['csrf' => csrf_token()]);
