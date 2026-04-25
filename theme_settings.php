<?php
$pageTitle = 'Theme Settings';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <button class="back-btn" onclick="history.back()">←</button>
    <h1 class="page-title"><?= __('theme_settings') ?></h1>
</div>

<div class="theme-page anim-up">
    <!-- Preview Area -->
    <div class="detail-section">
        <h4>Preview</h4>
        <div class="order-details-card" style="padding: 20px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
                <div style="width:40px; height:40px; background:var(--primary); border-radius:10px; display:flex; align-items:center; justify-content:center; color:white;">🛍️</div>
                <div>
                    <h3 style="font-size:1rem; margin:0;">Daily Groc Sample</h3>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0;">See how colors look!</p>
                </div>
            </div>
            <div style="display:flex; gap:10px;">
                <button class="btn btn-primary" style="flex:1;">Primary Button</button>
                <button class="btn btn-outline" style="flex:1;">Outline Button</button>
            </div>
            <div style="margin-top:16px; display:flex; gap:8px;">
                <span class="status-badge status-delivered">Delivered Badge</span>
                <span class="badge">Default Badge</span>
            </div>
        </div>
    </div>

    <!-- Color Presets -->
    <div class="detail-section">
        <h4><?= __('preset_colors') ?></h4>
        <div class="color-grid">
            <?php 
            $presets = [
                '#10b981' => 'Standard Green',
                '#3B82F6' => 'Bright Blue',
                '#8B5CF6' => 'Royal Purple',
                '#ec4899' => 'Modern Pink',
                '#f59e0b' => 'Golden Orange',
                '#ef4444' => 'Power Red',
                '#14B8A6' => 'Teal Ocean',
                '#6366F1' => 'Indigo Blue'
            ];
            foreach ($presets as $hex => $name): ?>
            <div class="color-swatch-wrapper">
                <button class="color-swatch" 
                        style="background: <?= $hex ?>" 
                        onclick="updateColor('<?= $hex ?>')"
                        title="<?= $hex ?>"></button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Custom Color Picker -->
    <div class="detail-section">
        <h4><?= __('custom_color') ?></h4>
        <div class="order-details-card" style="display:flex; align-items:center; gap:16px; padding:16px;">
            <input type="color" id="customColorPicker" value="#10b981" style="width:60px; height:60px; border:none; border-radius:12px; cursor:pointer;" oninput="updateColor(this.value)">
            <div style="flex:1">
                <span id="hexValue" style="font-family:monospace; font-weight:700; font-size:1.1rem; color:var(--text);">#10B981</span>
                <p style="font-size:0.75rem; color:var(--text-muted); margin:0;">Pick any color from the spectrum</p>
            </div>
        </div>
    </div>

    <div style="margin-top:40px; display:flex; flex-direction:column; gap:12px;">
        <button class="btn btn-primary btn-block" style="padding:16px; font-size:1rem;" onclick="saveAndGoHome()">
            ✨ <?= __('apply_and_save') ?>
        </button>
        <button class="btn btn-outline btn-block" onclick="resetColor()">
            🔄 <?= __('reset_to_default') ?>
        </button>
    </div>
</div>

<style>
.color-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-top: 12px;
}
.color-swatch {
    width: 60px;
    height: 60px;
    border-radius: 18px;
    border: 3px solid white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    cursor: pointer;
    transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
[data-theme="dark"] .color-swatch { border-color: #1f2937; }
.color-swatch:hover { transform: scale(1.15) rotate(5deg); z-index: 10; }
.color-swatch.active { border-color: var(--primary); transform: scale(1.05); }

@media (max-width: 480px) {
    .color-grid { grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .color-swatch { width: 100%; height: auto; aspect-ratio: 1; }
}
</style>

<script>
function updateColor(color) {
    setPrimaryColor(color);
    document.getElementById('customColorPicker').value = color;
    document.getElementById('hexValue').textContent = color.toUpperCase();
    
    // Highlight active swatch (UI polish)
    document.querySelectorAll('.color-swatch').forEach(s => {
        const swatchColor = s.style.backgroundColor;
        // Basic check
        if (color.toLowerCase() === swatchColor.toLowerCase()) {
            s.classList.add('active');
        } else {
            s.classList.remove('active');
        }
    });
}

function resetColor() {
    updateColor('#10b981');
}

function saveAndGoHome() {
    showToast('Theme colors applied globally!', 'success');
    setTimeout(() => {
        location.href = 'index.php';
    }, 800);
}

// Initial state
document.addEventListener('DOMContentLoaded', () => {
    const saved = localStorage.getItem('primaryColor') || '#10b981';
    document.getElementById('customColorPicker').value = saved;
    document.getElementById('hexValue').textContent = saved.toUpperCase();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
