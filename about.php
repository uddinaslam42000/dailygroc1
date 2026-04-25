<?php
$pageTitle = 'About Us';
$pageDesc = 'Learn about Daily Groc, our mission, story, and the values that drive us to deliver the freshest groceries to your home.';
require_once __DIR__ . '/includes/header.php';
?>

<main class="about-page">
    <!-- Hero Section -->
    <section class="about-hero" style="background: linear-gradient(rgba(16, 185, 129, 0.8), rgba(5, 150, 105, 0.8)), url('<?= BASE_URL ?>images/about_hero.png') center/cover;">
        <div class="container anim-up">
            <h1>About Daily Groc</h1>
            <p>Your Daily Grocery, Delivered with Care.</p>
            <div class="hero-tagline">We bring farm-fresh goodness straight to your doorstep.</div>
        </div>
    </section>

    <!-- Our Story Section -->
    <section class="about-story section">
        <div class="container">
            <div class="story-grid">
                <div class="story-content anim-left">
                    <h2 class="section-title">Our Story</h2>
                    <p>Daily Groc started with a simple idea: to make grocery shopping effortless, fresh, and reliable. Since 2025, we’ve been connecting local farmers and trusted brands with families across the city. What began as a small vision to solve delivery delays has grown into a community platform dedicated to quality and speed.</p>
                    <p>We believe that everyone deserves access to the freshest produce without the hassle of crowded markets. That’s why we built Daily Groc—to bridge the gap between fresh food and your kitchen, ensuring that quality is never compromised for convenience.</p>
                </div>
                <div class="story-image anim-right">
                    <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=1200" alt="Fresh Groceries" class="rounded-lg shadow-md">
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Values -->
    <section class="about-mission section bg-light">
        <div class="container">
            <div class="mission-grid">
                <div class="mission-item anim-up">
                    <div class="icon-box">🎯</div>
                    <h3>Our Mission</h3>
                    <p>To revolutionize the grocery shopping experience by providing lightning-fast delivery of premium quality products while supporting local agriculture and sustainable practices.</p>
                </div>
                <div class="mission-item anim-up" style="animation-delay: 0.1s;">
                    <div class="icon-box">💎</div>
                    <h3>Core Values</h3>
                    <ul class="values-list">
                        <li><strong>Freshness:</strong> We never settle for anything less than peak quality.</li>
                        <li><strong>Reliability:</strong> Your orders, on time, every time.</li>
                        <li><strong>Community:</strong> Empowering local producers and caring for our customers.</li>
                        <li><strong>Innovation:</strong> Using technology to simplify your daily life.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="about-why section">
        <div class="container text-center">
            <h2 class="section-title">Why Choose Us</h2>
            <div class="benefit-cards">
                <div class="benefit-card anim-up">
                    <div class="benefit-icon">🌿</div>
                    <h4>Fresh Produce</h4>
                    <p>Sourced daily from chosen farms to your kitchen.</p>
                </div>
                <div class="benefit-card anim-up" style="animation-delay: 0.1s;">
                    <div class="benefit-icon">🚀</div>
                    <h4>Fast Delivery</h4>
                    <p>Experience ultra-fast doorstep delivery within minutes.</p>
                </div>
                <div class="benefit-card anim-up" style="animation-delay: 0.2s;">
                    <div class="benefit-icon">🔒</div>
                    <h4>Secure Payments</h4>
                    <p>Multiple safe and encrypted payment options available.</p>
                </div>
                <div class="benefit-card anim-up" style="animation-delay: 0.3s;">
                    <div class="benefit-icon">🎧</div>
                    <h4>24/7 Support</h4>
                    <p>Our dedicated team is always here to help you.</p>
                </div>
            </div>
        </div>
    </section>


    <!-- Contact Information -->
    <section class="about-contact section">
        <div class="container">
            <div class="contact-box anim-up">
                <h2 class="section-title">Get in Touch</h2>
                <p>Have questions or want to partner with us? Reach out anytime!</p>
                
                <div class="contact-info-grid">
                    <a href="mailto:support@dailygroc.com" class="contact-method">
                        <div class="c-icon"><i class="fas fa-envelope"></i></div>
                        <div>
                            <span>Email Us</span>
                            <strong>support@dailygroc.com</strong>
                        </div>
                    </a>
                    <a href="https://wa.me/919395346870" target="_blank" class="contact-method">
                        <div class="c-icon"><i class="fab fa-whatsapp"></i></div>
                        <div>
                            <span>WhatsApp Support</span>
                            <strong>+91 93953 46870</strong>
                        </div>
                    </a>
                </div>
                

            </div>
        </div>
    </section>
</main>

<style>
.about-page {
    overflow-x: hidden;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
}

.about-hero {
    padding: 100px 0;
    text-align: center;
    color: white;
    margin-bottom: 0;
}

.about-hero h1 {
    font-size: 3.5rem;
    font-weight: 800;
    margin-bottom: 1rem;
    line-height: 1.1;
}

.about-hero p {
    font-size: 1.5rem;
    font-weight: 600;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.hero-tagline {
    font-size: 1.1rem;
    background: rgba(255, 255, 255, 0.2);
    display: inline-block;
    padding: 8px 20px;
    border-radius: 50px;
    backdrop-filter: blur(10px);
}

.section {
    padding: 80px 0;
}

.bg-light {
    background-color: var(--bg);
}

.section-title {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 32px;
    position: relative;
    display: inline-block;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60px;
    height: 4px;
    background: var(--primary);
    border-radius: 2px;
}

.text-center .section-title::after {
    left: 50%;
    transform: translateX(-50%);
}

.story-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
}

.story-content p {
    font-size: 1.1rem;
    color: var(--text-muted);
    margin-bottom: 24px;
    line-height: 1.8;
}

.rounded-lg { border-radius: var(--radius-lg); }
.shadow-md { box-shadow: var(--shadow-md); }

.mission-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
}

.mission-item {
    background: var(--bg-card);
    padding: 40px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border-light);
}

.icon-box {
    font-size: 2.5rem;
    margin-bottom: 20px;
}

.mission-item h3 {
    font-size: 1.5rem;
    margin-bottom: 16px;
    color: var(--primary);
}

.values-list {
    list-style: none;
    padding: 0;
}

.values-list li {
    margin-bottom: 12px;
    padding-left: 28px;
    position: relative;
    color: var(--text-muted);
}

.values-list li::before {
    content: '✓';
    position: absolute;
    left: 0;
    color: var(--primary);
    font-weight: 800;
}

.benefit-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 24px;
    margin-top: 40px;
}

.benefit-card {
    background: var(--bg-card);
    padding: 32px;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-light);
    transition: var(--transition);
}

.benefit-card:hover {
    transform: translateY(-10px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-light);
}

.benefit-icon {
    font-size: 3rem;
    margin-bottom: 16px;
}

.benefit-card h4 {
    margin-bottom: 12px;
    font-size: 1.25rem;
}


.contact-box {
    background: var(--bg-card);
    padding: 60px;
    border-radius: var(--radius-xl);
    border: 1px solid var(--border-light);
    box-shadow: var(--shadow-lg);
    text-align: center;
}

.contact-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    margin: 40px 0;
}

.contact-method {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 24px;
    background: var(--bg);
    border-radius: var(--radius-md);
    text-align: left;
    transition: var(--transition);
}

.contact-method:hover {
    background: var(--primary-light);
    transform: scale(1.02);
}

.c-icon {
    width: 54px;
    height: 54px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--primary);
    box-shadow: var(--shadow-sm);
}

.contact-method span {
    display: block;
    font-size: 0.85rem;
    color: var(--text-muted);
    font-weight: 600;
}

.contact-method strong {
    font-size: 1.1rem;
    color: var(--text);
}


/* Animations */
.anim-up { animation: fadeInUp 0.8s ease backwards; }
.anim-left { animation: fadeInLeft 0.8s ease backwards; }
.anim-right { animation: fadeInRight 0.8s ease backwards; }

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeInLeft {
    from { opacity: 0; transform: translateX(-30px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes fadeInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

/* Responsive */
@media (max-width: 1024px) {
    .about-hero h1 { font-size: 2.8rem; }
}

@media (max-width: 768px) {
    .story-grid, .mission-grid, .contact-info-grid {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    .about-hero { padding: 60px 0; }
    .about-hero h1 { font-size: 2.2rem; }
    .section { padding: 48px 0; }
    .contact-box { padding: 32px; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
