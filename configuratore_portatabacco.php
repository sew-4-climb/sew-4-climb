<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['azione_carrello'])) {
    $config_json = $_POST['configurazione_json'] ?? '{}';
    $config_data = json_decode($config_json, true);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $_SESSION['cart'][] = [
        'id' => time(),
        'nome' => 'Portatabacco Sartoriale Custom Sew 4 Climb',
        'prezzo' => 15.00,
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
    <title>Configuratore Portatabacco — Sew 4 Climb</title>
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
        }
        .view-controls { position: absolute; top: 25px; left: 25px; display: flex; gap: 10px; z-index: 20; }
        .btn-view {
            background: rgba(255, 255, 255, 0.85); border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 10px 16px; border-radius: 30px; font-size: 0.82rem; font-weight: 700;
            cursor: pointer; transition: all 0.2s;
        }
        .btn-view.active { background: var(--primary); color: white; border-color: var(--primary); }
        .bag-stage { width: 340px; max-width: 92%; }
        .bag-stage svg { width: 100%; height: auto; filter: drop-shadow(0 15px 25px rgba(0,0,0,0.16)); }
        .interactive-part { cursor: pointer; transition: opacity 0.2s, stroke 0.2s; }
        .interactive-part:hover { opacity: 0.9; stroke: var(--primary); stroke-width: 3px; }
        .panel {
            background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(16px);
            border-radius: var(--card-radius); padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            overflow-y: auto; display: flex; flex-direction: column; justify-content: space-between;
        }
        h2 { font-size: 1.12rem; margin: 0 0 12px 0; font-weight: 800; }
        .active-info {
            background: rgba(44, 94, 59, 0.1); border: 1px solid rgba(44, 94, 59, 0.25);
            border-radius: 12px; padding: 14px 18px; font-size: 0.92rem; font-weight: 700;
            color: var(--primary); margin-bottom: 22px;
        }
        .grid-fabric { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .fabric-card {
            position: relative; border: 2px solid rgba(0, 0, 0, 0.06); border-radius: 14px;
            overflow: hidden; cursor: pointer; text-align: center; padding: 6px; background: white;
        }
        .fabric-card.selected { border-color: var(--primary); background: rgba(44, 94, 59, 0.08); }
        .fabric-card.disabled { opacity: 0.4; pointer-events: none; filter: grayscale(0.8); }
        .fabric-stock-badge {
            position: absolute; top: 10px; right: 10px; background: rgba(0,0,0,0.65);
            color: white; font-size: 0.68rem; font-weight: 700; padding: 3px 7px; border-radius: 10px;
        }
        .fabric-stock-badge.low { background: #e65100; }
        .fabric-img { width: 100%; height: 65px; object-fit: cover; border-radius: 8px; }
        .fabric-name { font-size: 0.74rem; font-weight: 700; margin-top: 6px; line-height: 1.25; color: #333; word-break: break-word; }
        .btn-order {
            background: var(--primary); color: white; border: none; padding: 18px;
            border-radius: 35px; font-size: 1.05rem; font-weight: 800; cursor: pointer;
            width: 100%; margin-top: 20px; box-shadow: 0 8px 20px rgba(44, 94, 59, 0.3);
        }
        .empty-msg {
            color: var(--text-muted); font-size: 0.88rem; grid-column: span 3;
            padding: 22px; text-align: center; background: rgba(255,255,255,0.6);
            border-radius: 14px; border: 1px dashed rgba(0,0,0,0.15);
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
        @media (max-width: 900px) {
            body { height: auto; overflow-y: auto; }
            .header { padding: 12px 18px; flex-wrap: wrap; gap: 10px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.96); }
            .main-container { grid-template-columns: 1fr; height: auto; padding: 12px 12px 96px; }
            .preview-container { min-height: 420px; padding-top: 72px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.72); }
            .view-controls { top: 14px; left: 14px; right: 14px; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; }
            .btn-view { white-space: nowrap; flex-shrink: 0; }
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
    <span style="font-weight:800; font-size:0.95rem; color:var(--primary);">Portatabacco Sartoriale — 15,00 €</span>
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
            <button class="btn-view active" id="btnClosed" onclick="switchView('closed')">Vista Chiuso</button>
            <button class="btn-view" id="btnOpen" onclick="switchView('open')">Vista Aperto (Interno)</button>
        </div>

        <div class="bag-stage">
            <svg viewBox="0 0 340 480" id="svgPouch">
                <defs>
                    <pattern id="pat_outer" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#5e4b56"/></pattern>
                    <pattern id="pat_left_panel" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#2c5e3b"/></pattern>
                    <pattern id="pat_cartine" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#1a1a1a"/></pattern>
                    <pattern id="pat_filtri" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#6b7f8e"/></pattern>
                    <pattern id="pat_zipper" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#111111"/></pattern>
                    <pattern id="pat_right_flap" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#dfd9cd"/></pattern>
                    <pattern id="pat_bottone" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="#cfd8dc"/></pattern>
                </defs>

                <!-- VISTA CHIUSO (VERTICALE, PANNELLO UNICO CON PIEGA FINALE IN RILIEVO) -->
                <g id="groupClosed">
                    <!-- Strato inferiore ripiegato (effetto spessore 3 pieghe) -->
                    <rect x="64" y="138" width="212" height="196" rx="14" fill="#3a2f35" stroke="#222" stroke-width="1.5"/>
                    <!-- Pannello unico esterno (corpo + piega finale uniti) -->
                    <rect class="interactive-part" x="60" y="128" width="220" height="200" rx="14" fill="url(#pat_outer)" stroke="#2b1d10" stroke-width="2.2" onclick="selectPart('outer', 'Copertina Esterna (Chiuso)', 'sacchetto')"/>
                    <!-- Cursore zip che spunta lateralmente -->
                    <rect x="280" y="250" width="14" height="12" rx="2" fill="#999" stroke="#222" stroke-width="1.2"/>
                    <!-- Ombra leggera sotto la piega finale per dare profondità -->
                    <path d="M 61,218 L 279,218 L 279,240 Q 279,254 265,254 L 75,254 Q 61,254 61,240 Z" fill="rgba(0,0,0,0.20)" style="pointer-events:none;"/>
                    <!-- Piega finale che scende a chiudere sopra il bottone (stessa stoffa, bordo visibile) -->
                    <path d="M 60,142 Q 60,128 74,128 L 266,128 Q 280,128 280,142 L 280,232 Q 280,248 264,248 L 76,248 Q 60,248 60,232 Z" fill="url(#pat_outer)" stroke="#2b1d10" stroke-width="1.8" style="pointer-events:none;"/>
                    <!-- Cucitura della patta finale -->
                    <path d="M 68,238 L 272,238" stroke="rgba(255,255,255,0.5)" stroke-width="1.4" stroke-dasharray="5,4" style="pointer-events:none;"/>
                    <!-- Bottone a pressione metallico (tratteggiato perché è sotto la piega finale) -->
                    <circle cx="170" cy="222" r="12" fill="rgba(207,216,220,0.12)" stroke="#ffffff" stroke-width="1.8" stroke-dasharray="3,2.5" opacity="0.65" style="pointer-events:none;"/>
                    <circle cx="170" cy="222" r="5" fill="none" stroke="#ffffff" stroke-width="1.4" stroke-dasharray="2,2" opacity="0.65" style="pointer-events:none;"/>
                    <text x="170" y="302" font-size="11" font-weight="bold" fill="#fff" text-anchor="middle" opacity="0.88" style="pointer-events:none;">CHIUSO (3 PIEGHE • ~15 x 8 cm)</text>
                </g>

                <!-- VISTA APERTO (VERTICALE: 3 PIEGHE CAPOVOLTE DALL'ALTO AL BASSO) -->
                <g id="groupOpen" style="display:none;">
                    <!-- PANNELLO UNICO: 1ª PIEGA (Scomparto Tabacco) + 2ª PIEGA (Filtri & Zip) -->
                    <g class="interactive-part" onclick="selectPart('right_flap', 'Pannello Unico (Tabacco &amp; Filtri)', 'sacchetto')">
                        <rect x="55" y="26" width="230" height="300" rx="12" fill="url(#pat_right_flap)" stroke="#2b1d10" stroke-width="2"/>
                        <circle class="interactive-part" cx="170" cy="58" r="9" fill="url(#pat_bottone)" stroke="#455a64" stroke-width="1.8" onclick="event.stopPropagation(); selectPart('bottone', 'Accessorio: Bottone a Pressione', 'acc_bottone')"/>
                        <circle cx="170" cy="58" r="3.5" fill="#78909c" style="pointer-events:none;"/>

                        <!-- Linea di piega 1 -->
                        <line x1="48" y1="222" x2="292" y2="222" stroke="#8c6d46" stroke-width="2" stroke-dasharray="6,4" style="pointer-events:none;"/>

                        <!-- Cerniera Zip orizzontale integrata nel pannello unico -->
                        <rect x="57" y="286" width="226" height="18" rx="2" fill="url(#pat_zipper)" onclick="event.stopPropagation(); selectPart('zipper', 'Cerniera Zip Orizzontale', 'cerniera')"/>
                        <line x1="61" y1="295" x2="279" y2="295" stroke="#ccc" stroke-width="2" stroke-dasharray="3,2" style="pointer-events:none;"/>
                        <rect x="281" y="288" width="18" height="14" rx="2" fill="#90a4ae" stroke="#263238" stroke-width="1.2" onclick="event.stopPropagation(); selectPart('zipper', 'Cerniera Zip Orizzontale', 'cerniera')"/>
                    </g>

                    <!-- Linea di piega 2 -->
                    <line x1="48" y1="326" x2="292" y2="326" stroke="#8c6d46" stroke-width="2" stroke-dasharray="6,4"/>

                    <!-- 3ª PIEGA (BASSO): Pannello Cartine -->
                    <rect class="interactive-part" x="55" y="326" width="230" height="128" rx="10" fill="url(#pat_left_panel)" stroke="#2b1d10" stroke-width="2" onclick="selectPart('left_panel', '3ª Piega (Sfondo Cartine)', 'sacchetto')"/>
                    <!-- Taschino Porta Cartine con fessura orizzontale -->
                    <g class="interactive-part" onclick="selectPart('cartine', 'Taschino Porta Cartine', 'sacchetto')">
                        <rect x="74" y="356" width="142" height="82" rx="6" fill="url(#pat_cartine)" stroke="#111" stroke-width="1.8"/>
                        <rect x="96" y="391" width="98" height="12" rx="5" fill="#f4f1ea" stroke="#333" stroke-width="1.2"/>
                    </g>
                </g>
            </svg>
        </div>
    </div>

    <div class="panel">
        <div>
            <h2>Elemento Selezionato:</h2>
            <div class="active-info" id="activePartLabel">Copertina Esterna</div>
            <h2>Scegli Materiale dal Magazzino</h2>
            <div class="grid-fabric" id="fabricGrid"></div>
        </div>

        <form method="POST" action="configuratore_portatabacco.php" style="margin-top:20px;" onsubmit="return prepareCartData()">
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

<script>
const allStoffe = <?= json_encode($stoffe); ?>;
let currentSelectedPart = 'outer';
let currentCategory = 'sacchetto';
let userSelections = {};
let lastRenderedCategory = null;

function switchView(view) {
    document.getElementById('btnClosed').classList.toggle('active', view === 'closed');
    document.getElementById('btnOpen').classList.toggle('active', view === 'open');
    document.getElementById('groupClosed').style.display = view === 'closed' ? 'block' : 'none';
    document.getElementById('groupOpen').style.display = view === 'open' ? 'block' : 'none';
    if (view === 'closed') selectPart('outer', 'Copertina Esterna (Chiuso)', 'sacchetto');
    else selectPart('right_flap', 'Pannello Unico (Tabacco & Filtri)', 'sacchetto');
}
function selectPart(partId, label, cat) {
    currentSelectedPart = partId;
    currentCategory = cat;
    document.getElementById('activePartLabel').innerText = label;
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
        : allStoffe.filter(s => s.sezione === currentCategory);
    if (!filtered.length) {
        lastRenderedCategory = currentCategory;
        grid.innerHTML = `<div class="empty-msg">I materiali per questa sezione verranno riforniti a breve.</div>`;
        return;
    }

    // Se siamo già nella stessa categoria, aggiorniamo solo badge e selezione senza ricaricare le immagini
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
        card.onclick = () => { if (avail > 0) applyFabric(item); };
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
    const required = ['outer','left_panel','cartine','right_flap'];
    const labels = {
        outer: 'Copertina Esterna (Chiuso)',
        left_panel: '3ª Piega (Sfondo Cartine)',
        cartine: 'Taschino Porta Cartine',
        right_flap: 'Pannello Unico (Tabacco & Filtri)',
        bottone: 'Accessorio: Bottone a Pressione'
    };
    const missing = required.filter(p => !userSelections[p]).map(p => labels[p]);
    if (!userSelections.hasOwnProperty('bottone')) missing.push(labels.bottone);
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