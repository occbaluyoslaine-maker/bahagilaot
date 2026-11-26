<?php
declare(strict_types=1);
require_once __DIR__ . '/_db.php';

// Rule: owner_percent must be a number from 0 to 100
function check_percent($value): void
{
    if (!is_numeric($value) || $value < 0 || $value > 100) {
        json_out(['error' => 'owner_percent must be between 0 and 100'], 422);
    }
}

// Rule: an amount must be a number above 0
function check_amount($value): void
{
    if (!is_numeric($value) || $value <= 0) {
        json_out(['error' => 'amount must be above 0'], 422);
    }
}

// Rule: total expenses of a trip cannot be more than its catch value
// ($skip_expense_id is used by PUT so the old amount is not counted twice)
function check_expenses_total(int $trip_id, float $new_amount, int $skip_expense_id = 0): void
{
    $stmt = db()->prepare('SELECT catch_value FROM trip WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    $catch = (float)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE trip_id = ? AND expenses_id <> ?');
    $stmt->execute([$trip_id, $skip_expense_id]);
    $total = (float)$stmt->fetchColumn();

    if ($total + $new_amount > $catch) {
        json_out(['error' => 'Total expenses cannot be more than the catch value'], 409);
    }
}

// Rule: share_parts must be a number above 0
function check_share_parts($value): void
{
    if (!is_numeric($value) || $value <= 0) {
        json_out(['error' => 'share_parts must be above 0'], 422);
    }
}

// Key feature: compute the money split of one trip
function compute_trip(int $trip_id): array
{
    $stmt = db()->prepare('SELECT catch_value, owner_percent FROM trip WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch();

    $stmt = db()->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    $expenses = (float)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COALESCE(SUM(share_parts), 0) FROM crew WHERE trip_id = ?');
    $stmt->execute([$trip_id]);
    $total_parts = (float)$stmt->fetchColumn();

    $catch = (float)$trip['catch_value'];
    $net = $catch - $expenses;
    $owner_amount = $net * (float)$trip['owner_percent'] / 100;
    $crew_pool = $net - $owner_amount;
    $per_part = $total_parts > 0 ? $crew_pool / $total_parts : 0;

    return [
        'catch_value'  => round($catch, 2),
        'expenses'     => round($expenses, 2),
        'net'          => round($net, 2),
        'owner_amount' => round($owner_amount, 2),
        'crew_pool'    => round($crew_pool, 2),
        'total_parts'  => $total_parts,
        'per_part'     => round($per_part, 2),
    ];
}