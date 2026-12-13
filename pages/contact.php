<?php
session_start();
if (!isset($_SESSION['id'])) {
    header('Location: /hotel/index.php?auth=required&next=' . rawurlencode('/hotel/pages/contact.php'));
    exit;
}
include '../includes/db.php';
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    try {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sss", $name, $email, $message);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $success = "Your message has been sent. Thank you for contacting us!";
    } catch (mysqli_sql_exception $exception) {
        error_log("Contact form submission failed: " . $exception->getMessage());
        $error = "Message could not be sent. Please try again.";
    }
}
include '../includes/header.php';
?>
<style>
    .contact-page {
        max-width: 1180px;
        margin: 45px auto 55px;
        padding: 0 24px;
    }

    .contact-top {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 45px;
        align-items: center;
        padding-bottom: 32px;
        border-bottom: 1px solid #dfd3c3;
    }

    .contact-top h1 {
        font: 600 48px 'Playfair Display', Georgia, serif;
        margin: 10px 0;
    }

    .contact-top p {
        color: #665648;
        line-height: 1.8;
        max-width: 520px;
    }

    .contact-top img {
        width: 100%;
        height: 220px;
        object-fit: cover;
        border-radius: 10px;
    }

    .contact-details {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        padding: 25px 0;
        border-bottom: 1px solid #dfd3c3;
    }

    .detail h3 {
        font-size: 13px;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }

    .detail p {
        font-size: 13px;
        color: #665648;
        line-height: 1.7;
    }

    .contact-bottom {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-top: 30px;
        align-items: start;
    }

    .contact-form,
    .map-card {
        background: #fbf6ed;
        border: 1px solid #e1d5c5;
        border-radius: 13px;
        padding: 25px;
        box-shadow: 0 5px 16px #49351b10;
    }

    .contact-form h2 {
        font: 600 29px 'Playfair Display', Georgia, serif;
        margin-bottom: 20px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .form-group {
        margin-bottom: 14px;
    }

    .form-group.full {
        grid-column: 1/-1;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        border: 1px solid #d9cdbd;
        border-radius: 7px;
        padding: 12px;
        font: 14px 'DM Sans', sans-serif;
        background: #fffdf9;
    }

    .form-group textarea {
        min-height: 120px;
        resize: vertical;
    }

    .send-btn {
        background: #203a2b;
        color: white;
        border: 0;
        border-radius: 25px;
        padding: 12px 22px;
        cursor: pointer;
        font-weight: 600;
    }

    .send-btn:hover {
        background: #a94b27;
    }

    .notice {
        background: #e8efdf;
        border-left: 4px solid #47734d;
        padding: 12px;
        margin-bottom: 16px;
        color: #203a2b;
        font-size: 14px;
    }

    .notice.error {
        background: #f8e8e4;
        border-left-color: #a94b27;
    }

    .map-placeholder {
        height: 270px;
        border-radius: 9px;
        overflow: hidden;
        border: 1px solid #e1d5c5;
    }

    .map-placeholder iframe {
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
    }

    .parking {
        margin-top: 15px;
        border: 1px solid #e1d5c5;
        border-radius: 9px;
        padding: 15px;
        color: #5d5145;
        font-size: 13px;
    }

    @media(max-width:750px) {

        .contact-top,
        .contact-bottom {
            grid-template-columns: 1fr;
        }

        .contact-details {
            grid-template-columns: 1fr 1fr;
        }

        .contact-top h1 {
            font-size: 40px;
        }
    }

    @media(max-width:480px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full {
            grid-column: auto;
        }

        .contact-details {
            grid-template-columns: 1fr 1fr;
        }
    }
</style>

<main class="contact-page">
    <section class="contact-top">
        <div>
            <div class="eyebrow" style="color:#a94b27;letter-spacing:2px;font-size:11px;font-weight:700">WE WOULD LOVE
                TO HEAR FROM YOU</div>
            <h1>Get in Touch</h1>
            <p>Have a question about our menu, reservations or services? Send us a message. Our team will be happy to
                help you.</p>
        </div>
        <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1000&q=85"
            alt="Saffron and Sage restaurant interior">
    </section>

    <section class="contact-details">
        <div class="detail">
            <h3>⌖ &nbsp; ADDRESS</h3>
            <p>123, Green Park Road<br>Kolkata, West Bengal, India</p>
        </div>
        <div class="detail">
            <h3>☎ &nbsp; PHONE</h3>
            <p>+91 98765 43210</p>
        </div>
        <div class="detail">
            <h3>✉ &nbsp; EMAIL</h3>
            <p>hello@saffronandsage.com</p>
        </div>
        <div class="detail">
            <h3>◷ &nbsp; HOURS</h3>
            <p>Mon – Sun: 11 AM – 10:30 PM<br>Open all days</p>
        </div>
    </section>

    <section class="contact-bottom">
        <div class="contact-form">
            <h2>Send us a Message</h2>
            <?php if ($success !== "") {
                echo '<div class="notice">' . htmlspecialchars($success, ENT_QUOTES, 'UTF-8') . '</div>';
            } elseif ($error !== "") {
                echo '<div class="notice error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>';
            } ?>
            <form method="POST" action="contact.php">
                <div class="form-grid">
                    <div class="form-group"><label>Name *</label><input type="text" name="name" placeholder="Your name"
                            value="<?php echo isset($name) ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : ''; ?>" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email"
                            placeholder="Your email" value="<?php echo isset($email) ? htmlspecialchars($email, ENT_QUOTES, 'UTF-8') : ''; ?>" required></div>
                    <div class="form-group full"><label>Message *</label><textarea name="message"
                            placeholder="How can we help you?" required><?php echo isset($message) ? htmlspecialchars($message, ENT_QUOTES, 'UTF-8') : ''; ?></textarea></div>
                </div>
                <button type="submit" name="send_message" class="send-btn">➤ &nbsp; Send Message</button>
            </form>
        </div>
        <div>
            <div class="map-placeholder">
                <iframe
                    src="https://www.google.com/maps?q=123%20Green%20Park%20Road%2C%20Kolkata%2C%20West%20Bengal%2C%20India&amp;output=embed"
                    title="Saffron and Sage location map"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen>
                </iframe>
            </div>
            <div class="parking">🚗 &nbsp; Parking information: Please contact our team for available parking details.
            </div>
        </div>
    </section>
</main>
<?php include '../includes/footer.php'; ?>