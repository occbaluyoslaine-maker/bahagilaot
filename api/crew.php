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

        case 'POST':
        $owner = require_role('owner');
        $in = json_in();
        $trip_id = (int)($in['trip_id'] ?? 0);
        $crew_id = (int)($in['crew_id'] ?? 0);
        $role = trim($in['role'] ?? '');
        $share_parts = $in['share_parts'] ?? '';

        if ($trip_id <= 0 || $crew_id <= 0 || $role === '') {
            json_out(['error' => 'trip_id, crew_id and role are required'], 422);
        }
        check_share_parts($share_parts);

        // the trip must be one of HIS trips
        $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$trip_id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Trip not found'], 404);
        }

        // the person being added must be a crew user
        $stmt = db()->prepare('SELECT 1 FROM users WHERE id = ? AND role = ?');
        $stmt->execute([$crew_id, 'crew']);
        if (!$stmt->fetch()) {
            json_out(['error' => 'crew_id must be a crew member'], 422);
        }

        // no duplicate on the same trip
        $stmt = db()->prepare('SELECT 1 FROM crew WHERE trip_id = ? AND crew_id = ?');
        $stmt->execute([$trip_id, $crew_id]);
        if ($stmt->fetch()) {
            json_out(['error' => 'This crew member is already on this trip'], 409);
        }

        $stmt = db()->prepare('INSERT INTO crew (trip_id, crew_id, role, share_parts) VALUES (?, ?, ?, ?)');
        $stmt->execute([$trip_id, $crew_id, $role, $share_parts]);

        json_out(['id' => (int)db()->lastInsertId()], 201);
        break;    

        case 'PUT':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Crew row id is required, like crew.php?id=1'], 400);
        }

        // the row must belong to a trip of this owner
        $stmt = db()->prepare('SELECT crew.* FROM crew JOIN trip ON trip.trip_id = crew.trip_id WHERE crew.id = ? AND trip.owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            json_out(['error' => 'Crew row not found'], 404);
        }

        $in = json_in();
        $role = trim($in['role'] ?? $row['role']);
        $share_parts = $in['share_parts'] ?? $row['share_parts'];

        if ($role === '') {
            json_out(['error' => 'role cannot be empty'], 422);
        }
        check_share_parts($share_parts);

        $stmt = db()->prepare('UPDATE crew SET role = ?, share_parts = ? WHERE id = ?');
        $stmt->execute([$role, $share_parts, $id]);

        json_out(['message' => 'Crew row updated']);
        break;

    case 'DELETE':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Crew row id is required, like crew.php?id=1'], 400);
        }

        $stmt = db()->prepare('SELECT crew.id FROM crew JOIN trip ON trip.trip_id = crew.trip_id WHERE crew.id = ? AND trip.owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Crew row not found'], 404);
        }

        $stmt = db()->prepare('DELETE FROM crew WHERE id = ?');
        $stmt->execute([$id]);

        json_out(['message' => 'Crew member removed from the trip']);
        break;    

    default:
        json_out(['error' => 'Method not allowed'], 405);
}