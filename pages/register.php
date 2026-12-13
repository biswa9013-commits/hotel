<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /hotel/index.php?register=1');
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
    header('Location: /hotel/index.php?register=1&register_error=1');
    exit;
}

$name = isset($_POST['user_name']) && is_string($_POST['user_name'])
    ? trim($_POST['user_name'])
    : '';
$email = isset($_POST['email']) && is_string($_POST['email'])
    ? trim($_POST['email'])
    : '';
$password = isset($_POST['password']) && is_string($_POST['password'])
    ? $_POST['password']
    : '';

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    header('Location: /hotel/index.php?register=1&register_error=1');
    exit;
}

require_once '../includes/db.php';

$check = mysqli_prepare($conn, 'SELECT id FROM register WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($check, 's', $email);
mysqli_stmt_execute($check);
$result = mysqli_stmt_get_result($check);
$emailExists = mysqli_num_rows($result) > 0;
mysqli_stmt_close($check);

if ($emailExists) {
    header('Location: /hotel/index.php?login=1&existing=1&next=' . rawurlencode($next));
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$role = 'user';
$insert = mysqli_prepare(
    $conn,
    'INSERT INTO register (user_name, email, password, role) VALUES (?, ?, ?, ?)'
);
mysqli_stmt_bind_param($insert, 'ssss', $name, $email, $passwordHash, $role);
mysqli_stmt_execute($insert);
mysqli_stmt_close($insert);

unset($_SESSION['pending_registration'], $_SESSION['pending_otp']);
header('Location: /hotel/index.php?login=1&registered=1&next=' . rawurlencode($next));
exit;
