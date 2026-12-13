<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}
$loginOtpPending = isset($_SESSION['pending_otp'])
    && is_array($_SESSION['pending_otp'])
    && isset($_SESSION['pending_otp']['type'])
    && $_SESSION['pending_otp']['type'] === 'login';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saffron & Sage | Modern Indian Restaurant</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f8f2e8;
            color: #203a2b;
            font-family: 'DM Sans', Arial, sans-serif;
        }

        .site-header {
            background: rgba(250, 246, 237, .97);
            border-bottom: 1px solid #e7ddce;
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .nav-wrap {
            max-width: 1180px;
            margin: auto;
            min-height: 78px;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #203a2b;
            text-decoration: none;
        }

        .brand-mark {
            font-size: 35px;
            line-height: 1;
            color: #a94b27;
        }

        .brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 25px;
            line-height: 1.05;
        }

        .brand small {
            display: block;
            font: 600 9px 'DM Sans', sans-serif;
            letter-spacing: 2px;
            margin-top: 5px;
            color: #9b4a2b;
            text-transform: uppercase;
        }

        .main-nav {
            display: flex;
            align-items: center;
            gap: 24px;
            flex-wrap: nowrap;
        }

        .header-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 24px;
        }

        .auth-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .auth-actions .btn {
            margin: 0;
            white-space: nowrap;
        }

        .main-nav a {
            color: #26382c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 0;
            border-bottom: 2px solid transparent;
        }

        .main-nav a:hover,
        .main-nav a.active {
            color: #a94b27;
            border-color: #a94b27;
        }

        .nav-cta {
            background: #203a2b;
            color: white !important;
            border: 0 !important;
            border-radius: 30px;
            padding: 12px 21px !important;
        }

        .nav-cta:hover {
            background: #a94b27;
        }

        @media(max-width:760px) {
            .nav-wrap {
                flex-wrap: wrap;
                justify-content: center;
            }

            .header-actions {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        @media(max-width:700px) {
            .nav-wrap {
                flex-direction: column;
                padding: 14px 16px;
                gap: 12px;
            }

            .brand-name {
                font-size: 23px;
            }

            .main-nav {
                gap: 17px;
                flex-wrap: wrap;
                justify-content: center;
            }

            .main-nav a {
                font-size: 13px;
            }
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="nav-wrap">
            <a href="/hotel/index.php" class="brand">
                <span class="brand-mark">✿</span>
                <span class="brand-name">Saffron &amp; Sage<small>Modern Indian Restaurant</small></span>
            </a>
            <div class="header-actions">
                <nav class="main-nav">
                    <a href="/hotel/index.php">Home</a>
                    <?php if (isset($_SESSION['id'])): ?>
                        <a href="/hotel/pages/service.php">Menu</a>
                        <a href="/hotel/pages/about.php">About</a>
                        <a href="/hotel/pages/contact.php">Contact</a>
                        <a href="/hotel/pages/my-orders.php">My Order</a>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="/hotel/pages/admin-dashboard.php">Dashboard</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                            data-auth-next="/hotel/pages/service.php">Menu</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                            data-auth-next="/hotel/pages/about.php">About</a>
                        <a href="#" data-bs-toggle="modal" data-bs-target="#authChoiceModal"
                            data-auth-next="/hotel/pages/contact.php">Contact</a>
                    <?php endif; ?>
                </nav>
                <div class="auth-actions">
                    <?php if (isset($_SESSION['id'])): ?>
                        <span class="text-dark">
                            Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </span>
                        <a href="/hotel/pages/logout.php" class="btn btn-danger">Logout</a>
                    <?php else: ?>
                        <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#loginModal">
                            Login
                        </button>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#registerModal">
                            Register
                        </button>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </header>

        <div class="modal fade" id="authChoiceModal" tabindex="-1" aria-labelledby="authChoiceTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title" id="authChoiceTitle">Create an account or log in</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>New to Saffron &amp; Sage? Register. Already have an account? Log in.</p>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-warning" data-auth-mode="register">Register</button>
                            <button type="button" class="btn btn-outline-dark" data-auth-mode="login">Log In</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- REGISTER MODAL -->
    <div class="modal fade" id="registerModal" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-warning">

                    <h5 class="modal-title">Create Account</h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">
                    <p class="text-muted">Create an account with your name, email, and password.</p>
                    <?php if (isset($_GET['existing'])): ?>
                        <div class="alert alert-info">That email is already registered. Please log in.</div>
                    <?php elseif (isset($_GET['register_error'])): ?>
                        <div class="alert alert-danger">Registration failed. Please try again.</div>
                    <?php endif; ?>

                    <form action="/hotel/pages/register.php" method="POST">
                        <input type="hidden" name="next" id="registerNext" value="">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>

                            <input type="text" name="user_name" class="form-control" placeholder="Enter your name" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>

                            <input type="email" name="email" class="form-control" placeholder="Enter your email"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>

                            <input type="password" name="password" class="form-control" placeholder="Create password"
                                minlength="8" required>
                        </div>

                        <button type="submit" class="btn btn-warning w-100">
                            Register
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <!-- LOGIN MODAL -->
    <div class="modal fade" id="loginModal" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header bg-dark text-white">

                    <h5 class="modal-title">User Login</h5>

                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">
                    <p class="text-muted">
                        <?php if ($loginOtpPending): ?>
                            Enter the six-digit code sent to your email to finish logging in.
                        <?php else: ?>
                            After your password is checked, you’ll enter a six-digit code sent to your email.
                        <?php endif; ?>
                    </p>
                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert alert-success">Registration successful. Log in to continue.</div>
                    <?php elseif (isset($_GET['existing'])): ?>
                        <div class="alert alert-info">That email is already registered. Please log in.</div>
                    <?php elseif (isset($_GET['login_error'])): ?>
                        <div class="alert alert-danger">Email or password is incorrect. Please try again.</div>
                    <?php elseif ($loginOtpPending && isset($_GET['otp_sent'])): ?>
                        <div class="alert alert-success">A verification code was sent to your email.</div>
                    <?php elseif ($loginOtpPending && isset($_GET['otp_invalid'])): ?>
                        <div class="alert alert-danger">That code is incorrect. Please try again.</div>
                    <?php elseif (isset($_GET['otp_error'])): ?>
                        <div class="alert alert-danger">
                            <?php
                            $otpError = isset($_GET['otp_error']) && is_string($_GET['otp_error'])
                                ? $_GET['otp_error']
                                : '';
                            if ($otpError === 'mail_config') {
                                echo 'Email OTP is not configured. Add your Gmail address and Google App Password in pages/send_otp.php.';
                            } elseif ($otpError === 'wait') {
                                echo 'Please wait one minute before requesting another code.';
                            } elseif ($otpError === 'expired') {
                                echo 'Your verification code expired. Please try again.';
                            } elseif ($otpError === 'attempts') {
                                echo 'Too many incorrect codes. Please start again.';
                            } elseif ($otpError === 'csrf') {
                                echo 'Your session expired. Reload the page and enter the code again.';
                            } else {
                                echo 'The email code could not be sent. Check the SMTP settings and try again.';
                            }
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($loginOtpPending): ?>
                    <form action="/hotel/pages/verify_otp.php" method="POST">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3">
                            <label class="form-label" for="loginOtp">Verification code</label>
                            <input type="text" inputmode="numeric" autocomplete="one-time-code"
                                pattern="[0-9]{6}" maxlength="6" name="otp" id="loginOtp"
                                class="form-control" placeholder="Enter your six-digit code" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Verify and login</button>
                    </form>
                    <?php else: ?>
                    <form action="/hotel/pages/login.php" method="POST">
                        <input type="hidden" name="next" id="loginNext" value="">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="mb-3">
                            <label class="form-label">Email</label>

                            <input type="email" name="email" class="form-control" placeholder="Enter your email"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>

                            <input type="password" name="password" class="form-control"
                                placeholder="Enter your password" required>
                        </div>

                        <button type="submit" class="btn btn-dark w-100">
                            Login
                        </button>

                    </form>
                    <?php endif; ?>

                </div>

            </div>

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var choiceModal = document.getElementById('authChoiceModal');
            var nextPath = '/hotel/index.php';

            function setNextPath(path) {
                if (typeof path === 'string' && path.indexOf('/hotel/') === 0) {
                    nextPath = path;
                }
                var registerNext = document.getElementById('registerNext');
                var loginNext = document.getElementById('loginNext');
                if (registerNext) {
                    registerNext.value = nextPath;
                }
                if (loginNext) {
                    loginNext.value = nextPath;
                }
            }

            choiceModal.addEventListener('show.bs.modal', function (event) {
                var trigger = event.relatedTarget;
                if (trigger) {
                    setNextPath(trigger.getAttribute('data-auth-next'));
                }
            });

            choiceModal.querySelectorAll('[data-auth-mode]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var targetId = button.getAttribute('data-auth-mode') === 'register'
                        ? 'registerModal'
                        : 'loginModal';

                    choiceModal.addEventListener('hidden.bs.modal', function () {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(targetId)).show();
                    }, { once: true });

                    bootstrap.Modal.getOrCreateInstance(choiceModal).hide();
                });
            });

            var params = new URLSearchParams(window.location.search);
            if (params.get('next')) {
                setNextPath(params.get('next'));
            }

            if (params.get('auth') === 'required') {
                bootstrap.Modal.getOrCreateInstance(choiceModal).show();
            } else if (params.get('login') === '1' || params.get('registered') === '1') {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('loginModal')).show();
            } else if (params.get('register') === '1') {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('registerModal')).show();
            }
        })();
    </script>