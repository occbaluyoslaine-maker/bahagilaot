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
            json_out(['error' => 'trip_id is required, like crew.php?trip_id=1'], 400);
        }

        if ($user['role'] === 'owner') {
            // owner: the trip must be HIS, then he sees every share on it
            $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
            if (!$stmt->fetch()) {
                json_out(['error' => 'Forbidden'], 403);
            }

            $stmt = db()->prepare('SELECT crew.*, users.full_name FROM crew JOIN users ON users.id = crew.crew_id WHERE crew.trip_id = ?');
            $stmt->execute([$trip_id]);
        } else {
            // crew: he sees ONLY his own share on this trip (rule 3)
            $stmt = db()->prepare('SELECT crew.*, users.full_name FROM crew JOIN users ON users.id = crew.crew_id WHERE crew.trip_id = ? AND crew.crew_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
        }
        json_out($stmt->fetchAll());
        break;

    default:
        json_out(['error' => 'Method not allowed'], 405);
}