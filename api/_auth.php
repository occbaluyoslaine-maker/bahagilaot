<?php
declare(strict_types=1);
require_once __DIR__ . '/_db.php';

function require_login(): array {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (!isset($_SESSION['user_id'])) {
        json_out(['error' => 'Not logged in'], 401);
    }
    return ['id' => $_SESSION['user_id'], 'role' => $_SESSION['role']];
}

function require_role(string $role): array {
    $user = require_login();
    if ($user['role'] !== $role) {
        json_out(['error' => 'Forbidden'], 403);
    }
    return $user;
}