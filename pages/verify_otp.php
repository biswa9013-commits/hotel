<?php
session_start();

$challenge = isset($_SESSION['pending_otp']) && is_array($_SESSION['pending_otp'])
    ? $_SESSION['pending_otp']
    : null;
if (!$challenge
    || !isset($challenge['type'], $challenge['otp_hash'], $challenge['expires_at'], $challenge['user_id'])
    || $challenge['type'] !== 'login') {
    header('Location: /hotel/index.php?login=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /hotel/index.php?login=1');
    exit;
}

$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!isset($_SESSION['login_csrf_token'])
    || !hash_equals($_SESSION['login_csrf_token'], $csrfToken)) {
    header('Location: /hotel/index.php?login=1&otp_error=csrf');
    exit;
}

if ((int) $challenge['expires_at'] < time()) {
    unset($_SESSION['pending_otp'], $_SESSION['otp_sent_at']);
    header('Location: /hotel/index.php?login=1&otp_error=expired');
    exit;
}

$code = isset($_POST['otp']) && is_string($_POST['otp']) ? trim($_POST['otp']) : '';
if (!preg_match('/^[0-9]{6}$/', $code)
    || !hash_equals($challenge['otp_hash'], hash('sha256', $code))) {
    $challenge['attempts'] = (int) $challenge['attempts'] + 1;
    if ($challenge['attempts'] >= 5) {
        unset($_SESSION['pending_otp'], $_SESSION['otp_sent_at']);
        header('Location: /hotel/index.php?login=1&otp_error=attempts');
        exit;
    }

    $_SESSION['pending_otp'] = $challenge;
    header('Location: /hotel/index.php?login=1&otp_invalid=1');
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
$userId = (int) $challenge['user_id'];
$stmt = mysqli_prepare(
    $conn,
    'SELECT id, user_name, email, role FROM register WHERE id = ? LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    unset($_SESSION['pending_otp'], $_SESSION['otp_sent_at']);
    header('Location: /hotel/index.php?login=1&login_error=1');
    exit;
}

session_regenerate_id(true);
$_SESSION['id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['user_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$next = isset($challenge['next']) && is_string($challenge['next'])
    ? $challenge['next']
    : '/hotel/index.php';
if ($user['role'] === 'admin' && $next === '/hotel/index.php') {
    $next = '/hotel/pages/admin-dashboard.php';
}
unset($_SESSION['pending_otp'], $_SESSION['otp_sent_at']);
header('Location: ' . $next);
exit;
