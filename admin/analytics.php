<?php
$pageTitle = 'Sales Analytics';
require_once __DIR__ . '/includes/header.php';
?>

<div class="analytics-container anim-up">
    <!-- Filters & Actions -->
    <div class="dashboard-controls anim-up">
        <div class="filter-group">
            <div class="filter-item">
                <label>Period</label>
                <select id="dateRange" class="analytics-select">
                    <option value="today">Today</option>
                    <option value="7days">Last 7 Days</option>
                    <option value="30days" selected>Last 30 Days</option>
                    <option value="thismonth">This Month</option>
                    <option value="90days">Last 90 Days</option>
                    <option value="alltime">All Time (100 Yrs)</option>
                    <option value="custom">Custom Range</option>
                </select>
            </div>
            <div id="custom-date-inputs" class="filter-item" style="display: none; flex-direction: row; gap: 8px;">
                <div class="filter-sub">
                    <label>From</label>
                    <input type="date" id="startDate" class="analytics-input">
                </div>
                <div class="filter-sub">
                    <label>To</label>
                    <input type="date" id="endDate" class="analytics-input">
                </div>
            </div>
            <button onclick="fetchAnalytics(true)" class="btn-refresh" title="Refresh Data">
                <span class="icon">🔄</span>
            </button>
            <div class="live-indicator">
                <span class="pulse"></span>
                <span>Live Data</span>
            </div>
        </div>
        <div class="action-group">
            <div class="dropdown">
                <button class="btn btn-outline btn-icon" onclick="toggleDropdown('exportDropdown')">
                    <span>📤 Export</span>
                </button>
                <div id="exportDropdown" class="dropdown-content">
                    <a href="javascript:void(0)" onclick="exportData('csv')">CSV Spreadsheet</a>
                    <a href="javascript:void(0)" onclick="exportData('pdf')">PDF Report</a>
                    <a href="javascript:void(0)" onclick="exportData('image')">Dashboard Image</a>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Cards Section -->
    <div class="kpi-grid">
        <div class="kpi-card glass-morph">
            <div class="kpi-header">
                <div class="kpi-icon orders">🛒</div>
                <div class="kpi-trend" id="trend-orders">--%</div>
            </div>
            <div class="kpi-body">
                <h3 id="kpi-orders">0</h3>
                <p>Volume of Orders</p>
            </div>
            <div class="kpi-progress"><div class="bar" style="width: 75%; background: #3b82f6;"></div></div>
        </div>

        <div class="kpi-card glass-morph">
            <div class="kpi-header">
                <div class="kpi-icon revenue">💰</div>
                <div class="kpi-trend" id="trend-revenue">--%</div>
            </div>
            <div class="kpi-body">
                <h3 id="kpi-revenue">₹0</h3>
                <p>Gross Merchandise Value</p>
            </div>
            <div class="kpi-progress"><div class="bar" style="width: 65%; background: #10b981;"></div></div>
        </div>

        <div class="kpi-card glass-morph">
            <div class="kpi-header">
                <div class="kpi-icon profit">💎</div>
                <div class="kpi-trend" id="trend-profit">--%</div>
            </div>
            <div class="kpi-body">
                <h3 id="kpi-profit">₹0</h3>
                <p>Yield (Platform Commission)</p>
            </div>
            <div class="kpi-progress"><div class="bar" style="width: 45%; background: #0ea5e9;"></div></div>
        </div>

        <div class="kpi-card glass-morph">
            <div class="kpi-header">
                <div class="kpi-icon network">🏪</div>
                <div class="kpi-trend" id="trend-vendors">--%</div>
            </div>
            <div class="kpi-body">
                <h3 id="kpi-vendors">0</h3>
                <p>Merchant Network density</p>
            </div>
            <div class="kpi-progress"><div class="bar" style="width: 80%; background: #8b5cf6;"></div></div>
        </div>

        <div class="kpi-card glass-morph">
            <div class="kpi-header">
                <div class="kpi-icon users">👥</div>
                <div class="kpi-trend" id="trend-users">--%</div>
            </div>
            <div class="kpi-body">
                <h3 id="kpi-users">0</h3>
                <p>Total User Registry</p>
            </div>
            <div class="kpi-progress"><div class="bar" style="width: 90%; background: #f43f5e;"></div></div>
        </div>
    </div>

    <!-- Main Charts Grid -->
    <div class="charts-grid-main">
        <div class="chart-container-card main-trend">
            <div class="card-header">
                <div class="title-group">
                    <h3>Ecosystem Growth Trend</h3>
                    <p>Comparative flow of revenue vs platform yield</p>
                </div>
                <div class="toggle-group">
                    <button class="toggle-btn active" onclick="setTrendType('revenue', this)">GMV</button>
                    <button class="toggle-btn" onclick="setTrendType('profit', this)">Yield</button>
                    <button class="toggle-btn" onclick="setTrendType('orders', this)">Volume</button>
                </div>
            </div>
            <div class="chart-wrapper">
                <canvas id="mainTrendChart"></canvas>
            </div>
        </div>

        <div class="chart-container-card mini-distribution">
            <div class="card-header">
                <div class="title-group">
                    <h3>Category Performance</h3>
                    <p>Market share distribution</p>
                </div>
            </div>
            <div class="chart-wrapper">
                <canvas id="categoryDistributionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Secondary Charts Row -->
    <div class="charts-grid-secondary">
        <div class="chart-container-card vendor-dist">
            <div class="card-header">
                <div class="title-group">
                    <h3>Merchant Hierarchy</h3>
                    <p>Revenue contribution by vendor</p>
                </div>
            </div>
            <div class="chart-wrapper-small">
                <canvas id="vendorDistributionChart"></canvas>
            </div>
        </div>

        <div class="chart-container-card status-dist">
            <div class="card-header">
                <div class="title-group">
                    <h3>Order Lifecycle Analysis</h3>
                    <p>Fulfillment status distribution</p>
                </div>
            </div>
            <div class="chart-wrapper-small">
                <canvas id="statusDistributionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tier 3: Detailed Data -->
    <div class="data-insights-grid">
        <div class="chart-container-card top-items">
            <div class="card-header">
                <div class="title-group">
                    <h3>Top 10 Selling Products</h3>
                    <p>Based on quantity sold</p>
                </div>
            </div>
            <div class="chart-wrapper">
                <canvas id="topProductsBarChart"></canvas>
            </div>
        </div>

        <div class="table-container-card full-details">
            <div class="card-header">
                <div class="title-group">
                    <h3>Product Performance Details</h3>
                    <p>Deep dive into individual margins</p>
                </div>
                <div class="search-box-mini">
                    <input type="text" id="tableSearch" placeholder="Search product..." onkeyup="filterTable()">
                </div>
            </div>
            <div class="table-scroll">
                <table class="premium-table" id="performanceTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0)">Product ↕</th>
                            <th onclick="sortTable(1)">Category ↕</th>
                            <th onclick="sortTable(2)">Unit</th>
                            <th onclick="sortTable(3)">Qty Sold ↕</th>
                            <th onclick="sortTable(4)">Revenue ↕</th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        <!-- Loaded via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* Dashboard Styling Enhancements */
:root {
    --bg-light: var(--bg);
    --glass: var(--glass);
    --primary-grad: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    --card-shadow: var(--shadow-md);
    --border-soft: 1px solid var(--border);
}

[data-theme="dark"] .kpi-card, 
[data-theme="dark"] .dashboard-controls,
[data-theme="dark"] .chart-container-card,
[data-theme="dark"] .table-container-card {
    background: var(--bg-card) !important;
    border-color: var(--border) !important;
}

[data-theme="dark"] .kpi-body h3,
[data-theme="dark"] .title-group h3,
[data-theme="dark"] .analytics-select,
[data-theme="dark"] .premium-table td {
    color: var(--text) !important;
}

[data-theme="dark"] .analytics-select,
[data-theme="dark"] .analytics-input,
[data-theme="dark"] .btn-refresh {
    background: var(--bg) !important;
    border-color: var(--border) !important;
}

.analytics-container {
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 24px;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
}

/* Controls */
.dashboard-controls {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    background: white;
    padding: 24px;
    border-radius: 20px;
    box-shadow: var(--card-shadow);
    border: var(--border-soft);
}

.filter-group { display: flex; align-items: flex-end; gap: 20px; }
.filter-item { display: flex; flex-direction: column; gap: 8px; }
.filter-item label { font-size: 0.85rem; font-weight: 600; color: #64748b; margin-left: 4px; }

.analytics-select, .analytics-input {
    padding: 10px 16px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    font-size: 0.95rem;
    background: #f8fafc;
    transition: all 0.2s;
    outline: none;
    min-width: 150px;
}
.analytics-select:focus, .analytics-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); background: white; }

.btn-refresh {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}
.btn-refresh:hover { background: #f1f5f9; transform: rotate(180deg); }

/* KPI Cards */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}

.kpi-card {
    background: white;
    border-radius: 24px;
    padding: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: var(--card-shadow);
    border: var(--border-soft);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.kpi-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }

.kpi-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }

.kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
}
.kpi-icon.orders { background: #eff6ff; color: #3b82f6; }
.kpi-icon.revenue { background: #ecfdf5; color: #10b981; }
.kpi-icon.aov { background: #fffbeb; color: #f59e0b; }
.kpi-icon.top-product { background: #f5f3ff; color: #8b5cf6; }

.kpi-trend {
    font-size: 0.8rem;
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: 700;
}
.kpi-trend.up { background: #dcfce7; color: #166534; }
.kpi-trend.down { background: #fee2e2; color: #991b1b; }
.kpi-trend.neutral { background: #f1f5f9; color: #475569; }

.kpi-body h3 { font-size: 1.8rem; font-weight: 800; margin: 0; color: var(--text); letter-spacing: -0.5px; }
.kpi-body p { margin: 4px 0 0; font-size: 0.9rem; color: #64748b; font-weight: 500; }

.kpi-progress { height: 6px; background: #f1f5f9; border-radius: 3px; margin-top: 20px; overflow: hidden; }
.kpi-progress .bar { height: 100%; border-radius: 3px; transition: width 1s cubic-bezier(0.4, 0, 0.2, 1); }

/* Charts Layout */
.charts-grid-main {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
}

.chart-container-card {
    background: white;
    border-radius: 24px;
    padding: 24px;
    box-shadow: var(--card-shadow);
    border: var(--border-soft);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
}

.title-group h3 { font-size: 1.15rem; font-weight: 700; color: var(--text); margin: 0; }
.title-group p { font-size: 0.85rem; color: #64748b; margin: 4px 0 0; }

.toggle-group {
    display: flex;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
}
.toggle-btn {
    padding: 6px 14px;
    border-radius: 8px;
    border: none;
    background: none;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    color: #64748b;
}
.toggle-btn.active { background: white; color: #10b981; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }

.chart-wrapper { position: relative; width: 100%; height: 350px; }

/* Secondary Grid */
.data-insights-grid {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 24px;
}

/* Table Card */
.table-container-card {
    background: white;
    border-radius: 24px;
    padding: 24px;
    box-shadow: var(--card-shadow);
    border: var(--border-soft);
}

.search-box-mini input {
    padding: 8px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    font-size: 0.85rem;
    outline: none;
}

.table-scroll { overflow-x: auto; margin-top: 10px; border-radius: 12px; }
.premium-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
.premium-table th {
    text-align: left;
    padding: 14px 16px;
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    border-bottom: 2px solid #f1f5f9;
    cursor: pointer;
    white-space: nowrap;
}
.premium-table th:hover { background: #f1f5f9; }
.premium-table td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; color: #334155; }
.premium-table tr:hover { background: #fcfdfe; }
.premium-table tr:last-child td { border-bottom: none; }

.truncate { width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Dropdowns */
.dropdown { position: relative; display: inline-block; }
.dropdown-content {
    display: none;
    position: absolute;
    right: 0;
    background-color: white;
    min-width: 160px;
    box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.1);
    z-index: 100;
    border-radius: 12px;
    overflow: hidden;
    margin-top: 8px;
    border: 1px solid #f1f5f9;
}
.dropdown-content a {
    color: #334155;
    padding: 12px 16px;
    text-decoration: none;
    display: block;
    font-size: 0.9rem;
}
.dropdown-content a:hover { background-color: #f8fafc; color: var(--primary); }
.show { display: block; animation: slideIn 0.2s ease-out; }

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.live-indicator {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f0fdf4;
    padding: 8px 16px;
    border-radius: 12px;
    border: 1px solid #dcfce7;
    margin-left: 10px;
}

.live-indicator span:last-child {
    font-size: 0.8rem;
    font-weight: 700;
    color: #16a34a;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.pulse {
    width: 8px;
    height: 8px;
    background: #22c55e;
    border-radius: 50%;
    box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
    animation: pulse-green 2s infinite;
}

@keyframes pulse-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}

@media (max-width: 1200px) {
    .charts-grid-main, .data-insights-grid, .charts-grid-secondary { grid-template-columns: 1fr; }
}

.chart-wrapper-small { position: relative; width: 100%; height: 250px; }
</style>

<script>
let lastData = null;
let trendChart = null;
let categoryChart = null;
let vendorChart = null;
let topBarChart = null;
let statusChart = null;
let currentTrendType = 'revenue';

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    setupDateRangeListeners();
    fetchAnalytics();
    
    // Auto-refresh every 30 seconds for live feel
    setInterval(() => {
        const range = document.getElementById('dateRange').value;
        if (range !== 'custom') {
            fetchAnalytics(false);
        }
    }, 30000);
});

function setupDateRangeListeners() {
    const dr = document.getElementById('dateRange');
    const customInputs = document.getElementById('custom-date-inputs');
    
    dr.addEventListener('change', () => {
        if (dr.value === 'custom') {
            customInputs.style.display = 'flex';
        } else {
            customInputs.style.display = 'none';
            fetchAnalytics();
        }
    });

    // Handle clicks outside dropdowns
    window.onclick = function(event) {
        if (!event.target.matches('.btn-icon') && !event.target.closest('.dropdown')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) {
                    dropdowns[i].classList.remove('show');
                }
            }
        }
    }
}

function toggleDropdown(id) {
    document.getElementById(id).classList.toggle("show");
}

async function fetchAnalytics(withLoading = true) {
    if (withLoading) showLoading();
    
    const range = document.getElementById('dateRange').value;
    let start, end;

    if (range === 'custom') {
        start = document.getElementById('startDate').value;
        end = document.getElementById('endDate').value;
        if (!start || !end) return;
    } else {
        ({ start, end } = calculateDates(range));
    }

    try {
        const response = await fetch(`/admin/api/analytics.php?start_date=${start}&end_date=${end}`);
        if (!response.ok) throw new Error("API returned " + response.status);
        const data = await response.json();
        if (data.error) throw new Error(data.error);
        lastData = data;
        updateUI(data);
    } catch (error) {
        console.error("Dashboard error:", error);
    }
}

function calculateDates(range) {
    let now = new Date();
    let start = new Date();
    let end = new Date();

    switch(range) {
        case 'today': start.setHours(0,0,0,0); break;
        case '7days': start.setDate(now.getDate() - 7); break;
        case '30days': start.setDate(now.getDate() - 30); break;
        case 'thismonth': start.setDate(1); break;
        case '90days': start.setDate(now.getDate() - 90); break;
        case 'alltime': start.setFullYear(now.getFullYear() - 100); break;
    }
    
    return { start: start.toISOString().split('T')[0], end: end.toISOString().split('T')[0] };
}

function updateUI(data) {
    // Update KPIs
    updateKPI('kpi-orders', 'trend-orders', data.kpis.orders.toLocaleString(), data.kpis.trends.orders);
    updateKPI('kpi-revenue', 'trend-revenue', '₹' + parseInt(data.kpis.revenue).toLocaleString(), data.kpis.trends.revenue);
    updateKPI('kpi-profit', 'trend-profit', '₹' + parseInt(data.kpis.profit).toLocaleString(), data.kpis.trends.profit);
    updateKPI('kpi-vendors', 'trend-vendors', data.kpis.vendors.toLocaleString(), data.kpis.trends.vendors);
    updateKPI('kpi-users', 'trend-users', data.kpis.users.toLocaleString(), data.kpis.trends.users);

    // Charts
    initTrendChart(data.trend_data);
    initCategoryChart(data.category_performance);
    initVendorChart(data.vendor_performance);
    initStatusChart(data.status_distribution);
    initTopBarChart(data.top_products);
    
    // Table
    updateTable(data.top_products);
}

function updateKPI(id, trendId, value, trend) {
    document.getElementById(id).textContent = value;
    const trendEl = document.getElementById(trendId);
    if (!trendEl) return;
    
    const icon = trend > 0 ? '↗' : (trend < 0 ? '↘' : '→');
    trendEl.textContent = `${icon} ${Math.abs(trend)}%`;
    trendEl.className = 'kpi-trend ' + (trend > 0 ? 'up' : (trend < 0 ? 'down' : 'neutral'));
}

function initTrendChart(trendData) {
    const ctx = document.getElementById('mainTrendChart').getContext('2d');
    if (trendChart) trendChart.destroy();

    let color = '#3498db';
    if (currentTrendType === 'profit') color = '#0ea5e9';
    if (currentTrendType === 'revenue') color = '#10b981';

    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, color + '33');
    gradient.addColorStop(1, color + '00');

    trendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trendData.map(d => d.date),
            datasets: [{
                label: 'Volume',
                data: trendData.map(d => d[currentTrendType]),
                borderColor: color,
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#fff',
                pointBorderColor: color,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.02)' } },
                x: { grid: { display: false } }
            }
        }
    });
}

function setTrendType(type, btn) {
    currentTrendType = type;
    document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    if (lastData) initTrendChart(lastData.trend_data);
}

function initVendorChart(vendorData) {
    const ctx = document.getElementById('vendorDistributionChart').getContext('2d');
    if (vendorChart) vendorChart.destroy();

    vendorChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: vendorData.map(v => v.shop_name),
            datasets: [{
                label: 'Revenue (₹)',
                data: vendorData.map(v => v.revenue),
                backgroundColor: 'rgba(52, 152, 219, 0.6)',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display:false } },
            scales: { x: { display: false }, y: { display: true } }
        }
    });
}

function initCategoryChart(catData) {
    const ctx = document.getElementById('categoryDistributionChart').getContext('2d');
    if (categoryChart) categoryChart.destroy();
    categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: catData.map(d => d.name),
            datasets: [{
                data: catData.map(d => d.revenue),
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6'],
                borderWidth: 0,
                cutout: '70%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } } }
        }
    });
}

function initStatusChart(statusData) {
    const ctx = document.getElementById('statusDistributionChart').getContext('2d');
    if (statusChart) statusChart.destroy();
    statusChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: statusData.map(d => d.status.toUpperCase()),
            datasets: [{
                data: statusData.map(d => d.count),
                backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#8b5cf6', '#ef4444']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
    });
}

function initTopBarChart(topData) {
    const ctx = document.getElementById('topProductsBarChart').getContext('2d');
    if (topBarChart) topBarChart.destroy();
    topBarChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: topData.map(d => d.name),
            datasets: [{
                data: topData.map(d => d.qty),
                backgroundColor: '#3b82f6',
                borderRadius: 4
            }]
        },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
}

function updateTable(tableData) {
    const tbody = document.getElementById('table-body');
    if (!tbody) return;
    tbody.innerHTML = '';
    tableData.forEach(row => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${row.name}</strong></td>
            <td><span class="badge" style="background:rgba(52,152,219,0.1); color:#3498db; padding:4px 8px; border-radius:6px;">${row.category}</span></td>
            <td>${parseInt(row.qty)} units</td>
            <td style="font-weight:700; color:#10b981">₹${parseInt(row.revenue).toLocaleString()}</td>
        `;
        tbody.appendChild(tr);
    });
}

function showLoading() {
    ['kpi-orders', 'kpi-revenue', 'kpi-profit', 'kpi-vendors', 'kpi-users'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = '...';
    });
}

function exportData(format) {
    if (!lastData) return;
    const range = document.getElementById('dateRange').value;
    let start, end;
    if (range === 'custom') {
        start = document.getElementById('startDate').value;
        end = document.getElementById('endDate').value;
    } else {
        ({ start, end } = calculateDates(range));
    }

    if (format === 'csv') {
        let csv = "Vendor,Orders,Revenue\n";
        lastData.vendor_performance.forEach(v => csv += `"${v.shop_name}",${v.orders},${v.revenue}\n`);
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.setAttribute('href', url);
        a.setAttribute('download', 'platform_analytics.csv');
        a.click();
    } else if (format === 'pdf') {
        window.open(`generate_report.php?start=${start}&end=${end}`, '_blank');
    } else { 
        window.print(); 
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
