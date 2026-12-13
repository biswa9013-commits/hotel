<footer class="site-footer">
    <style>
        .site-footer {
            background: #203a2b;
            color: #f8f2e8;
            padding: 48px 7% 18px;
            margin-top: 55px;
        }

        .footer-inner {
            max-width: 1180px;
            margin: auto;
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
            gap: 35px;
        }

        .footer-brand {
            font: 600 27px 'Playfair Display', Georgia, serif;
            margin-bottom: 12px;
        }

        .footer-brand span {
            color: #d47a4e;
        }

        .footer-inner p {
            color: #d9dfd4;
            font-size: 13px;
            line-height: 1.8;
        }

        .footer-inner h3 {
            font-size: 13px;
            letter-spacing: 1.3px;
            margin-bottom: 17px;
            color: #f5d9c6;
        }

        .footer-inner a {
            display: block;
            color: #d9dfd4;
            text-decoration: none;
            font-size: 13px;
            margin: 0 0 11px;
        }

        .footer-inner a:hover {
            color: #e5a17b;
        }

        .footer-bottom {
            max-width: 1180px;
            margin: 35px auto 0;
            padding-top: 17px;
            border-top: 1px solid #536759;
            display: flex;
            justify-content: space-between;
            gap: 15px;
            color: #c2cfc2;
            font-size: 12px;
        }

        @media(max-width:750px) {
            .footer-inner {
                grid-template-columns: 1fr 1fr;
            }

            .footer-bottom {
                flex-direction: column;
                text-align: center;
            }
        }

        @media(max-width:450px) {
            .footer-inner {
                grid-template-columns: 1fr;
                gap: 25px;
            }
        }
    </style>
    <div class="footer-inner">
        <div>
            <div class="footer-brand">✿ Saffron <span>&amp; Sage</span></div>
            <p>Authentic Indian flavours, warm hospitality and fresh ingredients. Good food brings people together.</p>
        </div>
        <div>
            <h3>QUICK LINKS</h3>
            <a href="/hotel/index.php">Home</a>
            <?php if (isset($_SESSION['id'])): ?>
                <a href="/hotel/pages/service.php">Our Menu</a>
                <a href="/hotel/pages/service.php">Our Services</a>
                <a href="/hotel/pages/contact.php">Contact Us</a>
                <a href="/hotel/pages/my-orders.php">My Order</a>
            <?php else: ?>
                <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                    data-auth-next="/hotel/pages/service.php">Our Menu</a>
                <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                    data-auth-next="/hotel/pages/service.php">Our Services</a>
                <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                    data-auth-next="/hotel/pages/contact.php">Contact Us</a>
                <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                    data-auth-next="/hotel/pages/my-orders.php">My Order</a>
            <?php endif; ?>
        </div>
        <div>
            <h3>OPENING HOURS</h3>
            <p>Monday – Sunday<br>11:00 AM – 10:30 PM<br><br>Dine-in, takeaway and delivery</p>
        </div>
        <div>
            <h3>CONTACT US</h3>
            <p>123, Green Park Road<br>Kolkata, West Bengal, India</p>
            <p>+91 98765 43210<br>hello@saffronandsage.com</p>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Saffron &amp; Sage Restaurant. All rights reserved.</span>
        <span>Good Food. Good Company.</span>
    </div>
</footer>
</body>

</html>