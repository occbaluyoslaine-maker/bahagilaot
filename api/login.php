<?php
declare(strict_types=1);
require __DIR__ . '/_db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'Method not allowed'], 405);
}

$in = json_in();
$username = trim($in['username'] ?? '');
$password = $in['password'] ?? '';

if ($username === '' || $password === '') {
    json_out(['error' => 'Username and password are required'], 400 );
}

$stmt = db()->prepare('SELECT id, full_name, password_hash, role FROM users WHERE username = ?');
$stmt->execute([$username]);
$user = $stmt->fetch();  

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(['error' => 'Wrong username or password'], 401);
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];

json_out(['id' => $user['id'], 'full_name' => $user['full_name'], 'role' => $user['role']]);