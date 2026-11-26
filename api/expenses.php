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

        case 'POST':
        $owner = require_role('owner');
        $in = json_in();
        $trip_id = (int)($in['trip_id'] ?? 0);
        $type = trim($in['expenses_type'] ?? '');
        $amount = $in['amount'] ?? '';
        $description = $in['description'] ?? '';

        if ($trip_id <= 0 || $type === '') {
            json_out(['error' => 'trip_id and expenses_type are required'], 422);
        }
        check_amount($amount);

        // the trip must be one of HIS trips
        $stmt = db()->prepare('SELECT 1 FROM trip WHERE trip_id = ? AND owner_id = ?');
        $stmt->execute([$trip_id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Trip not found'], 404);
        }

        check_expenses_total($trip_id, (float)$amount);

        $stmt = db()->prepare('INSERT INTO expenses (trip_id, expenses_type, amount, description) VALUES (?, ?, ?, ?)');
        $stmt->execute([$trip_id, $type, $amount, $description]);

        json_out(['expenses_id' => (int)db()->lastInsertId()], 201);
        break;    

        case 'PUT':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Expense id is required, like expenses.php?id=1'], 400);
        }

        // the expense must belong to a trip of this owner
        $stmt = db()->prepare('SELECT expenses.* FROM expenses JOIN trip ON trip.trip_id = expenses.trip_id WHERE expenses.expenses_id = ? AND trip.owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        $expense = $stmt->fetch();
        if (!$expense) {
            json_out(['error' => 'Expense not found'], 404);
        }

        $in = json_in();
        $type = trim($in['expenses_type'] ?? $expense['expenses_type']);
        $amount = $in['amount'] ?? $expense['amount'];
        $description = $in['description'] ?? $expense['description'];

        if ($type === '') {
            json_out(['error' => 'expenses_type cannot be empty'], 422);
        }
        check_amount($amount);
        check_expenses_total((int)$expense['trip_id'], (float)$amount, $id);

        $stmt = db()->prepare('UPDATE expenses SET expenses_type = ?, amount = ?, description = ? WHERE expenses_id = ?');
        $stmt->execute([$type, $amount, $description, $id]);

        json_out(['message' => 'Expense updated']);
        break;

    case 'DELETE':
        $owner = require_role('owner');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            json_out(['error' => 'Expense id is required, like expenses.php?id=1'], 400);
        }

        $stmt = db()->prepare('SELECT expenses.expenses_id FROM expenses JOIN trip ON trip.trip_id = expenses.trip_id WHERE expenses.expenses_id = ? AND trip.owner_id = ?');
        $stmt->execute([$id, $owner['id']]);
        if (!$stmt->fetch()) {
            json_out(['error' => 'Expense not found'], 404);
        }

        $stmt = db()->prepare('DELETE FROM expenses WHERE expenses_id = ?');
        $stmt->execute([$id]);

        json_out(['message' => 'Expense deleted']);
        break;    

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
