<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = "Terms & Conditions";
include 'includes/header.php';
?>

<main class="legal-page">
    <header class="legal-header">
        <h1>Terms & Conditions</h1>
        <p class="legal-updated">Last updated: March 15, 2026</p>
    </header>

    <div class="legal-body">
        <aside class="legal-toc">
            <h3>Jump to section</h3>
            <ul>
                <li><a href="#acceptance">1. Acceptance of Terms</a></li>
                <li><a href="#accounts">2. User Accounts</a></li>
                <li><a href="#orders">3. Orders &amp; Payments</a></li>
                <li><a href="#delivery">4. Delivery Policy</a></li>
                <li><a href="#returns">5. Returns &amp; Refunds</a></li>
                <li><a href="#liability">6. Limitation of Liability</a></li>
                <li><a href="#governing">7. Governing Law</a></li>
            </ul>
        </aside>

        <article class="legal-content">
            <section id="acceptance">
                <h2>1. Acceptance of Terms</h2>
                <p>By accessing or using Daily Groc's services, you agree to be bound by these Terms and Conditions. If you do not agree to these terms, please do not use our services.</p>
                <p>These terms apply to all visitors, users, and others who access or use the Service.</p>
            </section>

            <section id="accounts">
                <h2>2. User Accounts</h2>
                <p>When you create an account with us, you must provide information that is accurate, complete, and current at all times. Failure to do so constitutes a breach of the Terms, which may result in immediate termination of your account on our Service.</p>
                <p>You are responsible for safeguarding the password that you use to access the Service and for any activities or actions under your password.</p>
            </section>

            <section id="orders">
                <h2>3. Orders &amp; Payments</h2>
                <p>By placing an order, you represent that you are at least 18 years old or are accessing the app under the supervision of a parent or guardian. All prices are inclusive of taxes unless stated otherwise.</p>
                <ul>
                    <li>Payments must be made through our approved payment gateways or via Cash on Delivery.</li>
                    <li>Daily Groc reserves the right to refuse or cancel any order for reasons including availability, errors in pricing, or suspected fraud.</li>
                </ul>
            </section>

            <section id="delivery">
                <h2>4. Delivery Policy</h2>
                <p>We aim to deliver your groceries within the estimated time frame shown at checkout. However, delivery times are estimates and not guaranteed.</p>
                <p>You must ensure that a person is available to receive the delivery at the provided address. If no one is available, we may attempt redelivery or cancel the order with a cancellation fee.</p>
            </section>

            <section id="returns">
                <h2>5. Returns &amp; Refunds</h2>
                <p>If you are not satisfied with the quality of any product, you can return it to the delivery partner at the time of delivery. Refunds for prepaid orders will be processed back to the original payment method within 5-7 business days.</p>
            </section>

            <section id="liability">
                <h2>6. Limitation of Liability</h2>
                <p>In no event shall Daily Groc, nor its directors, employees, partners, agents, suppliers, or affiliates, be liable for any indirect, incidental, special, consequential or punitive damages, including without limitation, loss of profits, data, use, goodwill, or other intangible losses.</p>
            </section>

            <section id="governing">
                <h2>7. Governing Law</h2>
                <p>These Terms shall be governed and construed in accordance with the laws of India, without regard to its conflict of law provisions.</p>
                <p>Our failure to enforce any right or provision of these Terms will not be considered a waiver of those rights.</p>
            </section>

            <div style="margin-top: 40px; border-top: 1px solid var(--border); padding-top: 20px;">
                <p>By using Daily Groc, you acknowledge that you have read and understood these Terms and Conditions.</p>
            </div>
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
