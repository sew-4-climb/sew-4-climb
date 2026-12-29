<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';

// Salvataggio configurazione nel carrello e redirect alla Home
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['azione_carrello'])) {
    $config_json = $_POST['configurazione_json'] ?? '{}';
    $config_data = json_decode($config_json, true);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $_SESSION['cart'][] = [
        'id' => time(),
        'nome' => 'Sacchettino Piccolo Custom Sew 4 Climb',
        'prezzo' => 20.00,
        'dettagli' => $config_data
    ];

    header('Location: index.php?added=1');
    exit;
}

$stoffe = [];
if (isset($pdo)) {
    try {
        $sql = "SELECT 
                    MAX(id) as id,
                    nome,
                    sezione,
                    SUM(quantita) as quantita,
                    MAX(foto) as foto
                FROM stoffe 
                WHERE quantita > 0 
                GROUP BY LOWER(TRIM(nome)), sezione 
                ORDER BY id DESC";
        $stmt = $pdo->query($sql);
        $stoffe = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $stoffe = [];
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuratore Sacchettino Piccolo — Sew 4 Climb</title>
    <style>
        :root {
            --primary: #2c5e3b;
            --primary-dark: #1e4228;
            --bg-cream: #f4f1ea;
            --text-dark: #1a1a1a;
            --text-muted: #666666;
            --card-radius: 20px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #f4f1ea 0%, #e8e2d5 100%);
            margin: 0; padding: 0; color: var(--text-dark);
            height: 100vh; overflow: hidden;
        }
        .header {
            display: flex; justify-content: space-between; align-items: center;
            background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px);
            padding: 15px 35px; border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: relative; z-index: 10;
        }
        .logo { font-weight: 900; font-size: 1.3rem; letter-spacing: 1.5px; color: var(--text-dark); text-decoration: none; }
        .nav-right { display: flex; align-items: center; gap: 20px; }
        .cart-icon { position: relative; text-decoration: none; display: flex; align-items: center; color: var(--text-dark); }
        .cart-badge {
            position: absolute; top: -8px; right: -10px; background: #e53935;
            color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; font-weight: bold;
        }
        .main-container {
            display: grid; grid-template-columns: 1fr 440px;
            height: calc(100vh - 65px); padding: 20px; gap: 20px;
        }
        .preview-container {
            position: relative; width: 100%; height: 100%;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.4); backdrop-filter: blur(8px);
            border-radius: var(--card-radius); border: 1px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
        }
        .nav-arrow {
            position: absolute; background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.1); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
            transition: all 0.25s ease; z-index: 5; color: var(--text-dark);
        }
        .nav-arrow:hover { background: white; color: var(--primary); box-shadow: 0 6px 20px rgba(44, 94, 59, 0.3); }
        .nav-arrow.left, .nav-arrow.right { top: 50%; transform: translateY(-50%); width: 46px; height: 46px; }
        .nav-arrow.left { left: 20px; }
        .nav-arrow.right { right: 20px; }
        .nav-arrow.bottom { bottom: 25px; left: 50%; transform: translateX(-50%); width: 44px; height: 44px; }
        .bag-stage { position: relative; width: 340px; height: 460px; perspective: 800px; }
        .bag-stage svg {
            width: 100%; height: 100%;
            filter: drop-shadow(0px 15px 25px rgba(0,0,0,0.18));
            transform-origin: center center;
            transition: transform 0.25s ease-in-out, opacity 0.25s ease-in-out;
        }
        .bag-stage svg.rotate-y-out { transform: rotateY(90deg) scale(0.92); opacity: 0.2; }
        .bag-stage svg.rotate-x-out { transform: rotateX(90deg) scale(0.92); opacity: 0.2; }
        .interactive-part { cursor: pointer; transition: opacity 0.2s, stroke 0.2s; }
        .interactive-part:hover { opacity: 0.88; stroke: #2c5e3b; stroke-width: 3.5px; }
        .view-controls { position: absolute; top: 25px; left: 25px; display: flex; gap: 10px; }
        .btn-view {
            background: rgba(255, 255, 255, 0.85); border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 10px 16px; border-radius: 30px; font-size: 0.82rem; font-weight: 700;
            cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 6px;
        }
        .btn-view.active { background: var(--primary); color: white; border-color: var(--primary); }
        .panel {
            background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(16px);
            border-radius: var(--card-radius); border: 1px solid rgba(255, 255, 255, 0.8);
            padding: 30px; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            overflow-y: auto; display: flex; flex-direction: column; justify-content: space-between;
        }
        h2 { font-size: 1.12rem; margin: 0 0 12px 0; font-weight: 800; }
        .active-info {
            background: rgba(44, 94, 59, 0.1); border: 1px solid rgba(44, 94, 59, 0.25);
            border-radius: 12px; padding: 14px 18px; font-size: 0.92rem; font-weight: 700;
            color: var(--primary); margin-bottom: 22px; display: flex; align-items: center; gap: 10px;
        }
        .grid-fabric { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .fabric-card {
            position: relative; border: 2px solid rgba(0, 0, 0, 0.06); border-radius: 14px;
            overflow: hidden; cursor: pointer; transition: all 0.25s ease;
            text-align: center; padding: 6px; background: rgba(255, 255, 255, 0.9);
        }
        .fabric-card:hover { border-color: var(--primary); transform: translateY(-3px); }
        .fabric-card.selected { border-color: var(--primary); background: rgba(44, 94, 59, 0.08); }
        .fabric-card.disabled { opacity: 0.4; cursor: not-allowed; pointer-events: none; filter: grayscale(0.8); }
        .fabric-stock-badge {
            position: absolute; top: 10px; right: 10px; background: rgba(0, 0, 0, 0.65);
            color: white; font-size: 0.68rem; font-weight: 700; padding: 3px 7px; border-radius: 10px; z-index: 2;
        }
        .fabric-stock-badge.low { background: #e65100; }
        .fabric-img { width: 100%; height: 65px; object-fit: cover; border-radius: 8px; }
        .fabric-name { font-size: 0.74rem; font-weight: 700; margin-top: 6px; line-height: 1.25; color: #333; word-break: break-word; }
        .btn-remove-acc {
            background: rgba(229, 57, 53, 0.08); color: #c62828;
            border: 1px dashed rgba(229, 57, 53, 0.4); padding: 12px; border-radius: 12px;
            font-weight: 700; font-size: 0.85rem; cursor: pointer; width: 100%;
            margin-bottom: 18px; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-order {
            background: var(--primary); color: white; border: none; padding: 18px;
            border-radius: 35px; font-size: 1.05rem; font-weight: 800; cursor: pointer;
            width: 100%; margin-top: 20px; box-shadow: 0 8px 20px rgba(44, 94, 59, 0.3);
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .empty-msg {
            color: var(--text-muted); font-size: 0.88rem; grid-column: span 3;
            padding: 22px; text-align: center; background: rgba(255, 255, 255, 0.6);
            border-radius: 14px; border: 1px dashed rgba(0, 0, 0, 0.15);
        }
        /* --- MODALE E TOAST CUSTOM BRANDED --- */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-card {
            background: #f4f1ea;
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 24px;
            width: 90%;
            max-width: 450px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            transform: translateY(20px);
            transition: transform 0.3s ease;
            text-align: center;
        }
        .modal-overlay.active .modal-card {
            transform: translateY(0);
        }
        .modal-icon-badge {
            width: 56px;
            height: 56px;
            background: rgba(229, 57, 53, 0.12);
            color: #d32f2f;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px auto;
        }
        .modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-dark);
            margin: 0 0 10px 0;
        }
        .modal-sub {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 18px;
            line-height: 1.4;
        }
        .modal-list {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 14px;
            padding: 12px 18px;
            text-align: left;
            font-size: 0.85rem;
            font-weight: 600;
            color: #333;
            max-height: 180px;
            overflow-y: auto;
            margin-bottom: 22px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .modal-list ul {
            margin: 0;
            padding-left: 20px;
        }
        .modal-list li {
            margin-bottom: 6px;
        }
        .modal-list li:last-child {
            margin-bottom: 0;
        }
        .btn-modal-close {
            background: var(--primary);
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 30px;
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s ease;
        }
        .btn-modal-close:hover {
            background: var(--primary-dark);
        }
        .toast-banner {
            position: fixed; bottom: 30px; right: 30px; background: var(--text-dark);
            color: white; padding: 12px 22px; border-radius: 30px; font-size: 0.88rem;
            font-weight: 600; z-index: 999; opacity: 0; transform: translateY(20px);
            pointer-events: none; transition: all 0.3s ease;
        }
        .toast-banner.active { opacity: 1; transform: translateY(0); }
        @media (max-width: 900px) {
            body { height: auto; overflow-y: auto; }
            .header { padding: 12px 18px; flex-wrap: wrap; gap: 10px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.96); }
            .main-container { grid-template-columns: 1fr; height: auto; padding: 12px 12px 96px; }
            .preview-container { min-height: 440px; padding-top: 72px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.72); }
            .view-controls { top: 14px; left: 14px; right: 14px; z-index: 20; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; }
            .btn-view { white-space: nowrap; flex-shrink: 0; }
            .bag-stage { width: 100%; max-width: 300px; height: auto; }
            .panel { padding: 20px 18px 28px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.96); }
            .panel form {
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                margin: 0 !important;
                padding: 12px 16px;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: none;
                border-top: 1px solid rgba(0,0,0,0.08);
                z-index: 900;
                box-shadow: 0 -6px 20px rgba(0,0,0,0.08);
            }
            .btn-order { margin-top: 0; padding: 15px; font-size: 1rem; }
        }
    </style>
</head>
<body>

<div class="header">
    <a href="catalogo.php" class="logo">&larr; CATALOGO</a>
    <span style="font-weight:800; font-size:0.95rem; color:var(--primary);">Sacchettino Piccolo (Falesia) — 20,00 €</span>
    <div class="nav-right">
        <a href="cart.php" class="cart-icon" aria-label="Carrello">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <?php if (!empty($_SESSION['cart'])): ?>
                <span class="cart-badge"><?= count($_SESSION['cart']) ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<div class="main-container">
    <div class="preview-container">
        <div class="view-controls">
            <button class="btn-view active" id="btnFront" onclick="switchView('front')">Fronte</button>
            <button class="btn-view" id="btnBack" onclick="switchView('back')">Retro (Passanti & Zip)</button>
            <button class="btn-view" id="btnBottom" onclick="switchView('bottom')">Fondo</button>
        </div>

        <button type="button" class="nav-arrow left" onclick="toggleFrontBack()" aria-label="Ruota">&#10094;</button>
        <button type="button" class="nav-arrow right" onclick="toggleFrontBack()" aria-label="Ruota">&#10095;</button>
        <button type="button" class="nav-arrow bottom" onclick="switchView('bottom')" aria-label="Guarda dal Basso">&#9660;</button>

        <div class="bag-stage">
            <svg viewBox="0 0 360 400" id="svgBag">
                <defs>
                    <pattern id="pat_top_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#5b7c99"/></pattern>
                    <pattern id="pat_bottom_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#2c5e3b"/></pattern>
                    <pattern id="pat_back_panel" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#1a1a1a"/></pattern>
                    <pattern id="pat_passanti" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#3a3f44"/></pattern>
                    <pattern id="pat_brush" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#455a64"/></pattern>
                    <pattern id="pat_zipper" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#111111"/></pattern>
                </defs>

                <!-- FRONTE: Fascia Superiore con Coulisse + Corpo Inferiore (senza baffetti verdi e senza toppa in pelle) -->
                <g id="groupFront">
                    <!-- Interno scuro (pile anti-dispersione) -->
                    <ellipse cx="180" cy="82" rx="92" ry="16" fill="#2b2623" stroke="#111" stroke-width="1.5"/>
                    <!-- Bordo laterale pannello posteriore visibile di scorcio -->
                    <path class="interactive-part" d="M 78,84 L 94,84 L 98,342 L 82,330 Z" fill="url(#pat_back_panel)" stroke="#111" stroke-width="1.5" onclick="selectPart('back_panel', 'Pannello Schiena (Unico)', 'sacchetto')"/>
                    <path class="interactive-part" d="M 266,84 L 282,84 L 278,330 L 262,342 Z" fill="url(#pat_back_panel)" stroke="#111" stroke-width="1.5" onclick="selectPart('back_panel', 'Pannello Schiena (Unico)', 'sacchetto')"/>
                    <!-- Fascia Superiore (Coulisse) -->
                    <path class="interactive-part" d="M 88,82 L 272,82 L 276,162 L 84,162 Z" fill="url(#pat_top_front)" stroke="#222" stroke-width="1.8" onclick="selectPart('top_front', 'Fascia Superiore (Coulisse)', 'sacchetto')"/>
                    <line x1="86" y1="106" x2="274" y2="106" stroke="rgba(255,255,255,0.45)" stroke-width="1.5" stroke-dasharray="5,4"/>
                    <!-- Corpo Inferiore Fronte (più compatto / meno alto) -->
                    <path class="interactive-part" d="M 84,162 L 276,162 L 268,336 Q 180,362 92,336 Z" fill="url(#pat_bottom_front)" stroke="#222" stroke-width="1.8" onclick="selectPart('bottom_front', 'Corpo Inferiore (Fronte)', 'sacchetto')"/>

                    <g id="element_brush" class="interactive-part" onclick="selectPart('brush', 'Accessorio: Porta Spazzolino', 'acc_brush')">
                        <rect x="258" y="232" width="22" height="52" rx="4" fill="url(#pat_brush)" stroke="#111" stroke-width="1.5"/>
                    </g>
                </g>

                <!-- RETRO: Pannello Unico Scuro con due Passanti Verticali CONFIGURABILI -->
                <g id="groupBack" style="display:none;">
                    <path d="M 84,74 L 276,74 L 272,88 L 88,88 Z" fill="#2b2623" stroke="#111"/>
                    <path class="interactive-part" d="M 84,84 L 276,84 L 268,338 Q 180,362 92,338 Z" fill="url(#pat_back_panel)" stroke="#222" stroke-width="1.8" onclick="selectPart('back_panel', 'Pannello Schiena (Unico)', 'sacchetto')"/>
                    <!-- Due passanti verticali configurabili per cintura / laccio -->
                    <g id="element_passanti" class="interactive-part" onclick="selectPart('passanti', 'Accessorio: Passanti per Laccio / Cintura', 'acc_passanti')">
                        <rect x="118" y="96" width="22" height="66" rx="4" fill="url(#pat_passanti)" stroke="#111" stroke-width="1.6"/>
                        <line x1="118" y1="106" x2="140" y2="106" stroke="#b8c2cc" stroke-width="2"/>
                        <line x1="118" y1="152" x2="140" y2="152" stroke="#b8c2cc" stroke-width="2"/>
                        <rect x="220" y="96" width="22" height="66" rx="4" fill="url(#pat_passanti)" stroke="#111" stroke-width="1.6"/>
                        <line x1="220" y1="106" x2="242" y2="106" stroke="#b8c2cc" stroke-width="2"/>
                        <line x1="220" y1="152" x2="242" y2="152" stroke="#b8c2cc" stroke-width="2"/>
                    </g>
                </g>

                <!-- DAL BASSO -->
                <g id="groupBottom" style="display:none;">
                    <circle cx="180" cy="200" r="118" fill="#1a1a1a" stroke="#333" stroke-width="3"/>
                    <circle class="interactive-part" cx="180" cy="200" r="104" fill="url(#pat_back_panel)" stroke="#2c5e3b" stroke-width="3" onclick="selectPart('back_panel', 'Pannello Schiena &amp; Fondo (Unico)', 'sacchetto')"/>
                    <circle cx="180" cy="200" r="92" fill="none" stroke="#eee" stroke-width="2" stroke-dasharray="6,4"/>
                    <text x="180" y="205" font-size="13" font-weight="bold" fill="#fff" text-anchor="middle">FONDO (UNITO AL RETRO)</text>
                </g>
            </svg>
        </div>
    </div>

    <div class="panel">
        <div>
            <h2>Elemento Selezionato:</h2>
            <div class="active-info" id="activePartLabel">Fascia Superiore (Fronte)</div>

            <div id="btnRemoveContainer" style="display: none;">
                <button class="btn-remove-acc" onclick="removeSelectedAccessory()">✕ Non inserire questo accessorio</button>
            </div>

            <h2>Scegli Materiale dal Magazzino</h2>
            <div class="grid-fabric" id="fabricGrid"></div>
        </div>

        <form method="POST" action="configuratore_piccolo.php" style="margin-top: 20px;" onsubmit="return prepareCartData()">
            <input type="hidden" name="azione_carrello" value="1">
            <input type="hidden" name="configurazione_json" id="configJsonInput">
            <button type="submit" class="btn-order">Salva e Aggiungi al Carrello &rarr;</button>
        </form>
    </div>
</div>

<!-- POPUP MODALE BRANDED PER CONFIGURAZIONE INCOMPLETA -->
<div class="modal-overlay" id="customValidationModal">
    <div class="modal-card">
        <div class="modal-icon-badge">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <h3 class="modal-title">Configurazione Incompleta</h3>
        <p class="modal-sub">Seleziona una stoffa o rifiuta l'accessorio per le seguenti sezioni prima di procedere:</p>
        <div class="modal-list">
            <ul id="missingItemsList"></ul>
        </div>
        <button type="button" class="btn-modal-close" onclick="closeValidationModal()">Ho Capito, Completa</button>
    </div>
</div>

<div class="toast-banner" id="toastNotification"><span id="toastMessage"></span></div>

<script>
const allStoffe = <?= json_encode($stoffe); ?>;
let currentSelectedPart = 'top_front';
let currentCategory = 'sacchetto';
let currentView = 'front';
let userSelections = {};
let isAnimating = false;
let lastRenderedCategory = null;

function toggleFrontBack() {
    if (isAnimating) return;
    animate3DTransition(currentView === 'front' ? 'back' : 'front', 'y');
}
function animate3DTransition(targetView, axis = 'y') {
    if (isAnimating || currentView === targetView) return;
    isAnimating = true;
    const svg = document.getElementById('svgBag');
    const cls = axis === 'x' ? 'rotate-x-out' : 'rotate-y-out';
    svg.classList.add(cls);
    setTimeout(() => { applyViewVisibility(targetView); svg.classList.remove(cls); isAnimating = false; }, 250);
}
function applyViewVisibility(view) {
    currentView = view;
    ['btnFront','btnBack','btnBottom'].forEach(id => document.getElementById(id).classList.remove('active'));
    ['groupFront','groupBack','groupBottom'].forEach(id => document.getElementById(id).style.display = 'none');
    if (view === 'front') { document.getElementById('groupFront').style.display = 'block'; document.getElementById('btnFront').classList.add('active'); }
    else if (view === 'back') { document.getElementById('groupBack').style.display = 'block'; document.getElementById('btnBack').classList.add('active'); }
    else { document.getElementById('groupBottom').style.display = 'block'; document.getElementById('btnBottom').classList.add('active'); selectPart('back_panel', 'Pannello Schiena & Fondo (Unico)', 'sacchetto'); }
}
function switchView(view) {
    if (view === currentView) return;
    animate3DTransition(view, (view === 'bottom' || currentView === 'bottom') ? 'x' : 'y');
}
function selectPart(partId, label, cat) {
    currentSelectedPart = partId;
    currentCategory = cat;
    document.getElementById('activePartLabel').innerText = label;
    document.getElementById('btnRemoveContainer').style.display = (partId === 'brush' || partId === 'passanti') ? 'block' : 'none';
    const el = document.getElementById('element_' + partId);
    if (el) el.style.display = 'block';
    renderFabricGrid();
}
function getUsedQuantity(name) {
    return Object.values(userSelections).filter(v => v && v.nome === name).length;
}
function renderFabricGrid() {
    const grid = document.getElementById('fabricGrid');
    const filtered = currentCategory === 'sacchetto'
        ? allStoffe.filter(s => [
            'sacchetto', 'superiore', 'fondo', 'lati',
            'pannello_frontale', 'pannello_laterale', 'base'
        ].includes(s.sezione) || !s.sezione)
        : (currentCategory === 'acc_passanti'
            ? allStoffe.filter(s => s.sezione === 'acc_passanti' || s.sezione === 'accessori' || (s.sezione && s.sezione.startsWith('acc_')))
            : allStoffe.filter(s => s.sezione === currentCategory));
    if (!filtered.length) {
        lastRenderedCategory = currentCategory;
        grid.innerHTML = `<div class="empty-msg">I materiali per questa sezione verranno riforniti a breve.</div>`;
        return;
    }

    if (lastRenderedCategory === currentCategory && grid.querySelector('.fabric-card')) {
        grid.querySelectorAll('.fabric-card').forEach((card, idx) => {
            const item = filtered[idx];
            if (!item) return;
            const used = getUsedQuantity(item.nome);
            const sel = userSelections[currentSelectedPart] && userSelections[currentSelectedPart].nome === item.nome;
            const avail = parseInt(item.quantita) - (sel ? used - 1 : used);
            card.className = 'fabric-card' + (avail <= 0 ? ' disabled' : '') + (sel ? ' selected' : '');
            const badge = card.querySelector('.fabric-stock-badge');
            if (badge) {
                badge.className = 'fabric-stock-badge' + (avail <= 1 ? ' low' : '');
                badge.textContent = avail + ' pz';
            }
        });
        return;
    }

    lastRenderedCategory = currentCategory;
    grid.innerHTML = '';
    const frag = document.createDocumentFragment();
    filtered.forEach(item => {
        const used = getUsedQuantity(item.nome);
        const sel = userSelections[currentSelectedPart] && userSelections[currentSelectedPart].nome === item.nome;
        const avail = parseInt(item.quantita) - (sel ? used - 1 : used);
        const card = document.createElement('div');
        card.className = 'fabric-card' + (avail <= 0 ? ' disabled' : '') + (sel ? ' selected' : '');
        card.onclick = () => { if (avail > 0) applyFabric(item); else showToast('Quantità esaurite!'); };
        const thumb = item.foto ? (item.foto.startsWith('thumb_') ? item.foto : 'thumb_' + item.foto) : null;
        const img = item.foto ? `<img src="img/fabrics/${thumb}" width="120" height="65" loading="lazy" decoding="async" fetchpriority="low" class="fabric-img" alt="${item.nome}" onerror="this.onerror=null;this.src='img/fabrics/${item.foto}'">` : `<div class="fabric-img" style="background:#ccc"></div>`;
        card.innerHTML = `<div class="fabric-stock-badge ${avail <= 1 ? 'low' : ''}">${avail} pz</div>${img}<div class="fabric-name">${item.nome}</div>`;
        frag.appendChild(card);
    });
    grid.appendChild(frag);
}
function applyFabric(item) {
    if (!item.foto) return;
    userSelections[currentSelectedPart] = { id: item.id, nome: item.nome };
    const pat = document.getElementById('pat_' + currentSelectedPart);
    if (pat) pat.innerHTML = `<image href="img/fabrics/${item.foto}" x="0" y="0" width="1" height="1" preserveAspectRatio="xMidYMid slice"/>`;
    renderFabricGrid();
}
function removeSelectedAccessory() {
    const el = document.getElementById('element_' + currentSelectedPart);
    if (el) el.style.display = 'none';
    userSelections[currentSelectedPart] = { id: null, nome: 'Nessuno' };
    showToast('Accessorio escluso!');
    renderFabricGrid();
}
function showToast(msg) {
    const t = document.getElementById('toastNotification');
    document.getElementById('toastMessage').innerText = msg;
    t.classList.add('active');
    setTimeout(() => t.classList.remove('active'), 2500);
}
function showValidationModal(missingItems) {
    const listElem = document.getElementById('missingItemsList');
    listElem.innerHTML = '';

    missingItems.forEach(item => {
        const li = document.createElement('li');
        li.innerText = item;
        listElem.appendChild(li);
    });

    document.getElementById('customValidationModal').classList.add('active');
}
function closeValidationModal() {
    document.getElementById('customValidationModal').classList.remove('active');
}
function prepareCartData() {
    const required = ['top_front','bottom_front','back_panel'];
    const labels = {
        top_front: 'Fascia Superiore (Coulisse)',
        bottom_front: 'Corpo Inferiore (Fronte)',
        back_panel: 'Pannello Schiena & Fondo (Unico)',
        passanti: 'Accessorio: Passanti per Laccio / Cintura',
        brush: 'Accessorio: Porta Spazzolino'
    };
    const missing = required.filter(p => !userSelections[p] || userSelections[p].nome === 'Nessuno').map(p => labels[p]);
    ['brush','passanti'].forEach(a => { if (!userSelections.hasOwnProperty(a)) missing.push(labels[a]); });
    if (missing.length) {
        showValidationModal(missing);
        return false;
    }
    const payload = {};
    for (let k in userSelections) payload[k] = userSelections[k].nome;
    document.getElementById('configJsonInput').value = JSON.stringify(payload);
    return true;
}
window.onload = renderFabricGrid;
</script>
</body>
</html>