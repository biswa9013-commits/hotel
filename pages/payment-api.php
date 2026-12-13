
<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

function paymentResponse($statusCode, array $data)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    paymentResponse(405, ['error' => 'Use POST to request payment actions.']);
}

if (!isset($_SESSION['id']) || !filter_var($_SESSION['id'], FILTER_VALIDATE_INT)) {
    paymentResponse(401, ['error' => 'Please log in to continue.']);
}

$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : '';
if (!isset($_SESSION['razorpay_csrf_token'])
    || !hash_equals($_SESSION['razorpay_csrf_token'], $csrfToken)) {
    paymentResponse(403, ['error' => 'Your session expired. Reload the page and try again.']);
}

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    error_log('Razorpay payment is unavailable because Composer dependencies are not installed.');
    paymentResponse(503, ['error' => 'Online payment is unavailable. Please contact the restaurant.']);
}
require_once $autoloadPath;

$credentialFile = dirname(__DIR__, 3)
    . DIRECTORY_SEPARATOR . 'etc'
    . DIRECTORY_SEPARATOR . 'hotel-razorpay.php';
$localCredentials = [];
if (is_file($credentialFile)) {
    $loadedCredentials = require $credentialFile;
    if (!is_array($loadedCredentials)) {
        error_log('Razorpay credentials file must return an array.');
        paymentResponse(503, ['error' => 'Online payment credentials are invalid. Please contact the restaurant.']);
    }
    $localCredentials = $loadedCredentials;
}

$environmentKeyId = getenv('RAZORPAY_KEY_ID');
$environmentKeySecret = getenv('RAZORPAY_KEY_SECRET');
$keyId = is_string($environmentKeyId) && $environmentKeyId !== ''
    ? $environmentKeyId
    : (isset($localCredentials['key_id']) && is_string($localCredentials['key_id'])
        ? trim($localCredentials['key_id'])
        : '');
$keySecret = is_string($environmentKeySecret) && $environmentKeySecret !== ''
    ? $environmentKeySecret
    : (isset($localCredentials['key_secret']) && is_string($localCredentials['key_secret'])
        ? trim($localCredentials['key_secret'])
        : '');
if ($keyId === '' || $keySecret === '') {
    error_log('Razorpay payment is unavailable because its server credentials are empty.');
    paymentResponse(503, ['error' => 'Add your Razorpay Key ID and Key Secret to the local credentials file, then retry.']);
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$orderId = isset($_POST['order_id']) ? filter_var($_POST['order_id'], FILTER_VALIDATE_INT) : false;
if ($orderId === false || $orderId < 1) {
    paymentResponse(400, ['error' => 'A valid order is required.']);
}

$api = new \Razorpay\Api\Api($keyId, $keySecret);
$userId = (int) $_SESSION['id'];
include '../includes/db.php';

try {
    $orderStatement = mysqli_prepare(
        $conn,
        'SELECT id, total_price FROM orders WHERE id = ? AND user_id = ?'
    );
    mysqli_stmt_bind_param($orderStatement, 'ii', $orderId, $userId);
    mysqli_stmt_execute($orderStatement);
    $orderResult = mysqli_stmt_get_result($orderStatement);
    $order = mysqli_fetch_assoc($orderResult);
    mysqli_stmt_close($orderStatement);

    if ($order === null) {
        paymentResponse(404, ['error' => 'Order not found.']);
    }

    if ($action === 'create') {
        $amountPaise = (int) round((float) $order['total_price'] * 100);
        if ($amountPaise < 100) {
            paymentResponse(400, ['error' => 'The order total is not valid for payment.']);
        }

        $paymentStatement = mysqli_prepare(
            $conn,
            'SELECT razorpay_order_id, amount_paise, status
             FROM order_payments WHERE order_id = ? AND user_id = ?'
        );
        mysqli_stmt_bind_param($paymentStatement, 'ii', $orderId, $userId);
        mysqli_stmt_execute($paymentStatement);
        $paymentResult = mysqli_stmt_get_result($paymentStatement);
        $payment = mysqli_fetch_assoc($paymentResult);
        mysqli_stmt_close($paymentStatement);

        if ($payment !== null && $payment['status'] === 'paid') {
            paymentResponse(409, ['error' => 'This order has already been paid.']);
        }

        if ($payment !== null && (int) $payment['amount_paise'] === $amountPaise
            && is_string($payment['razorpay_order_id']) && $payment['razorpay_order_id'] !== '') {
            paymentResponse(200, [
                'key' => $keyId,
                'razorpay_order_id' => $payment['razorpay_order_id'],
                'amount' => $amountPaise,
                'currency' => 'INR',
            ]);
        }

        $gatewayOrder = $api->order->create([
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => 'hotel-' . $orderId . '-' . bin2hex(random_bytes(5)),
            'notes' => ['local_order_id' => (string) $orderId],
        ]);

        if (!isset($gatewayOrder['id']) || !is_string($gatewayOrder['id'])
            || !isset($gatewayOrder['amount']) || (int) $gatewayOrder['amount'] !== $amountPaise
            || !isset($gatewayOrder['currency']) || $gatewayOrder['currency'] !== 'INR') {
            throw new RuntimeException('Razorpay returned an invalid order.');
        }

        $gatewayOrderId = $gatewayOrder['id'];
        if ($payment === null) {
            $savePayment = mysqli_prepare(
                $conn,
                "INSERT INTO order_payments
                    (order_id, user_id, razorpay_order_id, amount_paise, currency, status)
                 VALUES (?, ?, ?, ?, 'INR', 'pending')"
            );
            mysqli_stmt_bind_param($savePayment, 'iisi', $orderId, $userId, $gatewayOrderId, $amountPaise);
        } else {
            $savePayment = mysqli_prepare(
                $conn,
                "UPDATE order_payments
                 SET razorpay_order_id = ?, amount_paise = ?, currency = 'INR', status = 'pending'
                 WHERE order_id = ? AND user_id = ? AND status <> 'paid'"
            );
            mysqli_stmt_bind_param($savePayment, 'siii', $gatewayOrderId, $amountPaise, $orderId, $userId);
        }
        mysqli_stmt_execute($savePayment);
        mysqli_stmt_close($savePayment);

        paymentResponse(200, [
            'key' => $keyId,
            'razorpay_order_id' => $gatewayOrderId,
            'amount' => $amountPaise,
            'currency' => 'INR',
        ]);
    }

    if ($action === 'verify') {
        $gatewayOrderId = isset($_POST['razorpay_order_id']) && is_string($_POST['razorpay_order_id'])
            ? $_POST['razorpay_order_id']
            : '';
        $gatewayPaymentId = isset($_POST['razorpay_payment_id']) && is_string($_POST['razorpay_payment_id'])
            ? $_POST['razorpay_payment_id']
            : '';
        $signature = isset($_POST['razorpay_signature']) && is_string($_POST['razorpay_signature'])
            ? $_POST['razorpay_signature']
            : '';

        if (!preg_match('/^order_[A-Za-z0-9]+$/', $gatewayOrderId)
            || !preg_match('/^pay_[A-Za-z0-9]+$/', $gatewayPaymentId)
            || !preg_match('/^[a-f0-9]{64}$/i', $signature)) {
            paymentResponse(400, ['error' => 'The payment response is invalid.']);
        }

        $paymentStatement = mysqli_prepare(
            $conn,
            'SELECT razorpay_order_id, amount_paise, status
             FROM order_payments WHERE order_id = ? AND user_id = ?'
        );
        mysqli_stmt_bind_param($paymentStatement, 'ii', $orderId, $userId);
        mysqli_stmt_execute($paymentStatement);
        $paymentResult = mysqli_stmt_get_result($paymentStatement);
        $payment = mysqli_fetch_assoc($paymentResult);
        mysqli_stmt_close($paymentStatement);

        if ($payment === null || !is_string($payment['razorpay_order_id'])
            || !hash_equals($payment['razorpay_order_id'], $gatewayOrderId)) {
            paymentResponse(400, ['error' => 'The payment does not match this order.']);
        }

        if ($payment['status'] === 'paid') {
            paymentResponse(200, ['status' => 'paid']);
        }

        try {
            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $gatewayOrderId,
                'razorpay_payment_id' => $gatewayPaymentId,
                'razorpay_signature' => $signature,
            ]);
        } catch (\Razorpay\Api\Errors\SignatureVerificationError $exception) {
            paymentResponse(400, ['error' => 'Payment verification failed. Please try again.']);
        }

        $gatewayPayment = $api->payment->fetch($gatewayPaymentId);
        $amountPaise = (int) $payment['amount_paise'];

        if (!isset($gatewayPayment['order_id']) || $gatewayPayment['order_id'] !== $gatewayOrderId
            || !isset($gatewayPayment['amount']) || (int) $gatewayPayment['amount'] !== $amountPaise
            || !isset($gatewayPayment['currency']) || $gatewayPayment['currency'] !== 'INR') {
            paymentResponse(400, ['error' => 'The payment details do not match this order.']);
        }

        if (isset($gatewayPayment['status']) && $gatewayPayment['status'] === 'authorized') {
            $gatewayPayment = $api->payment->fetch($gatewayPaymentId)->capture([
                'amount' => $amountPaise,
                'currency' => 'INR',
            ]);
        }

        if (!isset($gatewayPayment['status']) || $gatewayPayment['status'] !== 'captured') {
            paymentResponse(409, ['error' => 'Payment has not been captured. You can try Pay Now again.']);
        }

        $markPaid = mysqli_prepare(
            $conn,
            "UPDATE order_payments SET razorpay_payment_id = ?, status = 'paid'
             WHERE order_id = ? AND user_id = ? AND razorpay_order_id = ? AND status <> 'paid'"
        );
        mysqli_stmt_bind_param($markPaid, 'siis', $gatewayPaymentId, $orderId, $userId, $gatewayOrderId);
        mysqli_stmt_execute($markPaid);
        mysqli_stmt_close($markPaid);

        paymentResponse(200, ['status' => 'paid']);
    }

    paymentResponse(400, ['error' => 'Unknown payment action.']);
} catch (mysqli_sql_exception $exception) {
    error_log('Payment database operation failed: ' . $exception->getMessage());
    paymentResponse(500, ['error' => 'Payment could not be processed. Please try again.']);
} catch (\Razorpay\Api\Errors\Error $exception) {
    error_log('Razorpay SDK request failed: ' . $exception->getMessage());
    paymentResponse(502, ['error' => 'Razorpay could not process the payment. Please try again.']);
} catch (\WpOrg\Requests\Exception $exception) {
    error_log('Razorpay SDK network request failed: ' . $exception->getMessage());
    paymentResponse(502, ['error' => 'Razorpay could not be reached. Please try again.']);
} catch (RuntimeException $exception) {
    error_log('Razorpay payment processing failed: ' . $exception->getMessage());
    paymentResponse(502, ['error' => 'The payment could not be processed. Please try again.']);
}
