<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /hotel/index.php?login=1');
    exit;
}

$next = isset($_POST['next']) && is_string($_POST['next']) ? $_POST['next'] : '';
$allowedPages = [
    '/hotel/pages/about.php',
    '/hotel/pages/contact.php',
    '/hotel/pages/service.php',
    '/hotel/pages/my-orders.php',
];
if (!in_array($next, $allowedPages, true)
    && !preg_match('~^/hotel/pages/order\.php(?:\?item=[a-z0-9-]+)?$~i', $next)) {
    $next = '/hotel/index.php';
}

$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!isset($_SESSION['login_csrf_token'])
    || !hash_equals($_SESSION['login_csrf_token'], $csrfToken)) {
    header('Location: /hotel/index.php?login=1&login_error=1&next=' . rawurlencode($next));
    exit;
}

$email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
require_once '../includes/db.php';

$stmt = mysqli_prepare(
    $conn,
    'SELECT id, user_name, email, password, role FROM register WHERE email = ? LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: /hotel/index.php?login=1&login_error=1&next=' . rawurlencode($next));
    exit;
}

$_SESSION['pending_login'] = [
    'user_id' => (int) $user['id'],
    'next' => $next,
];

require 'send_otp.php';
