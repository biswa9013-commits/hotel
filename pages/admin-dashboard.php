<?php
session_start();

if (!isset($_SESSION['id']) || !filter_var($_SESSION['id'], FILTER_VALIDATE_INT)
    || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /hotel/index.php');
    exit;
}

include '../includes/db.php';

$sections = [
    'overview' => 'Overview',
    'orders' => 'Orders',
    'menu' => 'Menu Items',
    'add-menu' => 'Add Menu',
    'users' => 'Users',
    'messages' => 'Messages',
];
$section = isset($_GET['section']) && is_string($_GET['section']) ? $_GET['section'] : 'overview';
if (!isset($sections[$section])) {
    $section = 'overview';
}

$summary = [
    'total_orders' => 0,
    'total_users' => 0,
    'total_menu_items' => 0,
    'total_messages' => 0,
];
$records = [];
$dashboardError = '';
$menuFormError = '';
$visibilityOptions = [
    'both' => ['label' => 'Home and menu pages', 'show_on_home' => 1, 'show_on_menu' => 1],
    'home' => ['label' => 'Home page only', 'show_on_home' => 1, 'show_on_menu' => 0],
    'menu' => ['label' => 'Menu page only', 'show_on_home' => 0, 'show_on_menu' => 1],
    'hidden' => ['label' => 'Hidden from both pages', 'show_on_home' => 0, 'show_on_menu' => 0],
];

if (empty($_SESSION['admin_menu_csrf_token'])) {
    $_SESSION['admin_menu_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $section === 'menu') {
    $csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    $slug = isset($_POST['slug']) && is_string($_POST['slug']) ? $_POST['slug'] : '';
    $visibility = isset($_POST['visibility']) && is_string($_POST['visibility'])
        ? $_POST['visibility']
        : '';

    if (!hash_equals($_SESSION['admin_menu_csrf_token'], $csrfToken)) {
        $menuFormError = 'Your form session expired. Please reload the page and try again.';
    } elseif ($slug === '' || !isset($visibilityOptions[$visibility])) {
        $menuFormError = 'Choose a valid menu item and page visibility.';
    } else {
        try {
            $showOnHome = $visibilityOptions[$visibility]['show_on_home'];
            $showOnMenu = $visibilityOptions[$visibility]['show_on_menu'];
            $update = mysqli_prepare(
                $conn,
                'UPDATE menu_items SET show_on_home = ?, show_on_menu = ? WHERE slug = ?'
            );
            mysqli_stmt_bind_param($update, 'iis', $showOnHome, $showOnMenu, $slug);
            mysqli_stmt_execute($update);
            $updatedRows = mysqli_stmt_affected_rows($update);
            mysqli_stmt_close($update);

            if ($updatedRows === 0) {
                $exists = mysqli_prepare($conn, 'SELECT slug FROM menu_items WHERE slug = ?');
                mysqli_stmt_bind_param($exists, 's', $slug);
                mysqli_stmt_execute($exists);
                mysqli_stmt_store_result($exists);
                $itemExists = mysqli_stmt_num_rows($exists) > 0;
                mysqli_stmt_close($exists);
                if (!$itemExists) {
                    throw new RuntimeException('The selected menu item no longer exists.');
                }
            }

            header('Location: /hotel/pages/admin-dashboard.php?section=menu&updated=1');
            exit;
        } catch (mysqli_sql_exception $exception) {
            error_log('Updating menu item visibility failed: ' . $exception->getMessage());
            $menuFormError = 'The menu item visibility could not be updated. Please try again.';
        } catch (RuntimeException $exception) {
            $menuFormError = $exception->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $section === 'add-menu') {
    $csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : '';
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) && is_string($_POST['description'])
        ? trim($_POST['description'])
        : '';
    $priceInput = isset($_POST['price']) && is_string($_POST['price']) ? trim($_POST['price']) : '';
    $imageUrl = isset($_POST['image_url']) && is_string($_POST['image_url'])
        ? trim($_POST['image_url'])
        : '';
    $altText = isset($_POST['alt_text']) && is_string($_POST['alt_text'])
        ? trim($_POST['alt_text'])
        : '';
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $visibility = isset($_POST['visibility']) && is_string($_POST['visibility'])
        ? $_POST['visibility']
        : 'both';

    if (!hash_equals($_SESSION['admin_menu_csrf_token'], $csrfToken)) {
        $menuFormError = 'Your form session expired. Please reload the page and try again.';
    } elseif (!isset($visibilityOptions[$visibility]) || $visibility === 'hidden') {
        $menuFormError = 'Choose where the new menu item should be shown.';
    } elseif ($name === '' || $description === '' || $priceInput === '' || $imageUrl === '' || $altText === '') {
        $menuFormError = 'Please complete every field.';
    } elseif (!is_numeric($priceInput) || (float) $priceInput <= 0) {
        $menuFormError = 'Enter a price greater than zero.';
    } else {
        $price = (float) $priceInput;
        $slugBase = strtolower($name);
        $slugBase = preg_replace('/[^a-z0-9]+/', '-', $slugBase);
        $slugBase = trim(substr($slugBase, 0, 100), '-');
        if ($slugBase === '') {
            $slugBase = 'menu-item';
        }

        try {
            $slug = $slugBase;
            $suffix = 2;
            $slugCheck = mysqli_prepare($conn, 'SELECT slug FROM menu_items WHERE slug = ?');
            while (true) {
                mysqli_stmt_bind_param($slugCheck, 's', $slug);
                mysqli_stmt_execute($slugCheck);
                mysqli_stmt_store_result($slugCheck);
                $slugExists = mysqli_stmt_num_rows($slugCheck) > 0;
                mysqli_stmt_free_result($slugCheck);
                if (!$slugExists) {
                    break;
                }

                $suffixText = '-' . $suffix;
                $slug = substr($slugBase, 0, 100 - strlen($suffixText)) . $suffixText;
                $suffix++;
            }
            mysqli_stmt_close($slugCheck);

            $insert = mysqli_prepare(
                $conn,
                'INSERT INTO menu_items
                    (slug, name, description, price, image_url, alt_text, is_available, show_on_home, show_on_menu)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $showOnHome = $visibilityOptions[$visibility]['show_on_home'];
            $showOnMenu = $visibilityOptions[$visibility]['show_on_menu'];
            mysqli_stmt_bind_param(
                $insert,
                'sssdssiii',
                $slug,
                $name,
                $description,
                $price,
                $imageUrl,
                $altText,
                $isAvailable,
                $showOnHome,
                $showOnMenu
            );
            mysqli_stmt_execute($insert);
            mysqli_stmt_close($insert);

            header('Location: /hotel/pages/admin-dashboard.php?section=add-menu&added=1');
            exit;
        } catch (mysqli_sql_exception $exception) {
            error_log('Adding admin menu item failed: ' . $exception->getMessage());
            $menuFormError = 'The menu item could not be saved. Check the menu_items table setup and try again.';
        }
    }
}

$countQueries = [
    'total_orders' => 'SELECT COUNT(*) FROM orders',
    'total_users' => "SELECT COUNT(*) FROM register WHERE role = 'user'",
    'total_menu_items' => 'SELECT COUNT(*) FROM menu_items',
    'total_messages' => 'SELECT COUNT(*) FROM contacts',
];

foreach ($countQueries as $key => $query) {
    try {
        $countResult = mysqli_query($conn, $query);
        $countRow = mysqli_fetch_row($countResult);
        $summary[$key] = (int) $countRow[0];
    } catch (mysqli_sql_exception $exception) {
        error_log('Loading admin dashboard count failed: ' . $exception->getMessage());
        $dashboardError = 'Some dashboard totals could not be loaded. Check that the database tables are set up.';
    }
}

try {
    if ($section === 'orders') {
        $result = mysqli_query(
            $conn,
            'SELECT id, name, email, item_name, quantity, total_price, status, created_at
             FROM orders ORDER BY created_at DESC, id DESC'
        );
        $records = mysqli_fetch_all($result, MYSQLI_ASSOC);
    } elseif ($section === 'menu') {
        $result = mysqli_query(
            $conn,
            'SELECT slug, name, description, price, image_url, is_available, show_on_home, show_on_menu
             FROM menu_items ORDER BY name'
        );
        $records = mysqli_fetch_all($result, MYSQLI_ASSOC);
    } elseif ($section === 'users') {
        $result = mysqli_query(
            $conn,
            'SELECT id, user_name, email, role FROM register ORDER BY id DESC'
        );
        $records = mysqli_fetch_all($result, MYSQLI_ASSOC);
    } elseif ($section === 'messages') {
        $result = mysqli_query(
            $conn,
            'SELECT name, email, message FROM contacts ORDER BY name, email'
        );
        $records = mysqli_fetch_all($result, MYSQLI_ASSOC);
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Loading admin dashboard section failed: ' . $exception->getMessage());
    $dashboardError = 'The selected data could not be loaded. Check the related database table and columns.';
}

include '../includes/header.php';
?>
<style>
    .admin-page {
        max-width: 1180px;
        margin: 40px auto 60px;
        padding: 0 24px;
    }

    .admin-page h1,
    .admin-section h2 {
        font-family: 'Playfair Display', Georgia, serif;
    }

    .admin-page h1 {
        margin-bottom: 8px;
    }

    .admin-intro {
        color: #665c50;
        margin-bottom: 24px;
    }

    .admin-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 30px;
    }

    .admin-stat,
    .admin-section {
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 10px;
    }

    .admin-stat {
        display: block;
        padding: 20px;
        color: inherit;
        text-decoration: none;
        transition: border-color .2s, transform .2s;
    }

    .admin-stat:hover,
    .admin-stat.active {
        border-color: #a94b27;
        transform: translateY(-2px);
    }

    .admin-stat span {
        display: block;
        color: #665c50;
        font-size: 13px;
    }

    .admin-stat strong {
        display: block;
        margin-top: 6px;
        font-size: 28px;
    }

    .admin-section {
        padding: 20px;
        margin-bottom: 22px;
    }

    .admin-section h2 {
        font-size: 24px;
        margin-bottom: 14px;
    }

    .admin-table-wrap {
        overflow-x: auto;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .admin-table th,
    .admin-table td {
        padding: 10px;
        border-bottom: 1px solid #e7ddce;
        text-align: left;
        vertical-align: top;
    }

    .admin-table th {
        color: #203a2b;
        white-space: nowrap;
    }

    .admin-table td {
        color: #665c50;
    }

    .admin-menu-image {
        width: 70px;
        height: 55px;
        object-fit: cover;
        border-radius: 6px;
    }

    .admin-error {
        background: #f8e8e4;
        border-left: 4px solid #a94b27;
        padding: 12px;
        margin-bottom: 20px;
    }

    .menu-visibility-form {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 230px;
    }

    @media(max-width:750px) {
        .admin-summary {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media(max-width:450px) {
        .admin-summary {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="admin-page">
    <h1>Admin Dashboard</h1>
    <p class="admin-intro">Choose a section to view its current database records.</p>

    <?php if ($dashboardError !== ''): ?>
        <div class="admin-error"><?php echo htmlspecialchars($dashboardError, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <section class="admin-summary" aria-label="Dashboard sections">
        <a class="admin-stat <?php echo $section === 'orders' ? 'active' : ''; ?>"
            href="/hotel/pages/admin-dashboard.php?section=orders">
            <span>Orders</span>
            <strong><?php echo (int) $summary['total_orders']; ?></strong>
        </a>
        <a class="admin-stat <?php echo $section === 'users' ? 'active' : ''; ?>"
            href="/hotel/pages/admin-dashboard.php?section=users">
            <span>Users</span>
            <strong><?php echo (int) $summary['total_users']; ?></strong>
        </a>
        <a class="admin-stat <?php echo $section === 'menu' ? 'active' : ''; ?>"
            href="/hotel/pages/admin-dashboard.php?section=menu">
            <span>Menu items</span>
            <strong><?php echo (int) $summary['total_menu_items']; ?></strong>
        </a>
        <a class="admin-stat <?php echo $section === 'add-menu' ? 'active' : ''; ?>"
            href="/hotel/pages/admin-dashboard.php?section=add-menu">
            <span>Add Menu</span>
            <strong>+</strong>
        </a>
        <a class="admin-stat <?php echo $section === 'messages' ? 'active' : ''; ?>"
            href="/hotel/pages/admin-dashboard.php?section=messages">
            <span>Contact messages</span>
            <strong><?php echo (int) $summary['total_messages']; ?></strong>
        </a>
    </section>

    <?php if ($section === 'overview'): ?>
        <section class="admin-section">
            <h2>Database Overview</h2>
            <p>Select Orders, Users, Menu Items, or Contact Messages above to view the records saved in the database.</p>
        </section>
    <?php elseif ($section === 'orders'): ?>
        <section class="admin-section">
            <h2>Orders</h2>
            <?php if (count($records) === 0): ?>
                <p>No orders found.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Item</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Placed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $order): ?>
                                <tr>
                                    <td>#<?php echo (int) $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($order['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($order['item_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $order['quantity']; ?></td>
                                    <td>₹<?php echo number_format((float) $order['total_price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars(isset($order['status']) ? $order['status'] : 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(isset($order['created_at']) ? $order['created_at'] : 'Not recorded', ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif ($section === 'menu'): ?>
        <section class="admin-section">
            <h2>Menu Items</h2>
            <p><a href="/hotel/pages/admin-dashboard.php?section=add-menu">Add Menu</a></p>
            <p>Choose which pages show each item. Hiding an item keeps it in the database.</p>
            <?php if (isset($_GET['updated'])): ?>
                <p role="status">Menu item visibility updated.</p>
            <?php endif; ?>
            <?php if ($menuFormError !== ''): ?>
                <div class="admin-error" role="alert"><?php echo htmlspecialchars($menuFormError, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (count($records) === 0): ?>
                <p>No menu items found.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Item</th>
                                <th>Description</th>
                                <th>Price</th>
                                <th>Availability</th>
                                <th>Visible on</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $item): ?>
                                <tr>
                                    <td>
                                        <img class="admin-menu-image"
                                            src="<?php echo htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    </td>
                                    <td><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>₹<?php echo number_format((float) $item['price'], 2); ?></td>
                                    <td><?php echo (int) $item['is_available'] === 1 ? 'Available' : 'Unavailable'; ?></td>
                                    <td>
                                        <?php
                                        if ((int) $item['show_on_home'] === 1 && (int) $item['show_on_menu'] === 1) {
                                            $itemVisibility = 'both';
                                        } elseif ((int) $item['show_on_home'] === 1) {
                                            $itemVisibility = 'home';
                                        } elseif ((int) $item['show_on_menu'] === 1) {
                                            $itemVisibility = 'menu';
                                        } else {
                                            $itemVisibility = 'hidden';
                                        }
                                        ?>
                                        <form class="menu-visibility-form" method="post"
                                            action="/hotel/pages/admin-dashboard.php?section=menu">
                                            <input type="hidden" name="csrf_token"
                                                value="<?php echo htmlspecialchars($_SESSION['admin_menu_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="slug"
                                                value="<?php echo htmlspecialchars($item['slug'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <select class="form-select form-select-sm" name="visibility"
                                                aria-label="Visibility for <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php foreach ($visibilityOptions as $value => $option): ?>
                                                    <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                                        <?php echo $itemVisibility === $value ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-dark" type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif ($section === 'add-menu'): ?>
        <section class="admin-section">
            <h2>Add Menu</h2>
            <?php if (isset($_GET['added'])): ?>
                <p role="status">Menu item added successfully.</p>
            <?php endif; ?>
            <?php if ($menuFormError !== ''): ?>
                <div class="admin-error" role="alert"><?php echo htmlspecialchars($menuFormError, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form method="post" action="/hotel/pages/admin-dashboard.php?section=add-menu">
                <input type="hidden" name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['admin_menu_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="mb-3">
                    <label class="form-label" for="menu-name">Name</label>
                    <input class="form-control" id="menu-name" name="name" type="text" maxlength="150"
                        value="<?php echo isset($name) ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="menu-description">Description</label>
                    <textarea class="form-control" id="menu-description" name="description" rows="3" required><?php
                        echo isset($description) ? htmlspecialchars($description, ENT_QUOTES, 'UTF-8') : '';
                    ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="menu-price">Price (₹)</label>
                    <input class="form-control" id="menu-price" name="price" type="number" min="0.01" step="0.01"
                        value="<?php echo isset($priceInput) ? htmlspecialchars($priceInput, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="menu-image-url">Image URL or path</label>
                    <input class="form-control" id="menu-image-url" name="image_url" type="text" maxlength="500"
                        value="<?php echo isset($imageUrl) ? htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="menu-alt-text">Image alt text</label>
                    <input class="form-control" id="menu-alt-text" name="alt_text" type="text" maxlength="255"
                        value="<?php echo isset($altText) ? htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="menu-visibility">Show item on</label>
                    <select class="form-select" id="menu-visibility" name="visibility" required>
                        <?php foreach (array_slice($visibilityOptions, 0, 3, true) as $value => $option): ?>
                            <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo isset($visibility) && $visibility === $value ? 'selected' : ($value === 'both' && !isset($visibility) ? 'selected' : ''); ?>>
                                <?php echo htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" id="menu-available" name="is_available" type="checkbox" checked>
                    <label class="form-check-label" for="menu-available">Available to order</label>
                </div>
                <button class="btn btn-dark" type="submit">Add Menu</button>
            </form>
        </section>
    <?php elseif ($section === 'users'): ?>
        <section class="admin-section">
            <h2>Users</h2>
            <?php if (count($records) === 0): ?>
                <p>No users found.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $user): ?>
                                <tr>
                                    <td><?php echo (int) $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['user_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif ($section === 'messages'): ?>
        <section class="admin-section">
            <h2>Contact Messages</h2>
            <?php if (count($records) === 0): ?>
                <p>No messages found.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $message): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($message['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
