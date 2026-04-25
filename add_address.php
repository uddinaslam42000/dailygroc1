<?php
$pageTitle = 'Add Delivery Address';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="luxury-addr-page">
    <header class="addr-header">
        <button class="back-link-luxury" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
        <h1>Add New Address</h1>
    </header>

    <div class="addr-content anim-up">
        <!-- 1. Map Card -->
        <div class="card luxury-card map-card-v2">
            <div class="mode-segment-control">
                <button type="button" class="segment-btn active" id="btnMap" onclick="setMode('map')"><i class="fas fa-map-location-dot"></i> Map View</button>
                <button type="button" class="segment-btn" id="btnManual" onclick="setMode('manual')"><i class="fas fa-pen-to-square"></i> Manual Entry</button>
            </div>

            <div id="mapContainer" class="map-view-box-v2">
                <div id="addrMap" style="height: 380px; border-radius: 24px;"></div>
                
                <!-- Floating Map Tools -->
                <div class="map-overlay-tools">
                    <div class="layer-btns">
                        <button type="button" class="tool-btn active" id="viewStreet" onclick="switchMapLayer('street')"><i class="fas fa-road"></i></button>
                        <button type="button" class="tool-btn" id="viewEarth" onclick="switchMapLayer('earth')"><i class="fas fa-globe"></i></button>
                    </div>
                    <button type="button" class="tool-btn locate-btn" onclick="locateUser()"><i class="fas fa-location-arrow"></i></button>
                </div>

                <div class="drag-hint-pill" id="dragPopup">
                    <i class="fas fa-hand-rock"></i> Drag pin to your exact door
                </div>

                <button type="button" class="confirm-loc-premium-btn" id="btnConfirmLoc" onclick="confirmCurrentPin()">
                    CONFIRM LOCATION <i class="fas fa-check-circle"></i>
                </button>
            </div>
        </div>

        <!-- 2. Details Form Card -->
        <div class="card luxury-card form-card-v2" style="padding-top: 10px;">
            <form id="saveAddrForm" onsubmit="handleSave(event)" class="premium-addr-form">
                <input type="hidden" name="action" value="add_address">
                <input type="hidden" name="lat" id="inp_lat">
                <input type="hidden" name="lng" id="inp_lng">

                <div class="form-section-v2">
                    <label class="premium-label">WHERE SHOULD WE DELIVER?</label>
                    <div class="luxury-tag-selector">
                        <label class="tag-opt">
                            <input type="radio" name="label" value="Home" checked>
                            <span class="tag-box"><i class="fas fa-house"></i> Home</span>
                        </label>
                        <label class="tag-opt">
                            <input type="radio" name="label" value="Work">
                            <span class="tag-box"><i class="fas fa-briefcase"></i> Work</span>
                        </label>
                        <label class="tag-opt">
                            <input type="radio" name="label" value="Other">
                            <span class="tag-box"><i class="fas fa-map-pin"></i> Other</span>
                        </label>
                    </div>
                </div>

                <div class="form-section-v2">
                    <label class="premium-label">ADDRESS DETAILS</label>
                    <div class="luxury-field-group">
                        <div class="field-item">
                            <span class="f-label">House / Flat / Building</span>
                            <input type="text" name="address_line_1" id="p_line1" placeholder="e.g. 102, Royal Gardens" required>
                        </div>
                        <div class="field-item">
                            <span class="f-label">Street / Colony / Area</span>
                            <input type="text" name="address_line_2" id="p_line2" placeholder="e.g. Near Central Mall" required>
                        </div>
                        <div class="field-row">
                            <div class="field-item">
                                <span class="f-label">City</span>
                                <input type="text" name="city" id="p_city" placeholder="Guwahati" value="Guwahati" required>
                            </div>
                            <div class="field-item">
                                <span class="f-label">Pincode</span>
                                <input type="text" name="pincode" id="p_pin" placeholder="781001" value="781001" maxlength="6" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-section-v2">
                    <label class="premium-label">CONTACT AT THIS ADDRESS</label>
                    <div class="luxury-field-group">
                        <div class="field-item">
                            <span class="f-label">Mobile Number</span>
                            <div class="premium-phone-wrap">
                                <span class="cc">+91</span>
                                <input type="tel" name="phone" placeholder="98XXXXXXXX" maxlength="10" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="default-toggle-row">
                    <div class="toggle-info">
                        <strong>Default Address</strong>
                        <span>Use this for future orders automatically</span>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" name="is_default" value="true" checked>
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <button type="submit" class="btn-save-premium-v2" id="saveBtn">
                    SAVE ADDRESS <i class="fas fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.luxury-addr-page {
    width: 100%; max-width: 1200px; margin: 0 auto; min-height: 100vh; background: #f8fafc; font-family: 'Outfit', 'Inter', sans-serif;
}
[data-theme="dark"] .luxury-addr-page { background: #0f172a; }

.addr-header {
    display: flex; align-items: center; padding: 12px 5%; background: #fff; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 15px rgba(0,0,0,0.02);
}
[data-theme="dark"] .addr-header { background: #0f172a; border-bottom: 1px solid #1e293b; }
.addr-header h1 { font-family: 'Outfit'; font-size: 1.1rem; font-weight: 800; margin-left: 12px; letter-spacing: -0.5px; flex: 0; white-space: nowrap; }
.back-link-luxury { background: none; border: none; color: var(--primary); font-size: 1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; transition: 0.2s; }
.back-link-luxury:hover { background: var(--primary-light); }

.addr-content { display: grid; grid-template-columns: 1fr; gap: 32px; padding: 15px 5%; }
@media (min-width: 1100px) {
    .addr-content { grid-template-columns: 1fr 1fr; align-items: start; padding: 25px 10%; }
    .map-card-v2 { position: sticky; top: 80px; }
}

.luxury-card { background: #fff; border-radius: 30px; padding: 24px; margin-bottom: 20px; border: 1px solid rgba(0,0,0,0.03); box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
[data-theme="dark"] .luxury-card { background: #1e293b; border-color: rgba(255,255,255,0.05); }

/* Mode Switcher */
.mode-segment-control { display: flex; background: #f1f5f9; padding: 4px; border-radius: 20px; margin-bottom: 20px; }
[data-theme="dark"] .mode-segment-control { background: #0f172a; }
.segment-btn { flex: 1; border: none; background: none; padding: 12px; font-weight: 800; font-size: 0.85rem; border-radius: 17px; cursor: pointer; color: #64748b; font-family: 'Outfit'; display: flex; align-items: center; justify-content: center; gap: 8px; transition: 0.3s; }
.segment-btn.active { background: #fff; color: var(--primary); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
[data-theme="dark"] .segment-btn.active { background: #1e293b; }

.map-view-box-v2 { position: relative; border-radius: 24px; overflow: hidden; }

/* Floating Tools */
.map-overlay-tools { position: absolute; top: 15px; right: 15px; z-index: 1000; display: flex; flex-direction: column; gap: 10px; }
.layer-btns { display: flex; flex-direction: column; background: rgba(255,255,255,0.9); backdrop-filter: blur(10px); padding: 4px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
[data-theme="dark"] .layer-btns { background: rgba(30,41,59,0.9); }
.tool-btn { border: none; background: none; width: 40px; height: 40px; border-radius: 12px; font-size: 1rem; color: #64748b; cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; }
.tool-btn.active { background: var(--primary); color: #fff; }
.locate-btn { background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.1); color: var(--primary); }
[data-theme="dark"] .locate-btn { background: #334155; color: var(--primary); }

.confirm-loc-premium-btn { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; background: var(--primary); color: #fff; border: none; padding: 14px 30px; border-radius: 18px; font-weight: 900; font-size: 0.95rem; box-shadow: 0 10px 25px var(--primary-light); cursor: pointer; display: flex; align-items: center; gap: 10px; font-family: 'Outfit'; animation: float 3s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateX(-50%) translateY(0); } 50% { transform: translateX(-50%) translateY(-5px); } }

.drag-hint-pill { position: absolute; top: 15px; left: 50%; transform: translateX(-50%) translateY(-100%); background: rgba(0,0,0,0.8); color: #fff; padding: 8px 18px; border-radius: 30px; font-size: 0.8rem; font-weight: 700; opacity: 0; transition: 0.4s; z-index: 1000; white-space: nowrap; }
.drag-hint-pill.active { transform: translateX(-50%) translateY(0); opacity: 1; }

/* Form Styles */
.form-section-v2 { margin-bottom: 28px; }
.premium-label { font-size: 0.72rem; font-weight: 900; color: #94a3b8; letter-spacing: 1px; display: block; margin-bottom: 12px; }

.luxury-tag-selector { display: flex; gap: 12px; }
.tag-opt { flex: 1; cursor: pointer; }
.tag-opt input { display: none; }
.tag-box { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 14px; border: 2px solid #f1f5f9; border-radius: 18px; font-weight: 800; font-size: 0.9rem; transition: 0.3s; color: #64748b; background: #fff; }
[data-theme="dark"] .tag-box { border-color: #334155; background: #0f172a; }
.tag-opt input:checked + .tag-box { border-color: var(--primary); background: var(--primary-light); color: var(--primary); }
[data-theme="dark"] .tag-opt input:checked + .tag-box { background: #064e3b33; }

.luxury-field-group { display: flex; flex-direction: column; gap: 16px; }
.field-item { display: flex; flex-direction: column; gap: 6px; }
.f-label { font-size: 0.8rem; font-weight: 700; color: #64748b; margin-left: 4px; }
.field-item input { width: 100%; padding: 14px 16px; border: 2px solid #f1f5f9; border-radius: 16px; font-size: 0.95rem; outline: none; transition: 0.2s; font-family: inherit; font-weight: 700; }
[data-theme="dark"] .field-item input { background: #0f172a; border-color: #334155; color: #fff; }
.field-item input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px var(--primary-light); }

.field-row { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; }

.premium-phone-wrap { display: flex; align-items: center; background: #fff; border: 2px solid #f1f5f9; border-radius: 16px; overflow: hidden; height: 54px; }
[data-theme="dark"] .premium-phone-wrap { background: #0f172a; border-color: #334155; }
.cc { padding: 0 16px; font-weight: 900; color: #64748b; border-right: 2px solid #f1f5f9; height: 100%; display: flex; align-items: center; background: #f8fafc; }
[data-theme="dark"] .cc { border-color: #334155; background: #1e293b; color: #94a3b8; }
.premium-phone-wrap input { border: none !important; border-radius: 0 !important; flex: 1; height: 100%; }

/* Toggle */
.default-toggle-row { display: flex; justify-content: space-between; align-items: center; margin: 30px 0; background: #f8fafc; padding: 20px; border-radius: 20px; }
[data-theme="dark"] .default-toggle-row { background: #0f172a; }
.toggle-info strong { display: block; font-size: 1rem; font-weight: 800; }
.toggle-info span { font-size: 0.8rem; color: #64748b; font-weight: 600; }

.ios-switch { position: relative; display: inline-block; width: 52px; height: 30px; }
.ios-switch input { opacity: 0; width: 0; height: 0; }
.ios-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 30px; }
.ios-slider:before { position: absolute; content: ""; height: 24px; width: 24px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
input:checked + .ios-slider { background-color: var(--primary); }
input:checked + .ios-slider:before { transform: translateX(22px); }

.btn-save-premium-v2 { width: 100%; padding: 20px; background: var(--primary); color: #fff; border: none; border-radius: 20px; font-size: 1.1rem; font-weight: 900; display: flex; align-items: center; justify-content: center; gap: 12px; cursor: pointer; box-shadow: 0 15px 35px var(--primary-light); font-family: 'Outfit'; transition: 0.3s; }
.btn-save-premium-v2:hover { transform: translateY(-3px); filter: brightness(1.1); }
.btn-save-premium-v2:active { transform: scale(0.97); }

/* Maps Styling */
.leaflet-container { font-family: inherit; }
.leaflet-top, .leaflet-bottom { z-index: 500 !important; }

#globalLoader { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(10px); z-index: 5000; align-items: center; justify-content: center; }
#globalLoader.active { display: flex; }
.spin-circle { width: 45px; height: 45px; border: 5px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: rot 0.8s infinite linear; }
@keyframes rot { to { transform: rotate(360deg); } }
</style>

<div id="globalLoader"><div class="spin-circle"></div></div>

<script>
let mode = 'map';
let map, marker;
let streetLayer, hybridLayer;

function initPageMap() {
    map = L.map('addrMap', { zoomControl: false }).setView([26.1158, 91.7086], 13);
    
    // Standard Street Layer
    streetLayer = L.tileLayer('https://{s}.tile.osm.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    // Google Hybrid Layer (Earth View)
    hybridLayer = L.tileLayer('http://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains:['mt0','mt1','mt2','mt3'],
        attribution: '&copy; Google Maps'
    });

    marker = L.marker([26.1158, 91.7086], { 
        draggable: true,
        icon: L.icon({
            iconUrl: 'https://cdn-icons-png.flaticon.com/512/2776/2776067.png', // Premium Red Pin
            iconSize: [46, 46],
            iconAnchor: [23, 46]
        })
    }).addTo(map);
    
    marker.on('dragend', function() {
        showDragPopup();
    });
}

async function confirmCurrentPin() {
    const pos = marker.getLatLng();
    toggleLoader(true);
    await updateReverseGeocoding(pos.lat, pos.lng);
    toggleLoader(false);
    
    // Smooth scroll to details form
    document.querySelector('.form-card-v2').scrollIntoView({ behavior: 'smooth' });
}

function switchMapLayer(type) {
    if (type === 'street') {
        map.removeLayer(hybridLayer);
        map.addLayer(streetLayer);
        document.getElementById('viewStreet').classList.add('active');
        document.getElementById('viewEarth').classList.remove('active');
    } else {
        map.removeLayer(streetLayer);
        map.addLayer(hybridLayer);
        document.getElementById('viewEarth').classList.add('active');
        document.getElementById('viewStreet').classList.remove('active');
    }
}

function setMode(m) {
    mode = m;
    document.getElementById('btnMap').classList.toggle('active', mode === 'map');
    document.getElementById('btnManual').classList.toggle('active', mode === 'manual');
}

async function locateUser() {
    if (!navigator.geolocation) return alert("Geolocation not supported.");
    
    toggleLoader(true);
    navigator.geolocation.getCurrentPosition(async (pos) => {
        const { latitude, longitude } = pos.coords;
        map.setView([latitude, longitude], 17);
        marker.setLatLng([latitude, longitude]);
        await updateReverseGeocoding(latitude, longitude);
        toggleLoader(false);
        showDragPopup();
    }, () => {
        alert("Unable to find location. Please select manually.");
        toggleLoader(false);
    });
}

function showDragPopup() {
    const pop = document.getElementById('dragPopup');
    pop.classList.add('active');
    setTimeout(() => pop.classList.remove('active'), 5000);
}

async function updateReverseGeocoding(lat, lng) {
    document.getElementById('inp_lat').value = lat;
    document.getElementById('inp_lng').value = lng;
    
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`);
        const data = await res.json();
        if (data.address) {
            document.getElementById('p_line1').value = data.address.building || data.address.house_number || data.address.suburb || '';
            document.getElementById('p_line2').value = data.address.road || data.address.neighbourhood || '';
            document.getElementById('p_city').value = data.address.city || data.address.town || '';
            document.getElementById('p_pin').value = data.address.postcode || '';
        }
    } catch (e) { console.error("Geocoding failed", e); }
}

async function handleSave(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spin-circle" style="width:20px; height:20px; border-width:3px;"></span> SAVING...';
    
    const formData = new FormData(e.target);
    try {
        const res = await fetch('includes/user_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            btn.style.background = '#10b981'; // Green success
            btn.innerHTML = '<i class="fas fa-check-circle"></i> SAVED SUCCESSFULLY!';
            
            const urlParams = new URLSearchParams(window.location.search);
            const redirect = urlParams.get('redirect') || 'addresses.php';
            
            setTimeout(() => {
                location.href = redirect;
            }, 1000);
        } else {
            alert(data.msg || "Something went wrong.");
            btn.disabled = false;
            btn.innerHTML = 'SAVE ADDRESS <i class="fas fa-arrow-right"></i>';
        }
    } catch (e) {
         alert("Server connection error.");
         btn.disabled = false;
         btn.innerHTML = 'SAVE ADDRESS <i class="fas fa-arrow-right"></i>';
    }
}

function toggleLoader(show) {
    document.getElementById('globalLoader').classList.toggle('active', show);
}

document.addEventListener('DOMContentLoaded', initPageMap);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
