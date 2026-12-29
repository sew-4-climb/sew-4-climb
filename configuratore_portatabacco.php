<?php
ini_set('display_errors', 1);
ini_set( 'display_startup_errors', 1);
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
            margin: 0;
            padding: 0;
            color: var(--text-dark);
            height: 100vh;
            overflow: hidden;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 15px 35px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: relative;
            z-index: 10;
        }
        .logo {
            font-weight: 900;
            font-size: 1.1rem;
            letter-spacing: 1px;
            color: var(--text-dark);
            text-decoration: none;
        }
        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .cart-icon {
            position: relative;
            text-decoration: none;
            display: flex;
            align-items: center;
            color: var(--text-dark);
        }
        .cart-badge {
            position: absolute;
            top: -8px;
            right: -10px;
            background: #e53935;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        .main-container {
            display: grid;
            grid-template-columns: 1fr 440px;
            height: calc(100vh - 60px);
            padding: 20px;
            gap: 20px;
            max-width: 1440px;
            margin: 0 auto;
        }
        .preview-container {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: var(--card-radius);
            border: 1px solid rgba(255, 255, 255, 0.65);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            padding: 68px 16px 16px;
            overflow: hidden;
        }
        .view-controls {
            position: absolute;
            top: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 20;
        }
        .btn-view {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 10px 18px;
            border-radius: 30px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease;
            color: var(--text-dark);
        }
        .btn-view:hover {
            background: #ffffff;
            transform: translateY(-1px);
        }
        .btn-view.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 6px 16px rgba(44, 94, 59, 0.28);
        }
        .bag-stage {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 0;
        }
        .photo-stage {
            position: relative;
            width: 100%;
            max-width: 100%;
            max-height: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 0;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 18px 36px rgba(0, 0, 0, 0.10);
            line-height: 0;
        }
        .photo-stage .base-photo {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            user-select: none;
            -webkit-user-drag: none;
            transition: opacity 0.35s ease;
        }
        .photo-stage.hide-base .base-photo {
            opacity: 0;
        }
        .photo-stage .overlay-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            mix-blend-mode: multiply;
            pointer-events: auto;
            transition: opacity 0.25s ease;
        }
        .photo-stage.hide-base .overlay-svg {
            mix-blend-mode: normal;
        }
        .photo-stage .overlay-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            mix-blend-mode: multiply;
            pointer-events: auto;
        }
        .interactive-part {
            cursor: pointer;
            transition: opacity 0.2s ease, filter 0.2s ease, stroke 0.2s ease, stroke-width 0.2s ease;
            stroke: rgba(44, 94, 59, 0.35);
            stroke-width: 1.5px;
            stroke-dasharray: 6, 4;
        }
        .interactive-part:hover {
            opacity: 0.92;
            filter: brightness(0.96);
            stroke: var(--primary);
            stroke-width: 3px;
            stroke-dasharray: none;
        }
        .interactive-part.is-selected {
            stroke: var(--primary);
            stroke-width: 3.5px;
            stroke-dasharray: none;
        }
        .interactive-part.has-fabric {
            filter: url(#fabricDepth);
            stroke: transparent !important;
            stroke-width: 0 !important;
        }
        .interactive-part.has-fabric:hover,
        .interactive-part.has-fabric.is-selected {
            stroke: transparent !important;
            stroke-width: 0 !important;
        }
        #groupClosed .interactive-part.has-fabric {
            filter: url(#fabricDepthClosed);
        }
        .panel {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: var(--card-radius);
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        h2 { font-size: 1.12rem; margin: 0 0 12px 0; font-weight: 800; }
        .active-info {
            background: rgba(44, 94, 59, 0.1);
            border: 1px solid rgba(44, 94, 59, 0.25);
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 22px;
        }
        .grid-fabric { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .fabric-card {
            position: relative;
            border: 2px solid rgba(0, 0, 0, 0.06);
            border-radius: 14px;
            overflow: hidden;
            cursor: pointer;
            text-align: center;
            padding: 6px;
            background: white;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .fabric-card:hover { border-color: var(--primary); transform: translateY(-2px); }
        .fabric-card.selected { border-color: var(--primary); background: rgba(44, 94, 59, 0.08); }
        .fabric-card.disabled { opacity: 0.4; pointer-events: none; filter: grayscale(0.8); }
        .fabric-stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.65);
            color: white;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 3px 7px;
            border-radius: 10px;
        }
        .fabric-stock-badge.low { background: #e65100; }
        .fabric-img { width: 100%; height: 65px; object-fit: cover; border-radius: 8px; }
        .fabric-name { font-size: 0.74rem; font-weight: 700; margin-top: 6px; line-height: 1.25; color: #333; word-break: break-word; }
        .btn-order {
            background: var(--primary);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 35px;
            font-size: 1.05rem;
            font-weight: 800;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            box-shadow: 0 8px 20px rgba(44, 94, 59, 0.3);
            transition: background 0.2s ease, transform 0.2s ease;
        }
        .btn-order:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .empty-msg {
            color: var(--text-muted);
            font-size: 0.88rem;
            grid-column: span 3;
            padding: 22px;
            text-align: center;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 14px;
            border: 1px dashed rgba(0, 0, 0, 0.15);
        }
        /* --- MODALE CUSTOM BRANDED --- */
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
            border: 1px solid rgba(0, 0, 0, 0.05);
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
            .main-container { grid-template-columns: 1fr; height: auto; padding: 10px 10px 96px; gap: 12px; }
            .preview-container { min-height: auto; height: auto; padding: 62px 8px 12px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.72); }
            .view-controls { top: 12px; left: 10px; right: 10px; transform: none; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; justify-content: center; }
            .btn-view { white-space: nowrap; flex-shrink: 0; padding: 8px 14px; font-size: 0.8rem; }
            .bag-stage { width: 100%; height: auto; }
            .photo-stage { width: 100%; max-height: 68vh; border-radius: 0; }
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
                border-top: 1px solid rgba(0, 0, 0, 0.08);
                z-index: 900;
                box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.08);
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
            <!-- VISTA CHIUSO (Foto Reale + Maschere Multiply calibrate sulla foto) -->
            <div class="photo-stage" id="groupClosed">
                <img src="img/configuratore/portatabacco-chiuso-base.jpg" alt="Portatabacco Chiuso Base" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <filter id="fabricDepthClosed" x="-10%" y="-10%" width="120%" height="124%">
                            <feDropShadow dx="0" dy="8" stdDeviation="6" flood-color="#000000" flood-opacity="0.48"/>
                        </filter>
                        <filter id="flapHighlight" x="-8%" y="-15%" width="116%" height="130%">
                            <feGaussianBlur stdDeviation="3.4"/>
                        </filter>
                        <filter id="flapShadowSoft" x="-14%" y="-20%" width="128%" height="160%">
                            <feDropShadow dx="0" dy="11" stdDeviation="8.5" flood-color="#000000" flood-opacity="0.80"/>
                        </filter>
                        <filter id="flapShadowTight" x="-10%" y="-12%" width="120%" height="132%">
                            <feDropShadow dx="0" dy="4" stdDeviation="2.2" flood-color="#000000" flood-opacity="0.85"/>
                        </filter>
                        <pattern id="pat_outer" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                        <clipPath id="clip_outer">
                            <path d="M 86 138 Q 92 132 108 132 L 788 162 Q 828 166 842 216 L 842 477 Q 838 509 836 525 L 832 534 Q 832 570 830 597 Q 810 612 771 612 L 100 562 Q 52 568 56 511 L 62 438 Q 64 328 70 256 L 76 176 Q 80 146 86 138 Z"/>
                        </clipPath>
                    </defs>
                    <!-- Sagoma precisa: corpo completo + patta anteriore chiusa (esclude il cursore metallico della zip) -->
                    <path class="interactive-part"
                          data-part="outer"
                          d="M 86 138 Q 92 132 108 132 L 788 162 Q 828 166 842 216 L 842 477 Q 838 509 836 525 L 832 534 Q 832 570 830 597 Q 810 612 771 612 L 100 562 Q 52 568 56 511 L 62 438 Q 64 328 70 256 L 76 176 Q 80 146 86 138 Z"
                          fill="url(#pat_outer)"
                          onclick="selectPart('outer', 'Copertina Esterna (Chiuso)', 'sacchetto')"/>
                    <!-- 1. Luce morbida sul bordo superiore della patta (volume dello spessore stoffa) -->
                    <path id="flapHighlightPath"
                          d="M 83 149 L 74 423 Q 79 476 131 485 L 306 509 Q 562 520 673 521 L 674 519 L 789 518 Q 836 526 840 477"
                          fill="none"
                          stroke="#ffffff"
                          stroke-opacity="0.72"
                          stroke-width="5.5"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          transform="translate(0, -4)"
                          style="pointer-events:none; mix-blend-mode:screen; filter: url(#flapHighlight);"/>
                    <!-- 2. Ombra diffusa che proietta la patta sul corpo sottostante -->
                    <path id="flapShadowSoftPath"
                          class="flap-crease-3d"
                          data-part="flap_crease"
                          d="M 83 149 L 74 423 Q 79 476 131 485 L 306 509 Q 562 520 673 521 L 674 519 L 789 518 Q 836 526 840 477"
                          fill="none"
                          stroke="#000000"
                          stroke-opacity="0.62"
                          stroke-width="10"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          style="pointer-events:none; filter: url(#flapShadowSoft);"/>
                    <!-- 3. Ombra di contatto netta lungo la piega -->
                    <path id="flapShadowTightPath"
                          d="M 83 149 L 74 423 Q 79 476 131 485 L 306 509 Q 562 520 673 521 L 674 519 L 789 518 Q 836 526 840 477"
                          fill="none"
                          stroke="#000000"
                          stroke-opacity="0.82"
                          stroke-width="3.2"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          style="pointer-events:none; filter: url(#flapShadowTight);"/>

                    <!-- Maschera di ombre reali (pieghe, cuciture e grana della tela) applicata sopra il render finale -->
                    <image id="shadowMaskClosed"
                           href="img/configuratore/portatabacco-chiuso-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           clip-path="url(#clip_outer)"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>

            <!-- VISTA APERTO (Foto Reale + Maschere Multiply calibrate sulla foto) -->
            <div class="photo-stage" id="groupOpen" style="display:none;">
                <img src="img/configuratore/portatabacco-aperto-base.jpg" alt="Portatabacco Aperto Base" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <filter id="fabricDepth" x="-10%" y="-10%" width="120%" height="122%">
                            <feDropShadow dx="0" dy="5" stdDeviation="4.5" flood-color="#000000" flood-opacity="0.42"/>
                        </filter>
                        <filter id="zipPullShadow" x="-20%" y="-20%" width="150%" height="150%">
                            <feDropShadow dx="1" dy="2.5" stdDeviation="2" flood-color="#000000" flood-opacity="0.55"/>
                        </filter>
                        <pattern id="zipTeethRelief" width="10" height="12" patternUnits="userSpaceOnUse">
                            <rect x="0" y="1" width="4.5" height="4.2" rx="1" fill="rgba(255,255,255,0.34)" stroke="rgba(0,0,0,0.42)" stroke-width="0.6"/>
                            <rect x="5" y="6.8" width="4.5" height="4.2" rx="1" fill="rgba(255,255,255,0.22)" stroke="rgba(0,0,0,0.48)" stroke-width="0.6"/>
                        </pattern>
                        <pattern id="pat_right_flap" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_filtri" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_zipper" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_left_panel" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_cartine" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottone" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                    </defs>

                    <!-- 1ª PIEGA (ALTO): Patta Superiore con Bottone -->
                    <path class="interactive-part"
                          data-part="right_flap"
                          d="M 296 50 Q 302 32 320 32 L 642 32 Q 658 32 662 48 L 677 394 Q 486 388 305 397 Z"
                          fill="url(#pat_right_flap)"
                          onclick="selectPart('right_flap', '1ª Piega: Patta Superiore (con Bottone)', 'sacchetto')"/>
                    <circle class="interactive-part" data-part="bottone" cx="482" cy="56" r="14"
                            fill="url(#pat_bottone)"
                            onclick="event.stopPropagation(); selectPart('bottone', 'Accessorio: Bottone a Pressione', 'acc_bottone')"/>

                    <!-- 2ª PIEGA (CENTRO): Tasca Filtri con Cerniera Zip -->
                    <path class="interactive-part"
                          data-part="filtri"
                          d="M 306,396 Q 492,392 678,396 L 684,536 Q 496,542 310,536 Z"
                          fill="url(#pat_filtri)"
                          onclick="selectPart('filtri', '2ª Piega: Tasca Filtri (con Zip)', 'sacchetto')"/>

                    <!-- Cerniera Zip orizzontale (nastro, dentini e cursore in tinta con rilievo e ombre) -->
                    <g class="interactive-part" data-part="zipper"
                       onclick="event.stopPropagation(); selectPart('zipper', 'Cerniera Zip Orizzontale', 'cerniera')">
                        <!-- Nastro base della zip -->
                        <rect x="309" y="441" width="352" height="27" rx="4"
                              fill="url(#pat_zipper)"
                              stroke="rgba(0,0,0,0.35)" stroke-width="1"/>
                        <!-- Cuciture laterali leggere -->
                        <line x1="314" y1="444.5" x2="656" y2="444.5" stroke="rgba(255,255,255,0.32)" stroke-width="1" stroke-dasharray="4,3"/>
                        <line x1="314" y1="464.5" x2="656" y2="464.5" stroke="rgba(0,0,0,0.32)" stroke-width="1" stroke-dasharray="4,3"/>
                        <!-- Canale centrale scuro per dare profondità -->
                        <rect x="311" y="448.5" width="348" height="12" rx="2" fill="rgba(0,0,0,0.26)"/>
                        <!-- Dentini in rilievo (stesso colore base + ombre/luci) -->
                        <rect x="312" y="448.5" width="346" height="12" rx="2" fill="url(#zipTeethRelief)"/>
                        <!-- Cursore e linguetta in tinta con ombra e bordi luminosi -->
                        <g style="filter: url(#zipPullShadow);">
                            <!-- Corpo cursore -->
                            <rect x="652" y="440" width="24" height="29" rx="5"
                                  fill="url(#pat_zipper)"
                                  stroke="rgba(255,255,255,0.48)" stroke-width="1.2"/>
                            <rect x="652" y="440" width="24" height="29" rx="5"
                                  fill="rgba(255,255,255,0.10)"
                                  stroke="rgba(0,0,0,0.45)" stroke-width="0.9"/>
                            <!-- Ponticello centrale -->
                            <rect x="660" y="448" width="8" height="13" rx="2"
                                  fill="rgba(0,0,0,0.28)"
                                  stroke="rgba(255,255,255,0.35)" stroke-width="0.8"/>
                            <!-- Linguetta (pull tab) -->
                            <path d="M 674 446 L 716 449 Q 722 449.5 722 454.5 Q 722 459.5 716 460 L 674 463 Z"
                                  fill="url(#pat_zipper)"
                                  stroke="rgba(255,255,255,0.52)" stroke-width="1.2"/>
                            <path d="M 674 446 L 716 449 Q 722 449.5 722 454.5 Q 722 459.5 716 460 L 674 463 Z"
                                  fill="rgba(255,255,255,0.12)"
                                  stroke="rgba(0,0,0,0.42)" stroke-width="0.8"/>
                            <!-- Foro della linguetta -->
                            <rect x="698" y="451.5" width="15" height="6" rx="2.5"
                                  fill="rgba(0,0,0,0.38)"
                                  stroke="rgba(255,255,255,0.32)" stroke-width="0.7"/>
                        </g>
                    </g>

                    <!-- 3ª PIEGA (BASSO): Pannello Cartine (alzata leggermente per chiudere lo spiraglio bianco) -->
                    <path class="interactive-part"
                          data-part="left_panel"
                          d="M 309 533 L 685 532 L 696 710 Q 702 728 684 724 L 324 722 Q 312 720 311 706 Z"
                          fill="url(#pat_left_panel)"
                          onclick="selectPart('left_panel', '3ª Piega (Sfondo Cartine)', 'sacchetto')"/>

                    <!-- Taschino Porta Cartine (angoli sinistri dritti, angoli destri smussati e fessura ritagliata tramite evenodd) -->
                    <path class="interactive-part"
                          data-part="cartine"
                          fill-rule="evenodd"
                          d="M 312 557 L 572 562 Q 584 562 584 574 L 585 702 Q 585 714 573 714 L 316 712 Z M 330 623 Q 330 617 338 617 L 540 623 Q 548 623 548 630 Q 548 636 540 636 L 338 634 Q 330 634 330 623 Z"
                          fill="url(#pat_cartine)"
                          onclick="event.stopPropagation(); selectPart('cartine', 'Taschino Porta Cartine', 'sacchetto')"/>

                    <!-- Maschera di ombre reali (pieghe, cuciture, zip e tasche) applicata sopra il render finale -->
                    <image id="shadowMaskOpen"
                           href="img/configuratore/portatabacco-aperto-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>
        </div>
    </div>

    <div class="panel">
        <div>
            <h2>Elemento Selezionato:</h2>
            <div class="active-info" id="activePartLabel">Copertina Esterna (Chiuso)</div>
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
    else selectPart('right_flap', '1ª Piega: Patta Superiore (con Bottone)', 'sacchetto');
}

function selectPart(partId, label, cat) {
    currentSelectedPart = partId;
    currentCategory = cat;
    document.getElementById('activePartLabel').innerText = label;
    document.querySelectorAll('.interactive-part').forEach(el => {
        el.classList.toggle('is-selected', el.dataset.part === partId);
    });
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
    const partEl = document.querySelector(`.interactive-part[data-part="${currentSelectedPart}"]`);
    if (partEl) partEl.classList.add('has-fabric');

    // Adatta la linea della piega chiusa alla stoffa scelta (niente riga nera piatta)
    if (currentSelectedPart === 'outer') {
        const soft = document.getElementById('flapShadowSoftPath');
        const tight = document.getElementById('flapShadowTightPath');
        if (soft) {
            soft.setAttribute('stroke', 'url(#pat_outer)');
            soft.setAttribute('stroke-opacity', '0.55');
        }
        if (tight) {
            tight.setAttribute('stroke', 'url(#pat_outer)');
            tight.setAttribute('stroke-opacity', '0.85');
        }
    }

    updateBasePhotoVisibility();
    renderFabricGrid();
}

function updateBasePhotoVisibility() {
    const groupClosed = document.getElementById('groupClosed');
    const groupOpen = document.getElementById('groupOpen');
    const shadowClosed = document.getElementById('shadowMaskClosed');
    const shadowOpen = document.getElementById('shadowMaskOpen');

    if (groupClosed) {
        const closedDone = Boolean(userSelections['outer']);
        groupClosed.classList.toggle('hide-base', closedDone);
        if (shadowClosed) shadowClosed.style.opacity = closedDone ? '0.62' : '0';
    }
    if (groupOpen) {
        const allOpenDone = ['right_flap', 'filtri', 'left_panel', 'cartine'].every(p => Boolean(userSelections[p]));
        groupOpen.classList.toggle('hide-base', allOpenDone);
        if (shadowOpen) shadowOpen.style.opacity = allOpenDone ? '0.62' : '0';
    }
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
    const required = ['outer','left_panel','cartine','filtri','right_flap'];
    const labels = {
        outer: 'Copertina Esterna (Chiuso)',
        left_panel: '3ª Piega (Sfondo Cartine)',
        cartine: 'Taschino Porta Cartine',
        filtri: '2ª Piega: Tasca Filtri (con Zip)',
        right_flap: '1ª Piega: Patta Superiore (con Bottone)',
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

window.onload = function() {
    selectPart('outer', 'Copertina Esterna (Chiuso)', 'sacchetto');
    if (new URLSearchParams(window.location.search).get('calibra') === '1') {
        initCalibrationTool();
    }
};

function initCalibrationTool() {
    const box = document.createElement('div');
    box.style.cssText = 'position:fixed;bottom:14px;left:14px;right:14px;background:#1a1a1a;color:#fff;padding:12px 16px;border-radius:12px;font-family:monospace;font-size:12px;z-index:2000;max-height:170px;overflow:auto;box-shadow:0 10px 30px rgba(0,0,0,0.35);';
    box.innerHTML = '<div style="margin-bottom:6px;color:#4caf50;font-weight:bold;">MODALITÀ CALIBRAZIONE: trascina i pallini rossi sui bordi della foto e copia i tracciati qui sotto</div><div id="calibOut"></div>';
    document.body.appendChild(box);

    const out = document.getElementById('calibOut');
    const paths = document.querySelectorAll('.overlay-svg path.interactive-part, .overlay-svg path.flap-crease-3d');

    function dump() {
        out.innerHTML = '';
        paths.forEach(p => {
            const row = document.createElement('div');
            row.style.marginBottom = '4px';
            row.textContent = p.dataset.part + ': d="' + p.getAttribute('d') + '"';
            out.appendChild(row);
        });
    }

    paths.forEach(path => {
        const svg = path.closest('svg');
        const tokens = path.getAttribute('d').match(/[A-Za-z]|-?\d+(\.\d+)?/g) || [];
        let pts = [];
        for (let i = 0; i < tokens.length; i++) {
            if (/^-?\d/.test(tokens[i]) && /^-?\d/.test(tokens[i + 1])) {
                pts.push({ xIdx: i, yIdx: i + 1, x: parseFloat(tokens[i]), y: parseFloat(tokens[i + 1]) });
                i++;
            }
        }
        pts.forEach(pt => {
            const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            c.setAttribute('cx', pt.x);
            c.setAttribute('cy', pt.y);
            c.setAttribute('r', '7');
            c.setAttribute('fill', '#e53935');
            c.setAttribute('stroke', '#ffffff');
            c.setAttribute('stroke-width', '2');
            c.style.cursor = 'move';
            c.addEventListener('pointerdown', e => {
                e.stopPropagation();
                c.setPointerCapture(e.pointerId);
                const onMove = ev => {
                    const rect = svg.getBoundingClientRect();
                    const nx = Math.round(((ev.clientX - rect.left) / rect.width) * 1000);
                    const ny = Math.round(((ev.clientY - rect.top) / rect.height) * 750);
                    tokens[pt.xIdx] = nx;
                    tokens[pt.yIdx] = ny;
                    c.setAttribute('cx', nx);
                    c.setAttribute('cy', ny);
                    path.setAttribute('d', tokens.join(' '));
                    dump();
                };
                const onUp = () => {
                    c.removeEventListener('pointermove', onMove);
                    c.removeEventListener('pointerup', onUp);
                };
                c.addEventListener('pointermove', onMove);
                c.addEventListener('pointerup', onUp);
            });
            svg.appendChild(c);
        });
    });
    dump();
}
</script>
</body>
</html>