<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /hotel/index.php?login=1');
    exit;
}

$pending = isset($_SESSION['pending_login']) && is_array($_SESSION['pending_login'])
    ? $_SESSION['pending_login']
    : null;
$next = is_array($pending) && isset($pending['next']) && is_string($pending['next'])
    ? $pending['next']
    : '/hotel/index.php';

if (!is_array($pending)) {
    header('Location: /hotel/index.php?login=1&login_error=1');
    exit;
}

$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!isset($_SESSION['login_csrf_token'])
    || !hash_equals($_SESSION['login_csrf_token'], $csrfToken)) {
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?login=1&login_error=1');
    exit;
}

if (isset($_SESSION['otp_sent_at']) && time() - (int) $_SESSION['otp_sent_at'] < 60) {
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?login=1&otp_error=wait&next=' . rawurlencode($next));
    exit;
}

if (!isset($pending['user_id'], $pending['next'])) {
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?login=1&login_error=1');
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
$userId = (int) $pending['user_id'];
$stmt = mysqli_prepare($conn, 'SELECT user_name, email FROM register WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?login=1&login_error=1');
    exit;
}

$name = $user['user_name'];
$email = $user['email'];

$smtpUsername = 'biswa9013@gmail.com';
$smtpPassword = 'rynt dajo ocvq lxni';
$fromName = 'Saffron & Sage';
if ($smtpUsername === '' || $smtpPassword === '') {
    error_log('Sending OTP failed: SMTP username or app password is not configured.');
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?' . $page . '&otp_error=mail_config&next=' . rawurlencode($next));
    exit;
}

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    error_log('Sending OTP failed: Composer dependencies are not installed.');
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?' . $page . '&otp_error=send&next=' . rawurlencode($next));
    exit;
}
require_once $autoloadPath;

$otp = (string) random_int(100000, 999999);
$mail = new PHPMailer\PHPMailer\PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUsername;
    $mail->Password = $smtpPassword;
    $mail->Port = 587;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($smtpUsername, $fromName);
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Your Saffron & Sage login code';
    $mail->Body = '<p>Your six-digit verification code is:</p><h2>' .
        htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') .
        '</h2><p>This code expires in five minutes.</p>';
    $mail->AltBody = 'Your verification code is ' . $otp . '. It expires in five minutes.';
    $mail->send();
} catch (PHPMailer\PHPMailer\Exception $exception) {
    error_log('Sending OTP failed: ' . $mail->ErrorInfo);
    unset($_SESSION['pending_login']);
    header('Location: /hotel/index.php?' . $page . '&otp_error=send&next=' . rawurlencode($next));
    exit;
}

$challenge = [
    'type' => 'login',
    'otp_hash' => hash('sha256', $otp),
    'expires_at' => time() + 300,
    'attempts' => 0,
    'next' => $next,
];

$challenge['user_id'] = (int) $pending['user_id'];
unset($_SESSION['pending_login']);

$_SESSION['pending_otp'] = $challenge;
$_SESSION['otp_sent_at'] = time();

header('Location: /hotel/index.php?login=1&otp_sent=1&next=' . rawurlencode($next));
exit;
