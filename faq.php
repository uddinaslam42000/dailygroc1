<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = "Help Center / FAQ";
$pageDesc = "Find answers to frequently asked questions about orders, delivery, payments, and more at Daily Groc.";
include 'includes/header.php';
?>

<main class="help-page">
    <!-- Help Hero -->
    <section class="help-hero" style="background: linear-gradient(rgba(16, 185, 129, 0.9), rgba(5, 150, 105, 0.9)), url('<?= BASE_URL ?>images/help_hero.png') center/cover;">
        <div class="container anim-up">
            <h1>Help Center</h1>
            <p>How can we help you today?</p>
            
            <div class="faq-search-wrapper">
                <div class="faq-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="faqSearch" placeholder="Search for answers (e.g., 'delivery fee', 'cancel order')...">
                </div>
            </div>
            
            <div class="help-quick-links">
                <span>Popular:</span>
                <button onclick="document.getElementById('faqSearch').value='delivery'; document.getElementById('faqSearch').dispatchEvent(new Event('input'))">Delivery Time</button>
                <button onclick="document.getElementById('faqSearch').value='payment'; document.getElementById('faqSearch').dispatchEvent(new Event('input'))">Payment Options</button>
                <button onclick="document.getElementById('faqSearch').value='return'; document.getElementById('faqSearch').dispatchEvent(new Event('input'))">Refunds</button>
            </div>
        </div>
    </section>

    <!-- Help Categories -->
    <section class="help-categories section">
        <div class="container">
            <div class="faq-chips">
                <div class="faq-chip active" data-category="all">
                    <span class="chip-icon">🏠</span>
                    All Topics
                </div>
                <div class="faq-chip" data-category="orders">
                    <span class="chip-icon">🛍️</span>
                    Orders
                </div>
                <div class="faq-chip" data-category="rewards">
                    <span class="chip-icon">🎁</span>
                    Rewards & Referrals
                </div>
                <div class="faq-chip" data-category="payments">
                    <span class="chip-icon">💳</span>
                    Payments
                </div>
                <div class="faq-chip" data-category="returns">
                    <span class="chip-icon">🔄</span>
                    Returns
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ List -->
    <section class="faq-content-section section bg-light">
        <div class="container">
            <div class="faq-list" id="faqList">
                <!-- Orders -->
                <div class="faq-item anim-up" data-category="orders">
                    <button class="faq-question">
                        <span>How do I track my active order?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>You can track your order in real-time from the "My Profile" > "Orders" page. Our live tracking system shows you exactly where your rider is once your order is out for delivery.</p>
                    </div>
                </div>
                <div class="faq-item anim-up" data-category="orders" style="animation-delay: 0.05s;">
                    <button class="faq-question">
                        <span>What happens if an item I ordered is out of stock?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>If an item becomes unavailable after you've placed your order, our personal shoppers will either call you for a replacement or we will automatically refund the amount for that item to your original payment method.</p>
                    </div>
                </div>
                <div class="faq-item anim-up" data-category="orders" style="animation-delay: 0.1s;">
                    <button class="faq-question">
                        <span>Do you offer bulk ordering for businesses?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Yes! For bulk or corporate orders, please contact our business support team at <strong>partners@dailygroc.com</strong> for special pricing and dedicated delivery schedules.</p>
                    </div>
                </div>

                <!-- Rewards & Referrals -->
                <div class="faq-item anim-up" data-category="rewards" style="animation-delay: 0.1s;">
                    <button class="faq-question">
                        <span>How do I earn and use Daily Groc Points?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>You earn <strong>1 Point for every ₹10</strong> spent on our platform. These points are automatically added to your wallet after a successful delivery and can be redeemed as a discount on your next order at the checkout page.</p>
                    </div>
                </div>
                <div class="faq-item anim-up" data-category="rewards" style="animation-delay: 0.15s;">
                    <button class="faq-question">
                        <span>How does the 'Refer & Earn' program work?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Share your unique referral link (found in your Profile) with friends. When they place their first order above ₹300, <strong>you get ₹50</strong> in your Daily Groc wallet and they get a 10% discount on their first purchase!</p>
                    </div>
                </div>

                <!-- Payments -->
                <div class="faq-item anim-up" data-category="payments" style="animation-delay: 0.25s;">
                    <button class="faq-question">
                        <span>How long does a refund take?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>Refunds are initiated immediately upon cancellation or item removal. For UPI and wallet payments, it usually reflects within <strong>24-48 hours</strong>. For credit/debit cards, it may take 5-7 business days depending on your bank.</p>
                    </div>
                </div>
                
                <!-- Returns -->
                <div class="faq-item anim-up" data-category="returns" style="animation-delay: 0.3s;">
                    <button class="faq-question">
                        <span>What if I receive a damaged product?</span>
                        <i class="fas fa-plus"></i>
                    </button>
                    <div class="faq-answer">
                        <p>We take quality very seriously. If you receive a damaged or expired product, you can either return it to the rider immediately or raise a ticket within <strong>24 hours</strong> through our app's support section for a full refund or replacement.</p>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div id="faqEmpty" class="faq-empty-state" style="display:none;">
                <div class="empty-icon">🔍</div>
                <h3>No results found</h3>
                <p>We couldn't find any answers matching your search. Try different keywords or reach out to us.</p>
                <a href="mailto:support@dailygroc.com" class="btn btn-primary">Contact Support</a>
            </div>
        </div>
    </section>

    <!-- Still Need Help? -->
    <section class="help-footer-box section">
        <div class="container">
            <div class="support-card anim-up">
                <div class="support-content">
                    <h2>Still have questions?</h2>
                    <p>Can't find the answer you're looking for? Our support team is available 24/7 to assist you with any queries.</p>
                    <div class="support-actions">
                        <a href="mailto:support@dailygroc.com" class="btn btn-white"><i class="fas fa-envelope"></i> Email Us</a>
                        <a href="https://wa.me/919395346870" class="btn btn-whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp Us</a>
                    </div>
                </div>
                <div class="support-visual">
                    <img src="https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?q=80&w=600" alt="Customer Support">
                </div>
            </div>
        </div>
    </section>
</main>

<style>
.help-page {
    background: var(--bg);
    min-height: 100vh;
}

.container {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 24px;
}

/* Hero Section */
.help-hero {
    padding: 100px 0 120px;
    text-align: center;
    color: white;
    border-radius: 0 0 50px 50px;
    margin-bottom: -40px;
    position: relative;
    z-index: 2;
}

.help-hero h1 {
    font-size: 3.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
}

.help-hero p {
    font-size: 1.25rem;
    opacity: 0.9;
    font-weight: 500;
    margin-bottom: 40px;
}

.faq-search-wrapper {
    max-width: 600px;
    margin: 0 auto;
}

.faq-search {
    background: var(--bg-card);
    padding: 20px 30px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--border);
}

.faq-search i {
    color: var(--primary);
    font-size: 1.25rem;
}

.faq-search input {
    border: none;
    outline: none;
    width: 100%;
    font-size: 1.1rem;
    font-weight: 500;
    background: transparent;
    color: var(--text);
}

.help-quick-links {
    margin-top: 24px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.help-quick-links span {
    font-size: 0.9rem;
    opacity: 0.8;
}

.help-quick-links button {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    padding: 6px 16px;
    border-radius: 50px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: var(--transition);
    backdrop-filter: blur(5px);
}

.help-quick-links button:hover {
    background: white;
    color: var(--primary);
}

/* Category Chips */
.help-categories {
    padding-bottom: 20px;
    position: relative;
    z-index: 3;
}

.faq-chips {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}

.faq-chip {
    background: var(--bg-card);
    padding: 16px 24px;
    border-radius: 16px;
    font-weight: 700;
    font-size: 0.95rem;
    color: var(--text);
    cursor: pointer;
    transition: var(--transition);
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: var(--shadow-sm);
}

.faq-chip:hover {
    transform: translateY(-5px);
    border-color: var(--primary);
    color: var(--primary);
}

.faq-chip.active {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.chip-icon {
    font-size: 1.25rem;
}

/* FAQ List */
.faq-content-section {
    padding: 60px 0 100px;
}

.faq-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.faq-item {
    background: var(--bg-card);
    border-radius: 20px;
    border: 1px solid var(--border);
    overflow: hidden;
    transition: var(--transition);
}

.faq-question {
    width: 100%;
    padding: 24px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--bg-card);
    border: none;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text);
    text-align: left;
    cursor: pointer;
    transition: var(--transition);
    border-radius: 20px;
}

.faq-question:hover {
    background: var(--primary-light);
    color: var(--primary);
}

.faq-question i {
    font-size: 0.9rem;
    color: var(--text-muted);
    transition: transform 0.3s ease;
}

.faq-item.active .faq-question i {
    transform: rotate(45deg);
    color: var(--primary);
}

.faq-item.active {
    border-color: var(--primary-light);
    box-shadow: var(--shadow-md);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: all 0.4s ease;
    background: var(--bg-card);
}

.faq-item.active .faq-answer {
    max-height: 500px;
    padding: 0 30px 24px;
}

.faq-answer p {
    color: var(--text-muted);
    font-size: 1.05rem;
    line-height: 1.7;
}

.faq-answer ul {
    margin-top: 15px;
    padding-left: 20px;
    color: var(--text-muted);
}

.faq-answer li {
    margin-bottom: 8px;
}

/* Empty State */
.faq-empty-state {
    text-align: center;
    padding: 60px 0;
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 20px;
}

.faq-empty-state h3 {
    font-size: 1.5rem;
    margin-bottom: 12px;
}

.faq-empty-state p {
    color: var(--text-muted);
    margin-bottom: 24px;
}

/* Support Card */
.support-card {
    background: linear-gradient(135deg, var(--text) 0%, #1e293b 100%);
    border-radius: 30px;
    padding: 60px;
    color: white;
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 40px;
    align-items: center;
    overflow: hidden;
    position: relative;
}

.support-content h2 {
    font-size: 2.2rem;
    margin-bottom: 16px;
}

.support-content p {
    font-size: 1.1rem;
    opacity: 0.8;
    margin-bottom: 32px;
    line-height: 1.6;
}

.support-actions {
    display: flex;
    gap: 16px;
}

.btn-white {
    background: white;
    color: var(--text);
}

.btn-whatsapp {
    background: #25d366;
    color: white;
}

.support-visual {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 200px;
}

.support-visual img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Animations */
.anim-up { animation: fadeInUp 0.8s ease backwards; }

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Responsive */
@media (max-width: 768px) {
    .help-hero h1 { font-size: 2.5rem; }
    .help-hero { border-radius: 0 0 30px 30px; }
    .support-card { grid-template-columns: 1fr; padding: 40px 32px; text-align: center; }
    .support-actions { flex-direction: column; }
    .support-visual { display: none; }
    .faq-question { font-size: 1rem; padding: 20px 24px; }
    .faq-chip { padding: 12px 18px; font-size: 0.85rem; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const faqItems = document.querySelectorAll('.faq-item');
    const searchInput = document.getElementById('faqSearch');
    const chips = document.querySelectorAll('.faq-chip');
    const emptyState = document.getElementById('faqEmpty');
    const faqList = document.getElementById('faqList');

    // Accordion Logic
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', () => {
            const isActive = item.classList.contains('active');
            
            // Close all others
            faqItems.forEach(i => i.classList.remove('active'));
            
            // Toggle current if it wasn't active
            if (!isActive) {
                item.classList.add('active');
            }
        });
    });

    // Search & Filter Helper
    function filterFAQs() {
        const term = searchInput.value.toLowerCase();
        const activeChip = document.querySelector('.faq-chip.active');
        const category = activeChip ? activeChip.dataset.category : 'all';
        let count = 0;

        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question').textContent.toLowerCase();
            const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
            const itemCat = item.dataset.category;
            
            const matchesSearch = question.includes(term) || answer.includes(term);
            const matchesCategory = category === 'all' || itemCat === category;

            if (matchesSearch && matchesCategory) {
                item.style.display = 'block';
                count++;
            } else {
                item.style.display = 'none';
            }
        });

        emptyState.style.display = count === 0 ? 'block' : 'none';
        faqList.style.display = count === 0 ? 'none' : 'flex';
    }

    // Search Listening
    searchInput.addEventListener('input', filterFAQs);

    // Category Chips Listening
    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            chips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            filterFAQs();
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
