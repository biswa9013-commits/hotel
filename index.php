<?php
session_start();
$menuItems = [];
$menuError = '';

include 'includes/db.php';
try {
    $result = mysqli_query(
        $conn,
        'SELECT slug AS id, name, description, price, image_url AS image, alt_text AS alt
         FROM menu_items WHERE is_available = 1 AND show_on_home = 1 ORDER BY menu_items.id'
    );
    while ($item = mysqli_fetch_assoc($result)) {
        $menuItems[] = $item;
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Loading menu items failed: ' . $exception->getMessage());
    $menuError = 'Menu items could not be loaded.';
}

include 'includes/header.php';
?>
<style>
    .hero {
        max-width: 1180px;
        margin: 28px auto 45px;
        padding: 20px 24px;
        min-height: 420px;
        display: grid;
        grid-template-columns: 1fr 1.15fr;
        align-items: center;
        gap: 30px;
    }

    .eyebrow {
        color: #a94b27;
        letter-spacing: 2px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .hero h1 {
        font: 600 clamp(42px, 5vw, 65px)/1.08 'Playfair Display', Georgia, serif;
        margin: 15px 0;
        color: #172f22;
    }

    .hero p {
        max-width: 440px;
        color: #594b3e;
        line-height: 1.8;
        font-size: 15px;
    }

    .hero .btn,
    .story-inner .btn,
    .offer .btn {
        display: inline-block;
        background: #203a2b;
        color: white;
        text-decoration: none;
        border-radius: 25px;
        padding: 13px 23px;
        margin-top: 22px;
        font-size: 13px;
        font-weight: 700;
    }

    .hero .btn:hover,
    .story-inner .btn:hover,
    .offer .btn:hover {
        background: #a94b27;
    }

    .hero-img {
        display: block;
        width: 100%;
        height: clamp(320px, 38vw, 460px);
        max-height: 65vh;
        object-fit: cover;
        border-radius: 12px 70px 12px 12px;
        background: #203a2b;
    }

    .section {
        max-width: 1180px;
        margin: 0 auto 55px;
        padding: 0 24px;
    }

    .section-heading {
        text-align: center;
        margin-bottom: 28px;
    }

    .section-heading h2 {
        font: 600 36px 'Playfair Display', Georgia, serif;
        margin: 8px 0;
    }

    .section-heading p {
        color: #77695c;
        font-size: 14px;
    }

    .food-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
    }

    .food-card {
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 5px 18px #46331b12;
    }

    .food-card img {
        width: 100%;
        height: 210px;
        object-fit: cover;
        display: block;
    }

    .food-info {
        padding: 17px;
    }

    .food-info h3 {
        font: 600 21px 'Playfair Display', Georgia, serif;
    }

    .food-info p {
        color: #74695e;
        font-size: 13px;
        margin: 7px 0 13px;
        line-height: 1.5;
    }

    .food-price {
        color: #a94b27;
        font-weight: 700;
    }

    .food-order-btn {
        display: block;
        width: fit-content;
        margin: 14px 0 0 auto;
        padding: 10px 18px;
        border-radius: 22px;
        background: #203a2b;
        color: white;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .food-order-btn:hover,
    .food-order-btn:focus-visible {
        background: #a94b27;
        color: white;
    }

    .story-band {
        background: #e9eadb;
        padding: 45px 24px;
    }

    .story-inner {
        max-width: 1180px;
        margin: auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 35px;
        align-items: center;
    }

    .story-inner img {
        width: 100%;
        height: 300px;
        object-fit: cover;
        border-radius: 10px;
    }

    .story-inner h2 {
        font: 600 36px 'Playfair Display', Georgia, serif;
        margin: 10px 0;
    }

    .story-inner p {
        color: #5f5a4c;
        line-height: 1.8;
        font-size: 14px;
    }

    .offer {
        max-width: 1180px;
        margin: 55px auto;
        padding: 40px;
        color: white;
        border-radius: 12px;
        background: linear-gradient(90deg, #7f351d, #a94b27);
    }

    .offer h2 {
        font: 600 34px 'Playfair Display', Georgia, serif;
        margin: 8px 0;
    }

    .offer p {
        color: #f7e5d8;
    }

    .offer .btn {
        background: #f8f2e8;
        color: #203a2b;
    }

    .experience {
        max-width: 1180px;
        margin: 0 auto 55px;
        padding: 0 24px;
    }

    .experience-grid,
    .testimonial-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 22px;
    }

    .experience-card,
    .testimonial-card {
        background: #fffaf2;
        border: 1px solid #e7ddce;
        border-radius: 12px;
        padding: 25px;
    }

    .experience-card span {
        display: block;
        color: #a94b27;
        font-size: 28px;
        margin-bottom: 12px;
    }

    .experience-card h3,
    .testimonial-card h3 {
        font: 600 21px 'Playfair Display', Georgia, serif;
        margin-bottom: 8px;
    }

    .experience-card p,
    .testimonial-card p {
        color: #74695e;
        font-size: 14px;
        line-height: 1.7;
    }

    .testimonial-section {
        background: #e9eadb;
        padding: 45px 24px 55px;
        margin-bottom: 55px;
    }

    .testimonial-inner {
        max-width: 1180px;
        margin: auto;
    }

    .testimonial-card .stars {
        color: #d49b35;
        letter-spacing: 2px;
        margin-bottom: 10px;
    }

    @media(max-width:750px) {

        .hero,
        .story-inner,
        .experience-grid,
        .testimonial-grid {
            grid-template-columns: 1fr;
        }

        .hero-img {
            width: 100%;
            height: 320px;
            max-height: none;
        }

        .food-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media(max-width:500px) {
        .food-grid {
            grid-template-columns: 1fr;
        }

        .offer {
            margin: 35px 16px;
            padding: 28px;
        }
    }
</style>

<main>
    <section class="hero">
        <div>
            <div class="eyebrow">Welcome to Saffron &amp; Sage</div>
            <h1>Good food,<br>made with love.</h1>
            <p>Discover authentic Indian flavours prepared with fresh ingredients, traditional recipes and a whole lot
                of warmth. Every meal is made to bring people closer.</p>
            <?php if (isset($_SESSION['id'])): ?>
                <a href="/hotel/pages/service.php" class="btn">Explore Menu &nbsp; →</a>
            <?php else: ?>
                <a href="#" class="btn" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                    data-auth-next="/hotel/pages/service.php">Explore Menu &nbsp; →</a>
            <?php endif; ?>
        </div>
        <video class="hero-img" autoplay muted loop playsinline preload="metadata" aria-label="Cooking video">
            <source src="assets/hero_video.mp4" type="video/mp4">
            Your browser does not support HTML video.
        </video>
    </section>

    <section class="section">
        <div class="section-heading">
            <div class="eyebrow">Must try</div>
            <h2>Popular Dishes</h2>
            <p>Some of our most loved dishes that bring people back, time and again.</p>
        </div>
        <div class="food-grid">
            <?php if ($menuError !== ''): ?>
                <p><?php echo htmlspecialchars($menuError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php elseif (count($menuItems) === 0): ?>
                <p>No menu items are available right now.</p>
            <?php else: ?>
                <?php foreach ($menuItems as $item): ?>
                    <?php $orderUrl = '/hotel/pages/order.php?item=' . rawurlencode($item['id']); ?>
                    <article class="food-card">
                        <img src="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($item['alt'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="food-info">
                            <h3><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p><?php echo htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <span class="food-price">₹<?php echo number_format((float) $item['price'], 0); ?></span>
                            <?php if (isset($_SESSION['id'])): ?>
                                <a class="food-order-btn"
                                    href="<?php echo htmlspecialchars($orderUrl, ENT_QUOTES, 'UTF-8'); ?>">Order Now</a>
                            <?php else: ?>
                                <a class="food-order-btn" href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                                    data-auth-next="<?php echo htmlspecialchars($orderUrl, ENT_QUOTES, 'UTF-8'); ?>">Order Now</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="story-band">
        <div class="story-inner">
            <div>
                <div class="eyebrow">Our story</div>
                <h2>A journey of flavours and heritage.</h2>
                <p>Saffron &amp; Sage was born from a love for Indian food and a desire to share its rich culinary
                    legacy. Our kitchen brings traditional recipes together with fresh ingredients and thoughtful
                    hospitality.</p>
                <?php if (isset($_SESSION['id'])): ?>
                    <a href="/hotel/pages/service.php" class="btn">Discover Our Services</a>
                <?php else: ?>
                    <a href="#" class="btn" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                        data-auth-next="/hotel/pages/service.php">Discover Our Services</a>
                <?php endif; ?>
            </div>
            <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1100&q=85"
                alt="Warm restaurant dining room">
        </div>
    </section>

    <section class="experience">
        <div class="section-heading">
            <div class="eyebrow">Why choose us</div>
            <h2>Made for memorable meals</h2>
            <p>Thoughtful cooking, welcoming service and ingredients chosen with care.</p>
        </div>
        <div class="experience-grid">
            <article class="experience-card">
                <span>✦</span>
                <h3>Authentic Recipes</h3>
                <p>Traditional Indian recipes prepared with fragrant spices and time-honoured techniques.</p>
            </article>
            <article class="experience-card">
                <span>♡</span>
                <h3>Warm Hospitality</h3>
                <p>Friendly service and a relaxed dining space make every visit feel welcoming.</p>
            </article>
            <article class="experience-card">
                <span>♨</span>
                <h3>Fresh Every Day</h3>
                <p>Fresh ingredients and carefully balanced flavours in every dish we serve.</p>
            </article>
        </div>
    </section>

    <section class="testimonial-section">
        <div class="testimonial-inner">
            <div class="section-heading">
                <div class="eyebrow">Guest favourites</div>
                <h2>What our guests say</h2>
            </div>
            <div class="testimonial-grid">
                <article class="testimonial-card">
                    <div class="stars">★★★★★</div>
                    <p>"The biryani was full of flavour and the service made our evening truly special."</p>
                    <h3>Priya S.</h3>
                </article>
                <article class="testimonial-card">
                    <div class="stars">★★★★★</div>
                    <p>"A beautiful restaurant with delicious food. The paneer tikka is a must try."</p>
                    <h3>Rahul M.</h3>
                </article>
                <article class="testimonial-card">
                    <div class="stars">★★★★★</div>
                    <p>"Perfect for family dinners. Everything tasted fresh and was served with great care."</p>
                    <h3>Ananya K.</h3>
                </article>
            </div>
        </div>
    </section>

    <section class="offer">
        <div class="eyebrow" style="color:#f6c9a8">A little something special</div>
        <h2>Make your next meal memorable.</h2>
        <p>Join us for a relaxed dine-in experience or enjoy your favourites at home.</p>
        <?php if (isset($_SESSION['id'])): ?>
            <a href="/hotel/pages/order.php" class="btn">Order Online &nbsp; →</a>
        <?php else: ?>
            <a href="#" class="btn" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                data-auth-next="/hotel/pages/order.php">Order Online &nbsp; →</a>
        <?php endif; ?>
    </section>
</main>
<?php include 'includes/footer.php'; ?>