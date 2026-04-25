// --- Theme & Color Logic ---
function initTheme() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    initColors();
}

function initColors() {
    const savedColor = localStorage.getItem('primaryColor') || '#10b981';
    setPrimaryColor(savedColor);
}

function setPrimaryColor(color) {
    if (!color) return;
    document.documentElement.style.setProperty('--primary', color);
    
    // Auto-generate variants
    // Light variant (more transparent)
    document.documentElement.style.setProperty('--primary-light', color + '33'); // Slightly higher opacity for visibility
    
    // Dark variant
    const darker = darkenColor(color, 20);
    document.documentElement.style.setProperty('--primary-dark', darker);
    
    // Save to local storage
    localStorage.setItem('primaryColor', color);

    // Apply to UI elements that might not be using CSS variables correctly yet
    const themeMeta = document.querySelector('meta[name="theme-color"]');
    if (themeMeta) themeMeta.setAttribute('content', color);
}

function darkenColor(hex, percent) {
    let r = parseInt(hex.slice(1, 3), 16);
    let g = parseInt(hex.slice(3, 5), 16);
    let b = parseInt(hex.slice(5, 7), 16);

    r = Math.floor(r * (100 - percent) / 100);
    g = Math.floor(g * (100 - percent) / 100);
    b = Math.floor(b * (100 - percent) / 100);

    return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
}

initTheme();



// --- Login Modal Logic ---
function openLoginModal(options = {}) {
    const modal = document.getElementById('loginModal');
    if (options.title) document.getElementById('modalTitle').textContent = options.title;
    if (options.sub) document.getElementById('modalSub').textContent = options.sub;
    modal.classList.add('active');
    
    // Save where we came from if needed
    if (options.redirect) {
        sessionStorage.setItem('authRedirect', options.redirect);
    }
}

function closeLoginModal() {
    document.getElementById('loginModal').classList.remove('active');
}

function switchTab(tab) {
    const tabs = document.querySelectorAll('.modal-tab');
    const loginForm = document.getElementById('loginForm');
    const signupForm = document.getElementById('signupForm');
    const forgotForm = document.getElementById('forgotForm');
    
    // Hide all first
    loginForm.style.display = 'none';
    if (signupForm) signupForm.style.display = 'none';
    if (forgotForm) forgotForm.style.display = 'none';
    
    tabs.forEach(t => t.classList.remove('active'));

    if (tab === 'login') {
        loginForm.style.display = 'block';
        tabs[0].classList.add('active');
        document.getElementById('modalTitle').textContent = 'Welcome Back';
        document.getElementById('modalSub').style.display = 'block';
    } else if (tab === 'signup') {
        if (signupForm) signupForm.style.display = 'block';
        tabs[1].classList.add('active');
        document.getElementById('modalTitle').textContent = 'Join Daily Groc';
        document.getElementById('modalSub').style.display = 'block';
    } else if (tab === 'forgot') {
        if (forgotForm) forgotForm.style.display = 'block';
        document.getElementById('modalTitle').textContent = 'Reset Password';
        document.getElementById('modalSub').style.display = 'none';
    } else if (tab === 'reset') {
        if (resetPassForm) resetPassForm.style.display = 'block';
        document.getElementById('modalTitle').textContent = 'Confirm Reset';
        document.getElementById('modalSub').style.display = 'none';
    }
}

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const btn = input.nextElementSibling;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

// --- Auth Handling ---
function handleSocialAuth(provider) {
    if (provider === 'google') {
        const clientId = typeof GOOGLE_CLIENT_ID !== 'undefined' ? GOOGLE_CLIENT_ID : '';
        if (!clientId || clientId.includes('YOUR_CLIENT_ID')) {
            showToast('Google Client ID not configured!', 'error');
            return;
        }

        google.accounts.id.initialize({
            client_id: clientId,
            callback: handleGoogleResponse
        });
        
        google.accounts.id.prompt(); // Show one tap if available
        
        // Also trigger the standard picker if one-tap is ignored or blocked
        google.accounts.id.renderButton(
            document.getElementById("googleBtnPlaceholder"), // We might need to add this
            { theme: "outline", size: "large" }
        );
    }
}

async function handleGoogleResponse(response) {
    showToast('Verifying Google Account...', 'info');
    
    const formData = new FormData();
    formData.append('id_token', response.credential);

    try {
        const res = await fetch(BASE_URL + 'includes/google_auth_handler.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            showToast(data.msg, 'success');
            setTimeout(() => {
                const redirect = sessionStorage.getItem('authRedirect');
                if (redirect) {
                    sessionStorage.removeItem('authRedirect');
                    location.href = redirect;
                } else {
                    location.reload();
                }
            }, 1000);
        } else {
            showToast(data.msg, 'error');
        }
    } catch (err) {
        showToast('Google Auth failed. Please try again.', 'error');
        console.error(err);
    }
}

async function handleAuth(e, action) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    
    const formData = new FormData(e.target);
    formData.append('action', action);

    // Validation for Signup
    if (action === 'signup') {
        const password = formData.get('password');
        if (password.length < 1) {
            showToast('Please enter a password', 'error');
            return;
        }
    }

    if (action === 'reset_password_otp') {
        const password = formData.get('password');
        const confirm = formData.get('confirm_password');
        if (password !== confirm) {
            showToast('Passwords do not match!', 'error');
            return;
        }
    }

    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Processing...';

    try {
        const res = await fetch(BASE_URL + 'login.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.success) {
            if (data.goto === 'verify') {
                showToast(data.msg, 'success');
                setTimeout(() => {
                    location.href = BASE_URL + 'auth.php?view=verify&email=' + encodeURIComponent(data.email);
                }, 1000);
                return;
            }
            showToast(data.msg || (action === 'login' ? 'Logged in successfully!' : 'Success!'), 'success');
            
            if (action === 'forgot_password') {
                document.getElementById('reset-email-hidden').value = data.email || document.getElementById('forgot-id').value;
                switchTab('reset');
            } else if (action === 'reset_password_otp') {
                setTimeout(() => location.reload(), 1500);
            } else {
                setTimeout(() => {
                    const redirect = sessionStorage.getItem('authRedirect');
                    if (redirect) {
                        sessionStorage.removeItem('authRedirect');
                        location.href = redirect;
                    } else {
                        location.reload();
                    }
                }, 1000);
            }
        } else {
            showToast(data.msg, 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (err) {
        console.error(err);
        showToast(err.message, 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}
// Logout is handled in profile.php or specialized handlers


// --- Cart Helpers ---
function updateCartBadge(count) {
    // 1. Update Main Nav Cart
    let navBadge = document.getElementById('cartBadge');
    const navIcon = document.querySelector('.nav-icon[title="Cart"]');
    if (navIcon) {
        if (!navBadge && count > 0) {
            navBadge = document.createElement('span');
            navBadge.className = 'cart-badge';
            navBadge.id = 'cartBadge';
            navIcon.appendChild(navBadge);
        }
        if (navBadge) {
            if (count > 0) {
                navBadge.textContent = count;
                navBadge.style.animation = 'none';
                void navBadge.offsetWidth;
                navBadge.style.animation = 'badgePop 0.3s ease';
            } else {
                navBadge.remove();
            }
        }
    }

    // 2. Update Mobile/App Header Cart Icons (e.g. category.php)
    const appIcons = document.querySelectorAll('.app-cart-icon');
    appIcons.forEach(icon => {
        let appBadge = icon.querySelector('.app-cart-badge');
        if (!appBadge && count > 0) {
            appBadge = document.createElement('span');
            appBadge.className = 'app-cart-badge';
            icon.appendChild(appBadge);
        }
        if (appBadge) {
            if (count > 0) {
                appBadge.textContent = count;
                appBadge.style.animation = 'none';
                void appBadge.offsetWidth;
                appBadge.style.animation = 'badgePop 0.3s ease';
            } else {
                appBadge.remove();
            }
        }
    });

    // 3. Update any floating FAB badges if they exist
    const fabBadge = document.querySelector('.floating-cart-badge');
    if (fabBadge) {
        if (count > 0) { fabBadge.textContent = count; fabBadge.style.display = 'flex'; }
        else { fabBadge.style.display = 'none'; }
    }
}

async function updateQty(productId, delta) {
    const res = await fetch(BASE_URL + 'includes/cart_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&product_id=${productId}&delta=${delta}`
    });
    const data = await res.json();
    if (data.success) {
        updateCartBadge(data.cartCount);
        // Update all UI instances of this product (Hame, Category, etc.)
        const wrappers = document.querySelectorAll(`#qty-wrapper-${productId}`);
        wrappers.forEach(wrapper => {
            if (data.newQty > 0) {
                wrapper.innerHTML = `
                    <div class="qty-control">
                        <button onclick="event.preventDefault(); updateQty(${productId}, -1)">−</button>
                        <span class="qty-num">${data.newQty}</span>
                        <button onclick="event.preventDefault(); updateQty(${productId}, 1)">+</button>
                    </div>`;
            } else {
                wrapper.innerHTML = `<button class="btn-quick-add" onclick="event.preventDefault(); updateQty(${productId}, 1)">+</button>`;
            }
        });
    }
}

async function quickAdd(productId) {
    await updateQty(productId, 1);
}

// --- Global Toast Notifications ---
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    let icon = 'ℹ️';
    if (type === 'success') icon = '✅';
    if (type === 'error') icon = '❌';
    if (type === 'warning') icon = '⚠️';

    toast.innerHTML = `<span style="font-size:1.2rem;">${icon}</span> <span>${message}</span>`;

    container.appendChild(toast);

    // Auto remove
    setTimeout(() => {
        toast.classList.add('toast-closing');
        toast.addEventListener('animationend', () => toast.remove());
    }, 3000);
}

function focusSearch() {
    const search = document.getElementById('searchInput');
    if (search) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(() => search.focus(), 300);
    }
}

function performSearch() {
    const search = document.getElementById('searchInput');
    if (search && search.value.trim()) {
        location.href = BASE_URL + 'category.php?search=' + encodeURIComponent(search.value.trim());
    }
}

// Global search handling
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            performSearch();
        }
    });

    // Handle search icon click if it exists
    const searchIcon = document.querySelector('.nav-search span');
    if (searchIcon) {
        searchIcon.style.cursor = 'pointer';
        searchIcon.onclick = performSearch;
    }
}

