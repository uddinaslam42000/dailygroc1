/**
 * Daily Groc Vendor Simulation Engine
 * Handles Real-time data simulation and LocalStorage persistence
 */

const DG_SIM = {
    // Initial State
    state: {
        profile: {
            name: "John Doe",
            shop_name: "Daily Fresh",
            phone: "+91 9876543210",
            address: "123, Groc Street, Mumbai",
            verify_progress: 25, // percentage
            verify_status: 'PENDING'
        },
        wallet: {
            balance: 1450.00,
            pending_payout: 0.00,
            payouts: []
        },
        products: [
            { id: 1, name: "Fresh Tomatoes", category: "Vegetables", price: 40, stock: 45, image: null },
            { id: 2, name: "Organic Bananas", category: "Fruits", price: 60, stock: 4, image: null },
            { id: 3, name: "Full Cream Milk", category: "Dairy", price: 50, stock: 20, image: null },
            { id: 4, name: "Potato Chips", category: "Snacks", price: 20, stock: 15, image: null },
            { id: 5, name: "Green Tea", category: "Beverages", price: 120, stock: 2, image: null }
        ],
        orders: [
            { id: 101, order_number: "ORD-9981", status: "delivered", total: 450.00, date: new Date(Date.now() - 86400000).toISOString(), items: [] },
            { id: 102, order_number: "ORD-9985", status: "pending", total: 120.00, date: new Date().toISOString(), items: [] }
        ],
        earnings: [
            { id: 1, order_id: "ORD-9981", amount: 450.00, commission: 45.00, net: 405.00, date: new Date(Date.now() - 86400000).toISOString() }
        ],
        notifications: [
            { id: 1, text: "Welcome to Daily Groc!", type: "info", time: new Date().toISOString() }
        ],
        documents: [
            { type: "Shop License", status: "VERIFIED", file: "license.pdf" },
            { type: "Aadhar Card", status: "PENDING", file: null }
        ]
    },

    // Initialization
    init() {
        const stored = localStorage.getItem('dg_sim_data');
        if (stored) {
            this.state = JSON.parse(stored);
        } else {
            this.save();
        }
        this.renderGlobalUI();
        this.initNotificationEvents();
    },

    save() {
        localStorage.setItem('dg_sim_data', JSON.stringify(this.state));
    },

    // Global UI Sync (Top Bar, Sidebar stats)
    renderGlobalUI() {
        // Update Profile
        const topName = document.getElementById('topShopName');
        if (topName) topName.innerText = this.state.profile.shop_name;
        
        const statusBadge = document.getElementById('verifyStatusBadge');
        if (statusBadge) {
            const color = this.state.profile.verify_status === 'VERIFIED' ? '#2ecc71' : '#f1c40f';
            const bg = this.state.profile.verify_status === 'VERIFIED' ? 'rgba(46, 204, 113, 0.1)' : 'rgba(241, 196, 15, 0.1)';
            statusBadge.innerHTML = `<span class="badge" style="background: ${bg}; color: ${color}; padding: 2px 6px; font-size: 0.6rem;">${this.state.profile.verify_status}</span>`;
        }

        // Update Wallet Balance in Navbar if exists
        const balEls = document.querySelectorAll('.sync-wallet-balance');
        balEls.forEach(el => el.innerText = '₹' + this.state.wallet.balance.toLocaleString());

        // Update Notifications
        this.updateNotifBadge();
    },

    // Notification Logic
    initNotificationEvents() {
        const bell = document.getElementById('notifBell');
        const dropdown = document.getElementById('notifDropdown');
        if (bell && dropdown) {
            bell.onclick = (e) => {
                e.stopPropagation();
                dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
            };
            document.addEventListener('click', () => dropdown.style.display = 'none');
        }

        const clearBtn = document.getElementById('clearNotifs');
        if (clearBtn) {
            clearBtn.onclick = () => {
                this.state.notifications = [];
                this.save();
                this.updateNotifBadge();
            };
        }
    },

    addNotification(text, type = 'info') {
        const notif = {
            id: Date.now(),
            text,
            type,
            time: new Date().toISOString()
        };
        this.state.notifications.unshift(notif);
        this.save();
        this.updateNotifBadge();
        this.showToast(text, type);
    },

    updateNotifBadge() {
        const badge = document.getElementById('notifBadge');
        const list = document.getElementById('notifList');
        if (!badge || !list) return;

        const count = this.state.notifications.length;
        badge.style.display = count > 0 ? 'flex' : 'none';
        badge.innerText = count;

        if (count === 0) {
            list.innerHTML = '<div style="text-align: center; color: #64748b; padding: 20px; font-size: 0.85rem;">No new notifications</div>';
        } else {
            list.innerHTML = this.state.notifications.map(n => `
                <div style="padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">
                    <div style="font-size: 0.85rem; color: #e2e8f0;">${n.text}</div>
                    <div style="font-size: 0.7rem; color: #64748b; margin-top: 5px;">${this.timeAgo(n.time)}</div>
                </div>
            `).join('');
        }
    },

    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        const color = type === 'success' ? '#2ecc71' : (type === 'error' ? '#ef4444' : '#3498db');
        toast.style.cssText = `
            position: fixed; bottom: 80px; right: 20px; 
            background: #1e293b; color: white; padding: 12px 24px; 
            border-radius: 12px; border-left: 4px solid ${color};
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 9999;
            transform: translateY(100px); transition: 0.4s;
            display: flex; align-items: center; gap: 12px; font-size: 0.9rem;
        `;
        toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}" style="color:${color}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.style.transform = 'translateY(0)', 100);
        setTimeout(() => {
            toast.style.transform = 'translateY(100px)';
            setTimeout(() => toast.remove(), 400);
        }, 4000);
    },

    timeAgo(dateParam) {
        const date = typeof dateParam === 'object' ? dateParam : new Date(dateParam);
        const today = new Date();
        const seconds = Math.round((today - date) / 1000);
        const minutes = Math.round(seconds / 60);
        if (seconds < 60) return 'Just now';
        if (minutes < 60) return `${minutes}m ago`;
        const hours = Math.round(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        return date.toLocaleDateString();
    },

    // Simulation Handlers
    simulateOrder() {
        const id = Math.floor(Math.random() * 9000) + 1000;
        const total = (Math.random() * 500 + 50).toFixed(2);
        const newOrder = {
            id: id,
            order_number: "ORD-" + id,
            status: "pending",
            total: parseFloat(total),
            date: new Date().toISOString(),
            items: [this.state.products[0]]
        };
        this.state.orders.unshift(newOrder);
        this.addNotification(`New Order #${newOrder.order_number} Received!`, 'info');
        this.save();
        if (typeof renderOrders === 'function') renderOrders();
        // Ring sound
        const sound = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
        sound.play().catch(e => {});
    }
};

// Start Simulator
document.addEventListener('DOMContentLoaded', () => DG_SIM.init());
