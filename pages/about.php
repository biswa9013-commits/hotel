<?php
session_start();
if (!isset($_SESSION['id'])) {
    header('Location: /hotel/index.php?auth=required&next=' . rawurlencode('/hotel/pages/about.php'));
    exit;
}
include '../includes/header.php';
?>

<style>
.about-page {
    background: #faf4e9;
    color: #203b2b;
    font-family: Arial, sans-serif;
}

.about-container {
    width: 90%;
    max-width: 1200px;
    margin: auto;
}

/* About Section */

.about-section {
    display: flex;
    align-items: center;
    gap: 40px;
    padding: 60px 0;
}

.about-text {
    width: 50%;
}

.small-heading {
    color: #a94c27;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 15px;
}

.about-text h1 {
    font-family: Georgia, serif;
    font-size: 42px;
    line-height: 1.2;
    margin-bottom: 18px;
}

.about-text p {
    color: #665548;
    line-height: 1.8;
    font-size: 15px;
    margin-bottom: 20px;
}

.about-btn {
    display: inline-block;
    background: #203b2b;
    color: white;
    text-decoration: none;
    padding: 12px 25px;
    border-radius: 25px;
    font-size: 14px;
}

.about-image {
    width: 50%;
}

.about-image img {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 15px;
}

/* Dine-in experience */

.dining-experience {
    background: #203b2b;
    width: 90%;
    max-width: 1180px;
    color: #fff8ec;
    padding: 40px 32px;
    margin: 20px auto 50px;
    border: 2px solid black;
    border-radius: 20px;
}

.dining-inner {
    width: 100%;
    display: grid;
    grid-template-columns: 1.3fr .7fr;
    gap: 48px;
    align-items: center;
}

.dining-copy h2 {
    font-family: Georgia, serif;
    font-size: 34px;
    line-height: 1.2;
    margin: 8px 0 14px;
}

.dining-copy > p {
    max-width: 620px;
    color: #e0e5dc;
    line-height: 1.8;
    margin-bottom: 20px;
}

.dining-occasions {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.dining-occasions span {
    border: 1px solid #718271;
    border-radius: 20px;
    padding: 7px 12px;
    color: #fff8ec;
    font-size: 12px;
}

.dining-hours {
    background: #2d4a38;
    border: 1px solid #667963;
    border-radius: 14px;
    padding: 26px;
}

.dining-hours .hours-icon {
    color: #f0c1a2;
    font-size: 28px;
    line-height: 1;
    margin-bottom: 16px;
}

.dining-hours .hours-label {
    color: #f0c1a2;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.dining-hours h3 {
    font-family: Georgia, serif;
    font-size: 24px;
    margin-bottom: 10px;
}

.dining-hours p {
    color: #e0e5dc;
    margin: 0;
    line-height: 1.7;
}

.dining-hours strong {
    display: block;
    color: #fff8ec;
    font-size: 18px;
    margin-top: 4px;
}

/* Special Offer */

.offer-section {
    background: #a94722;
    border-radius: 18px;
    padding: 35px;
    margin: 15px 0 50px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: white;
    gap: 20px;
}

.offer-section h2 {
    font-family: Georgia, serif;
    font-size: 30px;
    margin: 10px 0;
}

.offer-section p {
    line-height: 1.7;
}

.offer-btn {
    display: inline-block;
    background: #faf4e9;
    color: #203b2b;
    text-decoration: none;
    padding: 11px 22px;
    border-radius: 25px;
    margin-top: 15px;
}

.offer-image {
    width: 42%;
}

.offer-image img {
    width: 100%;
    height: 190px;
    object-fit: cover;
    border-radius: 12px;
}

/* Why Choose Us */

.choose-section {
    text-align: center;
    padding: 25px 0 60px;
}

.choose-section h2,
.review-section h2 {
    font-family: Georgia, serif;
    font-size: 32px;
    margin-bottom: 30px;
}

.choose-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.choose-card {
    background: #eeeede;
    padding: 30px 20px;
    border-radius: 15px;
}

.choose-card .symbol {
    font-size: 32px;
    margin-bottom: 15px;
}

.choose-card h3 {
    font-family: Georgia, serif;
    margin-bottom: 10px;
}

.choose-card p {
    color: #75675a;
    font-size: 14px;
    line-height: 1.6;
}

/* Customer Reviews */

.review-section {
    background: #e9ebdc;
    padding: 50px 5%;
    text-align: center;
    margin-bottom: 45px;
}

.review-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.review-card {
    background: #fffaf1;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
    text-align: left;
}

.review-card p {
    color: #62584c;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 15px;
}

.review-card h4 {
    color: #203b2b;
}

.stars {
    color: #d49b35;
    margin-top: 8px;
}

/* Newsletter */

.newsletter {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 30px;
    padding: 30px 0 50px;
}

.newsletter h2 {
    font-family: Georgia, serif;
    font-size: 28px;
    margin: 8px 0;
}

.newsletter p {
    color: #75675a;
    font-size: 14px;
}

.newsletter-form {
    display: flex;
    gap: 10px;
}

.newsletter-form input {
    padding: 13px;
    width: 230px;
    border: 1px solid #d8cbbb;
    border-radius: 25px;
    background: transparent;
    outline: none;
}

.newsletter-form button {
    background: #203b2b;
    color: white;
    border: none;
    border-radius: 25px;
    padding: 12px 22px;
    cursor: pointer;
}

/* Responsive */

@media (max-width: 768px) {
    .dining-experience {
        padding: 30px 24px;
    }

    .about-section {
        flex-direction: column;
    }

    .about-text,
    .about-image {
        width: 100%;
    }

    .about-text h1 {
        font-size: 34px;
    }

    .offer-section {
        flex-direction: column;
        align-items: flex-start;
    }

    .offer-image {
        width: 100%;
    }

    .dining-inner {
        grid-template-columns: 1fr;
        gap: 25px;
    }

    .choose-cards,
    .review-cards {
        grid-template-columns: 1fr;
    }

    .newsletter {
        flex-direction: column;
        align-items: flex-start;
    }

    .newsletter-form {
        width: 100%;
    }

    .newsletter-form input {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .about-container {
        width: 92%;
    }

    .about-text h1 {
        font-size: 30px;
    }

    .offer-section h2 {
        font-size: 24px;
    }

    .newsletter-form {
        flex-direction: column;
    }
}
</style>

<main class="about-page">
<!-- About Section -->

<section class="about-container">
    <div class="about-section">

        <div class="about-text">
            <div class="small-heading">OUR STORY</div>

            <h1>A journey of<br>flavors and heritage</h1>

            <p>
                Saffron & Sage was born from a love for Indian food
                and a desire to share its rich culinary legacy.
                Our kitchen is a tribute to traditional recipes,
                passed down through generations and reimagined
                for the modern table.
            </p>

            <p>
                We believe that good food brings people together.
                Every dish is prepared with fresh ingredients,
                authentic spices and a passion for cooking.
            </p>

            <a href="/hotel/pages/service.php" class="about-btn">Explore Our Menu</a>
        </div>

        <div class="about-image">
            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4"
                 alt="Saffron and Sage Restaurant Interior">
        </div>

    </div>
</section>

<section class="dining-experience">
    <div class="about-container dining-inner">
        <div class="dining-copy">
            <div class="small-heading" style="color:#f0c1a2;">DINE-IN EXPERIENCE</div>
            <h2>A warm place to share a meal.</h2>
            <p>Step into our restaurant and enjoy a cosy setting, freshly prepared dishes and attentive service. It is
                a welcoming place for family dinners, friendly gatherings and special occasions.</p>
            <div class="dining-occasions" aria-label="Dining occasions">
                <span>Family dinners</span>
                <span>Friendly gatherings</span>
                <span>Special occasions</span>
            </div>
        </div>
        <aside class="dining-hours">
            <div class="hours-icon" aria-hidden="true">◷</div>
            <div class="hours-label">OPEN EVERY DAY</div>
            <h3>Opening Hours</h3>
            <p>Monday – Sunday</p>
            <strong>11:00 AM – 10:30 PM</strong>
        </aside>
    </div>
</section>



<!-- Why Choose Us -->

<section class="about-container choose-section">

    <div class="small-heading">WHAT MAKES US SPECIAL</div>

    <h2>Why guests love us</h2>

    <div class="choose-cards">

        <div class="choose-card">
            <div class="symbol">🌿</div>
            <h3>Authentic Flavors</h3>
            <p>
                Traditional recipes, real spices and fresh
                ingredients in every dish.
            </p>
        </div>

        <div class="choose-card">
            <div class="symbol">♟</div>
            <h3>Warm Hospitality</h3>
            <p>
                We make every guest feel welcome and
                comfortable at our restaurant.
            </p>
        </div>

        <div class="choose-card">
            <div class="symbol">♥</div>
            <h3>Memorable Moments</h3>
            <p>
                Great food and beautiful settings for
                lasting memories with your loved ones.
            </p>
        </div>

    </div>
</section>

<!-- Customer Reviews -->

<section class="review-section">

    <div class="small-heading">KIND WORDS</div>

    <h2>What our customers say</h2>

    <div class="about-container review-cards">

        <div class="review-card">
            <p>
                "Amazing food and such a beautiful ambiance.
                The flavors are authentic and every dish is
                made with care."
            </p>
            <h4>Priya S.</h4>
            <div class="stars">★★★★★</div>
        </div>

        <div class="review-card">
            <p>
                "A wonderful experience from start to finish.
                The staff, the food and the atmosphere
                were perfect."
            </p>
            <h4>Rahul M.</h4>
            <div class="stars">★★★★★</div>
        </div>

        <div class="review-card">
            <p>
                "My go-to place for Indian food. Always
                delicious, highly recommended!"
            </p>
            <h4>Ananya K.</h4>
            <div class="stars">★★★★★</div>
        </div>

    </div>
</section>

<!-- Special Offer -->

<section class="about-container">
    <div class="offer-section">

        <div>
            <div class="small-heading" style="color:#ffe0bd;">
                SPECIAL OFFER
            </div>

            <h2>This weekend, make it a feast</h2>

            <p>Get 15% off on your total bill.</p>
            <p>Valid Friday to Sunday | Dine-in only</p>

            <?php if (isset($_SESSION['id'])): ?>
                <a href="/hotel/pages/contact.php" class="offer-btn">Book a Table</a>
            <?php else: ?>
                <a href="#" class="offer-btn" data-bs-toggle="modal" data-bs-target="#registerModal">Book a Table</a>
            <?php endif; ?>
        </div>

        <div class="offer-image">
            <img src="https://images.unsplash.com/photo-1565557623262-b51c2513a641?auto=format&amp;fit=crop&amp;w=1200&amp;q=85"
                 alt="A rich Indian curry served with naan bread">
        </div>

    </div>
</section>

<!-- Newsletter -->

<section class="about-container">
    <div class="newsletter">

        <div>
            <div class="small-heading">STAY UPDATED</div>
            <h2>Let's stay in touch</h2>
            <p>
                Subscribe to our newsletter for the latest
                updates, offers and more.
            </p>
        </div>

        <form class="newsletter-form" action="#" method="post">
            <input type="email" placeholder="Your email address" required>
            <button type="submit">Subscribe</button>
        </form>

    </div>
</section>

</main>
<?php include '../includes/footer.php'; ?>
