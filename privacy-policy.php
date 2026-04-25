<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = "Privacy Policy";
include 'includes/header.php';
?>

<main class="legal-page">
    <header class="legal-header">
        <h1>Privacy Policy</h1>
        <p class="legal-updated">Last updated: March 15, 2026</p>
    </header>

    <div class="legal-body">
        <aside class="legal-toc">
            <h3>Jump to section</h3>
            <ul>
                <li><a href="#collection">1. Information We Collect</a></li>
                <li><a href="#usage">2. How We Use Information</a></li>
                <li><a href="#sharing">3. Data Sharing</a></li>
                <li><a href="#security">4. Data Security</a></li>
                <li><a href="#cookies">5. Cookies & Tracking</a></li>
                <li><a href="#rights">6. Your Rights</a></li>
                <li><a href="#contact">7. Contact Us</a></li>
            </ul>
        </aside>

        <article class="legal-content">
            <section id="collection">
                <h2>1. Information We Collect</h2>
                <p>Welcome to Daily Groc. We are committed to protecting your personal information and your right to privacy. This privacy policy describes how we collect, use, and protect your information when you use our app.</p>
                <p>We collect personal information that you voluntarily provide to us when you register on the app, express an interest in obtaining information about us or our products and services, or otherwise when you contact us.</p>
                <ul>
                    <li>Personal Info: Name, email address, phone number, and delivery address.</li>
                    <li>Order History: Details of products you've purchased and your preferences.</li>
                    <li>Device Info: IP address, browser type, and operating system.</li>
                </ul>
            </section>

            <section id="usage">
                <h2>2. How We Use Your Information</h2>
                <p>We use personal information collected via our app for a variety of business purposes described below:</p>
                <ul>
                    <li>To facilitate account creation and logon process.</li>
                    <li>To deliver products and services you've ordered.</li>
                    <li>To send administrative information to you.</li>
                    <li>To fulfill and manage your orders.</li>
                    <li>To send you marketing and promotional communications.</li>
                </ul>
            </section>

            <section id="sharing">
                <h2>3. Will Your Information Be Shared?</h2>
                <p>We only share information with your consent, to comply with laws, to provide you with services, to protect your rights, or to fulfill business obligations.</p>
                <p>Specifically, we share your delivery address and phone number with our delivery partners to ensure your order reaches you safely.</p>
            </section>

            <section id="security">
                <h2>4. Data Security</h2>
                <p>We use administrative, technical, and physical security measures to help protect your personal information. While we have taken reasonable steps to secure the personal information you provide to us, please be aware that despite our efforts, no security measures are perfect or impenetrable.</p>
            </section>

            <section id="cookies">
                <h2>5. Cookies and Tracking</h2>
                <p>We may use cookies and similar tracking technologies to access or store information. Most Web browsers are set to accept cookies by default. If you prefer, you can usually choose to set your browser to remove cookies and to reject cookies.</p>
            </section>

            <section id="rights">
                <h2>6. Your Rights</h2>
                <p>You have the right to access, update, or delete the information we have on you. Whenever made possible, you can access, update or request deletion of your Personal Data directly within your account settings section.</p>
            </section>

            <section id="contact">
                <h2>7. Contact Us</h2>
                <p>If you have questions or comments about this policy, you may email us at <strong>privacy@dailygroc.com</strong> or by post to:</p>
                <p>Daily Groc HQ<br>
                Barpeta,<br>
                Assam, 781301<br>
                India</p>
            </section>
        </article>
    </div>
</main>

<script>
// Smooth scroll for TOC
document.querySelectorAll('.legal-toc a').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href')).scrollIntoView({
            behavior: 'smooth'
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
