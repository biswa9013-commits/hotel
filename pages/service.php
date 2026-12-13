<?php
session_start();
if (!isset($_SESSION['id'])) {
    header('Location: /hotel/index.php?auth=required&next=' . rawurlencode('/hotel/pages/service.php'));
    exit;
}
include '../includes/db.php';

$menuItems = [];
$menuError = '';
try {
    $result = mysqli_query(
        $conn,
        'SELECT slug, name, description, price, image_url, alt_text
         FROM menu_items WHERE is_available = 1 AND show_on_menu = 1 ORDER BY name'
    );
    $menuItems = mysqli_fetch_all($result, MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log('Loading menu page items failed: ' . $exception->getMessage());
    $menuError = 'Menu items could not be loaded.';
}

include '../includes/header.php';
?>
<style>
    .services-hero {
        min-height: 255px;
        background: linear-gradient(90deg, rgba(248, 242, 232, .98) 0%, rgba(248, 242, 232, .88) 42%, rgba(248, 242, 232, .08) 100%), url('https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?auto=format&fit=crop&w=1600&q=85') center/cover;
        display: flex;
        align-items: center;
    }

    .services-hero-inner {
        max-width: 1180px;
        width: 100%;
        margin: auto;
        padding: 35px 24px;
    }

    .eyebrow {
        color: #a94b27;
        letter-spacing: 2px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .services-hero h1 {
        font: 600 48px 'Playfair Display', Georgia, serif;
        margin: 8px 0;
    }

    .services-hero p {
        max-width: 460px;
        line-height: 1.7;
        color: #5d5144;
        font-size: 14px;
    }

    .mini-grid {
        max-width: 1180px;
        margin: 35px auto 55px;
        padding: 0 24px;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
    }

    .mini-card {
        background: #fffaf2;
        border: 1px solid #e5d9c9;
        border-radius: 10px;
        padding: 22px;
    }

    .mini-card h3 {
        font: 600 21px 'Playfair Display', Georgia, serif;
        margin-bottom: 8px;
    }

    .mini-card p {
        color: #6d6256;
        font-size: 13px;
        line-height: 1.6;
    }

    .mini-card a {
        color: #a94b27;
        font-size: 13px;
        display: inline-block;
        margin-top: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .menu-section {
        max-width: 1180px;
        margin: 45px auto 60px;
        padding: 0 24px;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
    }

    .menu-card {
        overflow: hidden;
        background: #fffaf2;
        border: 1px solid #e5d9c9;
        border-radius: 10px;
    }

    .menu-card img {
        display: block;
        width: 100%;
        height: 210px;
        object-fit: cover;
    }

    .menu-card-content {
        padding: 18px;
    }

    .menu-card h3 {
        font: 600 21px 'Playfair Display', Georgia, serif;
    }

    .menu-card p {
        color: #6d6256;
        font-size: 13px;
        line-height: 1.6;
    }

    .menu-card-price {
        color: #a94b27;
        font-weight: 700;
    }

    .menu-order-link {
        display: block;
        width: fit-content;
        margin: 12px 0 0 auto;
        padding: 9px 16px;
        border-radius: 22px;
        background: #203a2b;
        color: white;
        text-decoration: none;
    }

    .menu-order-link:hover {
        background: #a94b27;
        color: white;
    }

    @media(max-width:700px) {

        .mini-grid {
            grid-template-columns: 1fr;
        }

        .menu-grid {
            grid-template-columns: 1fr 1fr;
        }

        .services-hero h1 {
            font-size: 39px;
        }
    }

    @media(max-width:500px) {
        .menu-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="services-hero">
    <div class="services-hero-inner">
        <div class="eyebrow">Good food brings people together</div>
        <h1>Our Services</h1>
        <p>Authentic flavours. Warm hospitality. From our kitchen to your table, we make every experience special.</p>
    </div>
</section>

<section class="menu-section" id="menu">
    <div class="section-heading">
        <div class="eyebrow">Fresh from our kitchen</div>
        <h2>Our Menu</h2>
        <p>Browse the dishes currently available to order.</p>
    </div>
    <?php if ($menuError !== ''): ?>
        <p role="alert"><?php echo htmlspecialchars($menuError, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php elseif (count($menuItems) === 0): ?>
        <p>No menu items are available right now.</p>
    <?php else: ?>
        <div class="menu-grid">
            <?php foreach ($menuItems as $item): ?>
                <article class="menu-card">
                    <img src="<?php echo htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($item['alt_text'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="menu-card-content">
                        <h3><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p><?php echo htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <span class="menu-card-price">₹<?php echo number_format((float) $item['price'], 2); ?></span>
                        <br>
                        <a class="menu-order-link"
                            href="/hotel/pages/order.php?item=<?php echo rawurlencode($item['slug']); ?>">Order now</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="mini-grid">
    <article class="mini-card">
        <h3>Catering for Celebrations</h3>
        <p>Make birthdays, family functions and special occasions delicious with freshly prepared food for your guests.
        </p><a href="contact.php">Enquire for catering →</a>
    </article>
    <article class="mini-card">
        <h3>Corporate Meal Plans</h3>
        <p>Simple meal options for office lunches, team gatherings and workplace events.</p><a
            href="contact.php">Request a quote →</a>
    </article>
    <article class="mini-card">
        <h3>Fresh Ingredients</h3>
        <p>We prepare our dishes with carefully selected ingredients and a focus on flavour and quality.</p><a
            href="/hotel/pages/service.php">Explore our menu →</a>
    </article>
</section>

<?php include '../includes/footer.php'; ?>