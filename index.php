<?php
// ============================================================
// FILE: index.php
// PURPOSE: Public home / landing page.
//          Accessible by anyone — no login required.
//          Shows hero section, how-it-works, features, contact, and CTA.
// ============================================================

require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, Font Awesome ?>
    <title>FoundItems | Reunite Lost Belongings</title>
    <meta name="description" content="Help reunite lost items with their owners. Report found items or browse listings in your community.">
</head>
<body>

    <!-- ── Decorative background blobs (CSS animated shapes) ── -->
    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>
    <div class="bg-blob blob-3"></div>

    <!-- ============================================================
         NAVIGATION BAR (Public — no login required)
         Links: Home | Browse | Login | Register
         ============================================================ -->
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-hand-sparkles"></i></div>
            <h3>FoundItems</h3>
        </div>
        <div class="nav-links">
            <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
            <a href="browse.php"><i class="fas fa-search"></i> Browse</a>
            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
        </div>
    </div>

    <!-- ============================================================
         HERO SECTION
         Large banner with headline, description, and two CTA buttons.
         "Get Started" → login.php
         "Browse Items" → browse.php
         ============================================================ -->
    <div class="hero">
        <div class="hero-card">
            <div class="hero-badge">
                <i class="fas fa-heart"></i> Community Driven
            </div>
            <h1>Lost Something?<br>Found Something?</h1>
            <p>Upload found items and help people reconnect with their lost belongings easily and securely. Every item returned brings joy to someone's day.</p>
            <div class="hero-btns">
                <button class="btn btn-primary" onclick="window.location.href='login.php'">
                    <i class="fas fa-rocket"></i> Get Started
                </button>
                <button class="btn btn-secondary" onclick="window.location.href='browse.php'">
                    <i class="fas fa-eye"></i> Browse Items
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         HOW IT WORKS SECTION
         Three numbered steps explaining the process to new visitors.
         ============================================================ -->
    <div class="how-section">
        <h2 class="section-title">How It Works</h2>
        <p class="section-sub">Three simple steps to reunite lost belongings with their owners</p>
        <div class="how-grid">

            <!-- Step 1: Register -->
            <div class="how-step">
                <div class="how-step-num">1</div>
                <div class="how-step-icon"><i class="fas fa-user-plus"></i></div>
                <h4>Register &amp; Login</h4>
                <p>Create a free account in seconds and join our growing community of helpers.</p>
            </div>

            <!-- Step 2: Upload found item -->
            <div class="how-step">
                <div class="how-step-num">2</div>
                <div class="how-step-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                <h4>Upload a Found Item</h4>
                <p>Add photos, a description, and your contact number. Admins review and approve listings quickly.</p>
            </div>

            <!-- Step 3: Owner reconnects -->
            <div class="how-step">
                <div class="how-step-num">3</div>
                <div class="how-step-icon"><i class="fas fa-hands-helping"></i></div>
                <h4>Owner Gets Reunited</h4>
                <p>The rightful owner browses listings, spots their item, and reaches out to reclaim it.</p>
            </div>

        </div>
    </div>

    <!-- ============================================================
         FEATURES SECTION
         Four feature cards highlighting platform benefits.
         ============================================================ -->
    <div class="features">
        <h2 class="features-title">Why Choose FoundItems?</h2>
        <div class="features-grid">

            <!-- Feature 1: Easy Upload -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                <h3>Easy Upload</h3>
                <p>Post found items in seconds with images and detailed descriptions. Simple and intuitive interface.</p>
            </div>

            <!-- Feature 2: Admin Approval -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                <h3>Admin Approval</h3>
                <p>All items are verified to prevent misuse and ensure authenticity of every listing.</p>
            </div>

            <!-- Feature 3: Secure System -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-lock"></i></div>
                <h3>Secure System</h3>
                <p>Your data is protected with industry-standard security. Privacy is our priority.</p>
            </div>

            <!-- Feature 4: Notifications -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-bell"></i></div>
                <h3>Instant Notifications</h3>
                <p>Get notified when someone claims their item or when your listing gets approved.</p>
            </div>

        </div>
    </div>

    <!-- ============================================================
         CONTACT SECTION
         Three contact tiles: Email, Phone/WhatsApp, Availability.
         Values come from SUPPORT_EMAIL and SUPPORT_PHONE in config.php.
         ============================================================ -->
    <div class="contact-section">
        <h2 class="section-title">Contact Us</h2>
        <p class="section-sub">We're here to help — reach out through any of the channels below</p>
        <div class="contact-grid">

            <!-- Email tile -->
            <div class="contact-tile">
                <div class="contact-tile-icon"><i class="fas fa-envelope"></i></div>
                <h4>Email Support</h4>
                <a href="mailto:<?= htmlspecialchars(SUPPORT_EMAIL) ?>"><?= htmlspecialchars(SUPPORT_EMAIL) ?></a>
            </div>

            <!-- Phone tile -->
            <div class="contact-tile">
                <div class="contact-tile-icon"><i class="fas fa-phone-alt"></i></div>
                <h4>Phone / WhatsApp</h4>
                <a href="tel:<?= htmlspecialchars(SUPPORT_PHONE) ?>"><?= htmlspecialchars(SUPPORT_PHONE) ?></a>
            </div>

            <!-- Availability tile -->
            <div class="contact-tile">
                <div class="contact-tile-icon"><i class="fas fa-map-marker-alt"></i></div>
                <h4>Availability</h4>
                <span>Available Online &middot; Nationwide</span>
            </div>

        </div>
    </div>

    <!-- ============================================================
         CALL-TO-ACTION (CTA) SECTION
         Bottom banner encouraging visitors to create an account.
         ============================================================ -->
    <div class="cta-section">
        <h3>Ready to Make a Difference?</h3>
        <p>Join hundreds of community members who are helping reunite lost items every day.</p>
        <a href="register.php" class="btn-cta">
            <i class="fas fa-user-plus"></i> Create Free Account
        </a>
    </div>

    <!-- ── Footer ── -->
    <div class="home-footer">
        <div class="footer-copy">
            &copy; <?= date('Y') ?> FoundItems System &mdash; All rights reserved
        </div>
    </div>

</body>
</html>
