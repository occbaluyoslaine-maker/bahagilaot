<?php
declare(strict_types=1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$user = require_login();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if ($user['role'] === 'owner') {
            // owner sees all of HIS trips
            $stmt = db()->prepare('SELECT * FROM trip WHERE owner_id = ?');
            $stmt->execute([$user['id']]);
        } else {
            // crew sees only the trips he joined (rule 3)
            $stmt = db()->prepare('SELECT trip.* FROM trip JOIN crew ON crew.trip_id = trip.trip_id WHERE crew.crew_id = ?');
            $stmt->execute([$user['id']]);
        }
        json_out($stmt->fetchAll());
        break;

        case 'POST':
        $owner = require_role('owner');
        $in = json_in();
        $trip_date = $in['trip_date'] ?? '';
        $catch_value = $in['catch_value'] ?? '';
        $owner_percent = $in['owner_percent'] ?? 50;
        $description = $in['description'] ?? '';

        if ($trip_date === '' || !is_numeric($catch_value) || $catch_value <= 0) {
            json_out(['error' => 'trip_date and a catch_value above 0 are required'], 422);
        } 
        
        check_percent($owner_percent);

        $stmt = db()->prepare('INSERT INTO trip (trip_date, catch_value, owner_percent, owner_id, description) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$trip_date, $catch_value, $owner_percent, $owner['id'], $description]);

        json_out(['trip_id' => (int)db()->lastInsertId()], 201);
        break;

        case 'PUT':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Trip id is required, like trip.php?id=1'], 400);
        }

        // the trip must exist AND belong to this owner
        $stmt = db()->prepare('SELECT * FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        $trip = $stmt->fetch();
        if (!$trip) {
            json_out(['error' => 'Trip not found'], 404);
        }

        $in = json_in();
        $trip_date = $in['trip_date'] ?? $trip['trip_date'];
        $catch_value = $in['catch_value'] ?? $trip['catch_value'];
        $owner_percent = $in['owner_percent'] ?? $trip['owner_percent'];
        $description = $in['description'] ?? $trip['description'];

        if ($trip_date === '' || !is_numeric($catch_value) || $catch_value <= 0) {
            json_out(['error' => 'trip_date and a catch_value above 0 are required'], 422);
        }
        check_percent($owner_percent);

        $stmt = db()->prepare('UPDATE trip SET trip_date = ?, catch_value = ?, owner_percent = ?, description = ? WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$trip_date, $catch_value, $owner_percent, $description, $id, $owner['id']]);

        json_out(['message' => 'Trip updated']);
        break;

        case 'DELETE':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Trip id is required, like trip.php?id=1'], 400);
        }

        $stmt = db()->prepare('SELECT trip_id FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Trip not found'], 404);
        }

        // ON DELETE CASCADE also removes its expenses and crew rows
        $stmt = db()->prepare('DELETE FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$id, $owner['id']]);

        json_out(['message' => 'Trip deleted']);
        break;

        

        

    default:
        json_out(['error' => 'Method not allowed'], 405);
}