<?php
session_start();

function orderJsonResponse($statusCode, array $data)
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

$itemId = isset($_GET['item']) ? $_GET['item'] : '';

if (!isset($_SESSION['id']) || !filter_var($_SESSION['id'], FILTER_VALIDATE_INT)) {
    $next = '/hotel/pages/order.php';
    if ($itemId !== '') {
        $next .= '?item=' . rawurlencode($itemId);
    }

    header('Location: /hotel/index.php?auth=required&next=' . rawurlencode($next));
    exit;
}

include '../includes/db.php';

if (empty($_SESSION['razorpay_csrf_token'])) {
    $_SESSION['razorpay_csrf_token'] = bin2hex(random_bytes(32));
}

$menuItems = [];
$menuError = '';
try {
    $result = mysqli_query(
        $conn,
        'SELECT slug AS id, name, price, image_url AS image, alt_text AS alt
         FROM menu_items
         WHERE is_available = 1 AND (show_on_home = 1 OR show_on_menu = 1)
         ORDER BY menu_items.id'
    );
    while ($menuItem = mysqli_fetch_assoc($result)) {
        $menuItems[] = $menuItem;
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Loading order menu failed: ' . $exception->getMessage());
    $menuError = 'Menu items could not be loaded.';
}

$error = $menuError;
$ajaxStatus = $menuError === '' ? 422 : 500;
$isAjaxSubmission = $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ajax'])
    && $_POST['ajax'] === '1';
$name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$phone = '';
$location = '';
$quantity = 1;

$selectedItem = null;
foreach ($menuItems as $menuItem) {
    if ($menuItem['id'] === $itemId) {
        $selectedItem = $menuItem;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $menuError === '') {
    $csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    if (!hash_equals($_SESSION['razorpay_csrf_token'], $csrfToken)) {
        $error = 'Your form session expired. Reload the page and try again.';
        $ajaxStatus = 403;
    } else {
    $itemId = isset($_POST['item_id']) && is_string($_POST['item_id']) ? $_POST['item_id'] : '';
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : '';
    $location = isset($_POST['location']) && is_string($_POST['location']) ? trim($_POST['location']) : '';
    $quantity = (int) (isset($_POST['quantity']) ? $_POST['quantity'] : 0);

    $selectedItem = null;
    foreach ($menuItems as $menuItem) {
        if ($menuItem['id'] === $itemId) {
            $selectedItem = $menuItem;
            break;
        }
    }

    if ($selectedItem === null) {
        $error = 'Please choose a food item.';
    } elseif ($name === '' || $phone === '' || $location === '') {
        $error = 'Please enter your name, phone and delivery location.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($quantity < 1 || $quantity > 20) {
        $error = 'Quantity must be between 1 and 20.';
    } else {
        $userId = (int) $_SESSION['id'];
        $itemName = $selectedItem['name'];
        $unitPrice = (float) $selectedItem['price'];
        $totalPrice = $unitPrice * $quantity;

        try {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO orders
                    (user_id, name, email, phone, location, item_name, quantity, unit_price, total_price, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', CURRENT_TIMESTAMP)"
            );
            mysqli_stmt_bind_param(
                $stmt,
                'isssssidd',
                $userId,
                $name,
                $email,
                $phone,
                $location,
                $itemName,
                $quantity,
                $unitPrice,
                $totalPrice
            );

            mysqli_stmt_execute($stmt);
            $newOrderId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            if ($newOrderId < 1) {
                throw new RuntimeException('The saved order ID could not be determined.');
            }

            if ($isAjaxSubmission) {
                orderJsonResponse(201, ['order_id' => $newOrderId]);
            }

            header('Location: /hotel/pages/my-orders.php?placed=1&pay=' . $newOrderId);
            exit;
        } catch (mysqli_sql_exception $exception) {
            error_log('Order submission failed: ' . $exception->getMessage());
            $ajaxStatus = 500;
            if ($exception->getCode() === 1062) {
                $error = 'A duplicate order record was detected. Please refresh and try again.';
            } else {
                $error = 'Your order could not be placed. Please try again.';
            }
        } catch (RuntimeException $exception) {
            error_log('Order submission failed: ' . $exception->getMessage());
            $ajaxStatus = 500;
            $error = 'Your order could not be placed. Please try again.';
        }
    }
    }
}

if ($isAjaxSubmission && $error !== '') {
    orderJsonResponse($ajaxStatus, ['error' => $error]);
}

include '../includes/header.php';
?>
<style>
    .order-page {
        max-width: 900px;
        margin: 45px auto 60px;
        padding: 0 24px;
    }

    .order-page h1 {
        font: 600 38px 'Playfair Display', Georgia, serif;
        margin-bottom: 8px;
    }

    .order-intro {
        color: #665c50;
        margin-bottom: 24px;
    }

    .order-card {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 28px;
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 12px;
        padding: 24px;
    }

    .order-item-image {
        width: 100%;
        height: 100%;
        min-height: 300px;
        object-fit: cover;
        border-radius: 9px;
    }

    .order-fields label {
        display: block;
        margin: 0 0 6px;
        font-weight: 600;
        font-size: 13px;
    }

    .order-fields input,
    .order-fields select,
    .order-fields textarea {
        width: 100%;
        border: 1px solid #d9cdbd;
        border-radius: 7px;
        padding: 11px;
        margin-bottom: 14px;
        font: 14px 'DM Sans', Arial, sans-serif;
        background: #fffdf9;
    }

    .order-fields textarea {
        min-height: 90px;
        resize: vertical;
    }

    .order-price {
        color: #a94b27;
        font-weight: 700;
        margin: 0 0 16px;
    }

    .order-submit {
        width: 100%;
        border: 0;
        border-radius: 25px;
        padding: 13px 20px;
        background: #203a2b;
        color: white;
        font-weight: 700;
        cursor: pointer;
    }

    .order-submit:hover {
        background: #a94b27;
    }

    .order-error {
        background: #f8e8e4;
        border-left: 4px solid #a94b27;
        padding: 12px;
        margin-bottom: 16px;
    }

    .order-payment-message {
        color: #665c50;
        margin-top: 12px;
        line-height: 1.6;
    }

    @media(max-width:700px) {
        .order-card {
            grid-template-columns: 1fr;
        }

        .order-item-image {
            min-height: 220px;
            max-height: 280px;
        }
    }
</style>

<main class="order-page">
    <h1>Place Your Order</h1>
    <p class="order-intro">Choose a dish and enter your delivery details.</p>

    <?php if ($error !== ''): ?>
        <div class="order-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="order-card">
        <?php if ($selectedItem !== null): ?>
            <img class="order-item-image"
                src="<?php echo htmlspecialchars($selectedItem['image'], ENT_QUOTES, 'UTF-8'); ?>"
                alt="<?php echo htmlspecialchars($selectedItem['alt'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php else: ?>
            <div class="order-item-image" style="background:#e9eadb"></div>
        <?php endif; ?>

        <form class="order-fields" method="POST" action="/hotel/pages/order.php">
            <input type="hidden" name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['razorpay_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <label for="item_id">Food item</label>
            <select id="item_id" name="item_id" required>
                <option value="">Choose a dish</option>
                <?php foreach ($menuItems as $menuItem): ?>
                    <option value="<?php echo htmlspecialchars($menuItem['id'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?php echo $itemId === $menuItem['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($menuItem['name'], ENT_QUOTES, 'UTF-8'); ?>
                        - ₹<?php echo number_format($menuItem['price'], 0); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($selectedItem !== null): ?>
                <p class="order-price">
                    <?php echo htmlspecialchars($selectedItem['name'], ENT_QUOTES, 'UTF-8'); ?>:
                    ₹<?php echo number_format($selectedItem['price'], 0); ?> each
                </p>
            <?php endif; ?>

            <label for="quantity">Quantity</label>
            <input id="quantity" type="number" name="quantity" min="1" max="20"
                value="<?php echo (int) $quantity; ?>" required>

            <label for="name">Name</label>
            <input id="name" type="text" name="name"
                value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="email">Email</label>
            <input id="email" type="email" name="email"
                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="phone">Phone</label>
            <input id="phone" type="tel" name="phone"
                value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="location">Delivery location</label>
            <textarea id="location" name="location" required><?php echo htmlspecialchars($location, ENT_QUOTES, 'UTF-8'); ?></textarea>

            <button type="submit" name="place_order" class="order-submit">Place Order &amp; Pay</button>
            <p class="order-payment-message" role="status" aria-live="polite"></p>
        </form>
    </div>
</main>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    (function () {
        var form = document.querySelector('.order-fields');
        var submitButton = form.querySelector('.order-submit');
        var message = form.querySelector('.order-payment-message');
        var csrfToken = <?php
            echo json_encode(
                $_SESSION['razorpay_csrf_token'],
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            );
        ?>;
        var savedOrderId = null;

        function paymentRequest(data) {
            var payload = new URLSearchParams(data);
            payload.append('csrf_token', csrfToken);

            return fetch('/hotel/pages/payment-api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: payload.toString()
            }).then(function (response) {
                return response.json().then(function (result) {
                    if (!response.ok) {
                        throw new Error(result.error || 'Payment could not be started.');
                    }
                    return result;
                });
            });
        }

        function showRetryLink(errorMessage) {
            submitButton.disabled = true;
            submitButton.textContent = 'Order saved';
            message.textContent = errorMessage + ' ';

            var retryLink = document.createElement('a');
            retryLink.href = '/hotel/pages/my-orders.php?placed=1&pay=' + encodeURIComponent(savedOrderId);
            retryLink.textContent = 'Go to My Orders to retry payment.';
            message.appendChild(retryLink);
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            submitButton.disabled = true;
            submitButton.textContent = 'Saving order...';
            message.textContent = '';

            var orderForm = new FormData(form);
            orderForm.set('ajax', '1');

            fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: orderForm
            }).then(function (response) {
                return response.json().then(function (result) {
                    if (!response.ok) {
                        throw new Error(result.error || 'Your order could not be placed.');
                    }
                    return result;
                });
            }).then(function (order) {
                savedOrderId = order.order_id;
                submitButton.textContent = 'Opening Razorpay...';
                return paymentRequest({ action: 'create', order_id: savedOrderId });
            }).then(function (paymentOrder) {
                if (typeof window.Razorpay !== 'function') {
                    throw new Error('Razorpay Checkout could not be loaded.');
                }

                var checkout = new window.Razorpay({
                    key: paymentOrder.key,
                    amount: paymentOrder.amount,
                    currency: paymentOrder.currency,
                    name: 'Saffron & Sage',
                    description: 'Restaurant order',
                    order_id: paymentOrder.razorpay_order_id,
                    prefill: {
                        name: form.elements.name.value,
                        email: form.elements.email.value,
                        contact: form.elements.phone.value
                    },
                    handler: function (paymentResponse) {
                        submitButton.textContent = 'Verifying payment...';
                        paymentRequest({
                            action: 'verify',
                            order_id: savedOrderId,
                            razorpay_order_id: paymentResponse.razorpay_order_id,
                            razorpay_payment_id: paymentResponse.razorpay_payment_id,
                            razorpay_signature: paymentResponse.razorpay_signature
                        }).then(function () {
                            window.location.href = '/hotel/pages/my-orders.php?paid=1';
                        }).catch(function (error) {
                            showRetryLink(error.message);
                        });
                    },
                    modal: {
                        ondismiss: function () {
                            if (savedOrderId !== null) {
                                showRetryLink('Payment was not completed.');
                            }
                        }
                    }
                });

                checkout.on('payment.failed', function (paymentFailure) {
                    showRetryLink(paymentFailure.error.description
                        || 'Payment was not completed.');
                });
                submitButton.textContent = 'Complete payment...';
                checkout.open();
            }).catch(function (error) {
                if (savedOrderId !== null) {
                    showRetryLink(error.message);
                } else {
                    message.textContent = error.message;
                    submitButton.disabled = false;
                    submitButton.textContent = 'Place Order & Pay';
                }
            });
        });
    })();
</script>
<?php include '../includes/footer.php'; ?>