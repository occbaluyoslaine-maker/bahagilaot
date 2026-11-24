<?php
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_auth.php';

$user = require_login();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if ($user['role'] === 'owner') {
            // owner sees all of HIS trips
            $stmt = db()->prepare('SELECT * FROM trip WHERE owner_id = ?');
            $stmt->execute($user['id']);
        } else {
            // crew sees only the trips he joined (rule 3)
            $stmt = db()->prepare('SELECT trip.* FROM trip JOIN crew ON crew.trip_id = trip.trip_id WHERE crew.crew_id = ?');
            $stmt->execute([$user['id']]);
        }
        json_out($stmt->fetchAll());
        break;

    default:
        json_out(['error' => 'Method not allowed'], 405);
}