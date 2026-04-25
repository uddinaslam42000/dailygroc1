    <footer style="margin-top: 50px; text-align: center; color: #64748b; font-size: 0.85rem; padding-bottom: 20px;">
        <p>&copy; <?= date('Y') ?> Daily Groc Merchant Panel. All rights reserved.</p>
    </footer>
</main>

<script src="js/simulator.js"></script>
<script>
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('toggleSidebar');
    const openMobileMenu = document.getElementById('openMobileMenu');
    const sidebar = document.getElementById('sidebar');

    const toggleFn = () => {
        sidebar.classList.toggle('active');
        sidebarOverlay.classList.toggle('active');
    };

    toggleBtn.addEventListener('click', toggleFn);
    if (openMobileMenu) openMobileMenu.addEventListener('click', toggleFn);

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 991 && sidebar.classList.contains('active') && !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        }
    });

    sidebarOverlay.addEventListener('click', () => {
        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth <= 991) {
            toggleBtn.style.display = 'block';
        } else {
            toggleBtn.style.display = 'none';
            sidebar.classList.remove('active');
        }
    });
    // --- Real-time Order Notification ---
    let lastPendingCount = localStorage.getItem('lastPendingCount') || 0;
    const notificationSound = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');

    function checkOrders() {
        fetch('ajax/check_orders.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const currentCount = data.pending_count;
                    
                    // If current pending is more than last seen, ring!
                    if (currentCount > lastPendingCount) {
                        notificationSound.play().catch(e => console.log('Audio play blocked: ', e));
                        
                        // Push Desktop Notification if possible
                        if ("Notification" in window && Notification.permission === "granted") {
                            new Notification("New Order Received!", {
                                body: `You have ${currentCount} pending orders.`,
                                icon: '../assets/img/logo.png'
                            });
                        } else {
                            // Standard alert as fallback
                            // alert("New Order Received!");
                        }
                    }
                    
                    lastPendingCount = currentCount;
                    localStorage.setItem('lastPendingCount', currentCount);
                }
            })
            .catch(err => console.error('Order Poll Error:', err));
    }

    // Request permissions for desktop notifications
    if ("Notification" in window && Notification.permission === "default") {
        Notification.requestPermission();
    }

    // Poll every 10 seconds
    setInterval(checkOrders, 10000);
    // Initial check
    checkOrders();
</script>
</body>
</html>
