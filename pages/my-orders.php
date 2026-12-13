<?php
session_start();

if (!isset($_SESSION['id']) || !filter_var($_SESSION['id'], FILTER_VALIDATE_INT)) {
    header('Location: /hotel/index.php?auth=required&next=' . rawurlencode('/hotel/pages/my-orders.php'));
    exit;
}

include '../includes/db.php';
$userId = (int) $_SESSION['id'];
$orders = [];
$ordersError = '';

if (empty($_SESSION['razorpay_csrf_token'])) {
    $_SESSION['razorpay_csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT o.id, o.name, o.email, o.phone, o.location, o.item_name, o.quantity,
                o.unit_price, o.total_price, o.status, o.created_at,
                COALESCE(p.status, 'unpaid') AS payment_status
         FROM orders o
         LEFT JOIN order_payments p ON p.order_id = o.id AND p.user_id = o.user_id
         WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($order = mysqli_fetch_assoc($result)) {
        $orders[] = $order;
    }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $exception) {
    error_log('Loading customer orders failed: ' . $exception->getMessage());
    $ordersError = 'Your orders could not be loaded. Please try again later.';
}

include '../includes/header.php';
?>
<style>
    .my-orders-page {
        max-width: 1000px;
        margin: 45px auto 60px;
        padding: 0 24px;
    }

    .my-orders-page h1 {
        font: 600 38px 'Playfair Display', Georgia, serif;
        margin-bottom: 22px;
    }

    .order-notice,
    .orders-empty,
    .orders-error {
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 18px;
    }

    .order-notice {
        border-left: 4px solid #47734d;
    }

    .orders-error {
        border-left: 4px solid #a94b27;
    }

    .order-record {
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 18px;
    }

    .order-record h2 {
        font: 600 22px 'Playfair Display', Georgia, serif;
        margin-bottom: 12px;
    }

    .order-record dl {
        display: grid;
        grid-template-columns: 160px 1fr;
        gap: 8px 15px;
        margin: 0;
    }

    .order-record dt {
        font-weight: 700;
    }

    .order-record dd {
        margin: 0;
        color: #665c50;
        overflow-wrap: anywhere;
    }

    .pay-now-button {
        margin-top: 18px;
        border: 0;
        border-radius: 24px;
        padding: 11px 20px;
        background: #203a2b;
        color: white;
        font-weight: 700;
        cursor: pointer;
    }

    .pay-now-button:hover {
        background: #a94b27;
    }

    .pay-now-button:disabled {
        cursor: wait;
        opacity: .7;
    }

    .payment-message {
        color: #a94b27;
        margin-top: 10px;
    }

    @media(max-width:550px) {
        .order-record dl {
            grid-template-columns: 1fr;
            gap: 3px;
        }

        .order-record dd {
            margin-bottom: 8px;
        }
    }
</style>

<main class="my-orders-page">
    <h1>My Orders</h1>

    <?php if (isset($_GET['placed'])): ?>
        <div class="order-notice">Your order has been placed. Use Pay Now below to complete payment.</div>
    <?php endif; ?>

    <?php if ($ordersError !== ''): ?>
        <div class="orders-error"><?php echo htmlspecialchars($ordersError, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php elseif (count($orders) === 0): ?>
        <div class="orders-empty">You have not placed any orders yet.</div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <article class="order-record">
                <h2>Order #<?php echo (int) $order['id']; ?> · <?php echo htmlspecialchars($order['item_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <dl>
                    <dt>Quantity</dt>
                    <dd><?php echo (int) $order['quantity']; ?></dd>
                    <dt>Price per item</dt>
                    <dd>₹<?php echo number_format((float) $order['unit_price'], 2); ?></dd>
                    <dt>Total</dt>
                    <dd>₹<?php echo number_format((float) $order['total_price'], 2); ?></dd>
                    <dt>Payment</dt>
                    <dd><?php echo htmlspecialchars(ucfirst($order['payment_status']), ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt>Status</dt>
                    <dd><?php echo htmlspecialchars(isset($order['status']) ? $order['status'] : 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt>Name</dt>
                    <dd><?php echo htmlspecialchars($order['name'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt>Email</dt>
                    <dd><?php echo htmlspecialchars($order['email'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt>Phone</dt>
                    <dd><?php echo htmlspecialchars($order['phone'], ENT_QUOTES, 'UTF-8'); ?></dd>
                    <dt>Delivery location</dt>
                    <dd><?php echo nl2br(htmlspecialchars($order['location'], ENT_QUOTES, 'UTF-8')); ?></dd>
                    <dt>Placed</dt>
                    <dd><?php echo htmlspecialchars(isset($order['created_at']) ? $order['created_at'] : 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></dd>
                </dl>
                <?php if ($order['payment_status'] !== 'paid'): ?>
                    <button class="pay-now-button" type="button"
                        data-order-id="<?php echo (int) $order['id']; ?>">Pay Now</button>
                    <p class="payment-message" role="status" aria-live="polite"></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php if (count($orders) > 0 && $ordersError === ''): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        (function () {
            var csrfToken = <?php
                echo json_encode(
                    $_SESSION['razorpay_csrf_token'],
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                );
            ?>;

            function sendPaymentRequest(data) {
                var payload = new URLSearchParams(data);
                payload.append('csrf_token', csrfToken);

                return fetch('/hotel/pages/payment-api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                    body: payload.toString()
                }).then(function (response) {
                    return response.json().then(function (result) {
                        if (!response.ok) {
                            throw new Error(result.error || 'Payment could not be processed.');
                        }
                        return result;
                    });
                });
            }

            document.querySelectorAll('.pay-now-button').forEach(function (button) {
                button.addEventListener('click', function () {
                    var message = button.parentNode.querySelector('.payment-message');
                    var originalLabel = button.textContent;
                    button.disabled = true;
                    button.textContent = 'Opening payment...';
                    message.textContent = '';

                    sendPaymentRequest({
                        action: 'create',
                        order_id: button.getAttribute('data-order-id')
                    }).then(function (paymentOrder) {
                        if (typeof window.Razorpay !== 'function') {
                            throw new Error('Razorpay Checkout could not be loaded. Please try again.');
                        }

                        var checkout = new window.Razorpay({
                            key: paymentOrder.key,
                            amount: paymentOrder.amount,
                            currency: paymentOrder.currency,
                            name: 'Saffron & Sage',
                            description: 'Restaurant order',
                            order_id: paymentOrder.razorpay_order_id,
                            handler: function (paymentResponse) {
                                sendPaymentRequest({
                                    action: 'verify',
                                    order_id: button.getAttribute('data-order-id'),
                                    razorpay_order_id: paymentResponse.razorpay_order_id,
                                    razorpay_payment_id: paymentResponse.razorpay_payment_id,
                                    razorpay_signature: paymentResponse.razorpay_signature
                                }).then(function () {
                                    message.textContent = 'Payment received. Refreshing your orders...';
                                    window.location.reload();
                                }).catch(function (error) {
                                    message.textContent = error.message;
                                    button.disabled = false;
                                    button.textContent = originalLabel;
                                });
                            },
                            modal: {
                                ondismiss: function () {
                                    button.disabled = false;
                                    button.textContent = originalLabel;
                                }
                            }
                        });

                        checkout.on('payment.failed', function (paymentFailure) {
                            message.textContent = paymentFailure.error.description
                                || 'Payment was not completed. You can try again.';
                            button.disabled = false;
                            button.textContent = originalLabel;
                        });
                        checkout.open();
                        button.textContent = 'Complete payment...';
                    }).catch(function (error) {
                        message.textContent = error.message;
                        button.disabled = false;
                        button.textContent = originalLabel;
                    });
                });
            });
        })();
    </script>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
