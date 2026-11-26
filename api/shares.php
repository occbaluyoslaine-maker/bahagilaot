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
            json_out(['error' => 'trip_id is required, like shares.php?trip_id=1'], 400);
        }

        if ($user['role'] === 'owner') {
            // owner: the trip must be HIS, then he sees every share
            $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
            $sql = 'SELECT crew.id, users.full_name, crew.role, crew.share_parts FROM crew JOIN users ON users.id = crew.crew_id WHERE crew.trip_id = ?';
            $params = [$trip_id];
        } else {
            // crew: he must have joined, and sees ONLY his own share (rule 3)
            $stmt = db()->prepare('SELECT 1 FROM crew WHERE trip_id = ? AND crew_id = ?');
            $stmt->execute([$trip_id, $user['id']]);
            $sql = 'SELECT crew.id, users.full_name, crew.role, crew.share_parts FROM crew JOIN users ON users.id = crew.crew_id WHERE crew.trip_id = ? AND crew.crew_id = ?';
            $params = [$trip_id, $user['id']];
        }
        if (!$stmt->fetch()) {
            json_out(['error' => 'Forbidden'], 403);
        }

        $summary = compute_trip($trip_id);

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $shares = $stmt->fetchAll();
        foreach ($shares as &$s) {
            $s['share_amount'] = round((float)$s['share_parts'] * $summary['per_part'], 2);
        }
        unset($s);

        json_out(['summary' => $summary, 'shares' => $shares]);
        break;

    case 'POST':
        // owner saves the computed amounts into crew.share_amount
        $owner = require_role('owner');
        $in = json_in();
        $trip_id = (int)($in['trip_id'] ?? 0);
        if ($trip_id <= 0) {
            json_out(['error' => 'trip_id is required'], 400);
        }

        $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$trip_id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Trip not found'], 404);
        }

        $summary = compute_trip($trip_id);
        if ($summary['total_parts'] <= 0) {
            json_out(['error' => 'Add crew members to this trip first'], 409);
        }

        $stmt = db()->prepare('UPDATE crew SET share_amount = ROUND(share_parts * ?, 2) WHERE trip_id = ?');
        $stmt->execute([$summary['per_part'], $trip_id]);

        json_out(['message' => 'Shares computed and saved', 'summary' => $summary]);
        break;

    default:
        json_out(['error' => 'Method not allowed'], 405);
}