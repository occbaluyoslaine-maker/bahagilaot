<?php

declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$user = require_login();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $trip_id = (int)($_GET['trip_id'] ?? 0);
        if ($trip_id <= 0) {
            json_out(['error' => 'trip_id is required, like expenses.php?trip_id=1'], 400);
        }

        if ($user['role'] === 'owner') {
            // owner: the trip must be one of HIS trips
            $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
        } else {
            // crew: he must have joined this trip (rule 3)
            $stmt = db()->prepare('SELECT 1 FROM crew WHERE trip_id = ? AND crew_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
        }
        if (!$stmt->fetch()) {
            json_out(['error' => 'Forbidden'], 403);
        }

        $stmt = db()->prepare('SELECT * FROM expenses WHERE trip_id = ?');
        $stmt->execute([$trip_id]);
        json_out($stmt->fetchAll());
        break;

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
