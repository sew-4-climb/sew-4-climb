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
            width: auto;
            height: 100%;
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
            object-fit: fill;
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
            .photo-stage { width: 100%; height: auto; max-height: 68vh; border-radius: 0; }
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
                        <pattern id="pat_outer" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                    </defs>
                    <!-- Sagoma precisa: corpo completo + patta anteriore chiusa (esclude il cursore metallico della zip) -->
                    <path class="interactive-part"
                          data-part="outer"
                          d="M 86 138 L 94 132 L 105 134 L 115 135 L 126 138 L 132 140 L 161 142 L 233 145 L 301 147 L 321 148 L 359 150 L 391 150 L 417 151 L 446 153 L 476 153 L 507 151 L 539 154 L 566 155 L 605 157 L 638 157 L 662 158 L 692 160 L 725 161 L 762 160 L 792 161 L 807 163 L 815 169 L 825 174 L 833 181 L 839 189 L 841 201 L 845 218 L 848 229 L 849 236 L 851 248 L 855 256 L 859 268 L 861 278 L 863 292 L 864 303 L 865 313 L 865 325 L 868 336 L 869 349 L 869 361 L 871 370 L 873 380 L 873 394 L 874 406 L 877 420 L 880 431 L 880 444 L 881 457 L 883 475 L 883 485 L 881 504 L 872 511 L 859 518 L 845 516 L 825 517 L 801 516 L 770 515 L 742 511 L 710 509 L 675 509 L 642 508 L 614 509 L 592 509 L 564 509 L 532 509 L 499 505 L 466 504 L 432 502 L 395 500 L 355 497 L 313 494 L 281 496 L 254 496 L 223 491 L 191 488 L 155 485 L 123 482 L 98 473 L 85 461 L 77 443 L 72 424 L 73 392 L 79 382 L 88 367 L 88 340 L 87 315 L 86 295 L 83 274 L 76 266 L 70 286 L 67 308 L 66 323 L 65 339 L 68 355 L 70 373 L 68 385 L 67 402 L 67 417 L 66 434 L 66 458 L 62 493 L 62 517 L 62 531 L 62 550 L 65 557 L 76 560 L 103 564 L 217 572 L 363 579 L 398 585 L 428 585 L 455 586 L 521 590 L 561 590 L 591 596 L 623 597 L 657 601 L 704 604 L 738 606 L 766 608 L 791 613 L 807 613 L 820 608 L 827 599 L 832 588 L 836 569 L 834 551 L 829 533 L 827 528 L 829 519 L 727 510 L 677 508 L 648 508 L 623 508 L 579 508 L 543 508 L 530 508 L 502 504 L 479 506 L 448 503 L 411 501 L 364 497 L 329 494 L 305 494 L 280 497 L 250 496 L 218 492 L 191 488 L 161 487 L 138 485 L 113 479 L 102 471 L 89 462 L 80 451 L 75 433 L 70 419 L 71 397 L 75 387 L 82 378 L 89 365 L 88 344 L 84 278 L 79 269 L 79 263 Z"
                          fill="url(#pat_outer)"
                          onclick="selectPart('outer', 'Copertina Esterna (Chiuso)', 'sacchetto')"/>

                    <!-- Maschera di ombre reali presa direttamente dalla foto originale (senza clip sulle sagome) -->
                    <image id="shadowMaskClosed"
                           href="img/configuratore/portatabacco-chiuso-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>

            <!-- VISTA APERTO (Foto Reale + Maschere Multiply calibrate sulla foto) -->
            <div class="photo-stage" id="groupOpen" style="display:none;">
                <img src="img/configuratore/portatabacco-aperto-base.jpg" alt="Portatabacco Aperto Base" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <filter id="fabricDepth" x="-10%" y="-10%" width="120%" height="124%">
                            <feDropShadow dx="0" dy="7" stdDeviation="5.5" flood-color="#000000" flood-opacity="0.42"/>
                        </filter>
                        <pattern id="pat_right_flap" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                        <pattern id="pat_filtri" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                        <pattern id="pat_left_panel" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                        <pattern id="pat_cartine" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1">
                            <rect width="1" height="1" fill="transparent"/>
                        </pattern>
                    </defs>

                    <!-- 1ª Piega: Patta Superiore (con Bottone) -->
                    <path class="interactive-part"
                          data-part="right_flap"
                          d="M 302 57 L 307 49 L 320 46 L 332 43 L 348 43 L 364 41 L 384 40 L 400 39 L 414 39 L 428 38 L 440 38 L 450 38 L 456 38 L 465 38 L 476 38 L 487 37 L 494 37 L 503 38 L 509 39 L 514 39 L 519 39 L 525 37 L 542 36 L 555 34 L 571 34 L 583 33 L 597 32 L 610 31 L 620 30 L 628 30 L 635 28 L 640 28 L 647 29 L 652 31 L 657 36 L 660 44 L 661 53 L 662 64 L 662 74 L 662 86 L 662 95 L 662 106 L 663 116 L 662 125 L 662 136 L 661 140 L 660 151 L 660 160 L 660 170 L 660 182 L 662 195 L 662 203 L 663 213 L 664 221 L 666 231 L 667 240 L 667 250 L 670 266 L 671 277 L 671 286 L 672 292 L 672 299 L 672 307 L 673 316 L 673 326 L 674 337 L 674 342 L 674 355 L 675 363 L 674 373 L 674 384 L 677 393 L 667 394 L 649 395 L 634 395 L 605 394 L 584 394 L 565 394 L 541 394 L 519 394 L 501 394 L 478 394 L 455 394 L 434 394 L 409 395 L 384 397 L 366 399 L 348 400 L 328 401 L 316 400 L 306 400 L 302 390 L 300 376 L 299 361 L 298 350 L 300 334 L 297 315 L 296 298 L 297 281 L 295 241 L 297 202 L 296 158 L 296 134 L 297 104 L 297 82 L 295 73 L 295 63 L 300 55 L 304 52 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_right_flap)"
                          onclick="selectPart('right_flap', '1ª Piega: Patta Superiore (con Bottone)', 'sacchetto')"/>

                    <!-- 2ª Piega: Tasca Filtri (con Zip) -->
                    <path class="interactive-part"
                          data-part="filtri"
                          d="M 313 523 L 312 523 L 337 526 L 348 528 L 361 529 L 377 529 L 391 530 L 417 534 L 437 536 L 467 539 L 497 540 L 519 541 L 533 543 L 547 546 L 557 548 L 570 548 L 584 548 L 592 544 L 599 543 L 608 544 L 626 543 L 647 544 L 661 543 L 678 542 L 693 540 L 690 522 L 688 509 L 685 497 L 685 486 L 683 476 L 683 472 L 646 470 L 614 472 L 587 472 L 555 473 L 524 474 L 479 473 L 438 473 L 394 473 L 358 474 L 326 475 L 311 473 L 308 464 L 308 448 L 308 443 L 307 441 L 308 426 L 307 405 L 307 402 L 354 401 L 370 400 L 387 399 L 402 395 L 423 394 L 443 394 L 458 394 L 478 394 L 497 394 L 513 394 L 529 393 L 543 395 L 565 394 L 587 394 L 606 394 L 628 395 L 648 395 L 662 394 L 675 393 L 681 393 L 682 400 L 682 411 L 683 423 L 682 433 L 651 438 L 630 438 L 602 440 L 570 441 L 544 441 L 512 441 L 480 441 L 443 441 L 414 440 L 382 442 L 359 444 L 339 445 L 321 446 L 309 445 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_filtri)"
                          onclick="selectPart('filtri', '2ª Piega: Tasca Filtri (con Zip)', 'sacchetto')"/>

                    <!-- 3ª Piega: Sfondo Cartine -->
                    <path class="interactive-part"
                          data-part="left_panel"
                          d="M 310 524 L 348 529 L 374 529 L 395 531 L 412 533 L 433 533 L 452 538 L 471 540 L 495 540 L 514 540 L 531 543 L 548 548 L 562 548 L 574 550 L 588 548 L 595 543 L 612 543 L 631 543 L 650 543 L 669 543 L 688 540 L 693 540 L 695 562 L 698 574 L 698 588 L 698 605 L 700 619 L 700 636 L 700 648 L 702 655 L 707 667 L 710 679 L 710 688 L 710 700 L 705 710 L 698 717 L 686 721 L 676 724 L 664 724 L 652 724 L 636 721 L 621 719 L 600 721 L 586 721 L 552 721 L 531 719 L 505 719 L 474 717 L 452 717 L 431 717 L 410 719 L 393 719 L 379 719 L 362 717 L 345 719 L 331 719 L 319 717 L 314 712 L 312 700 L 310 686 L 312 667 L 312 648 L 312 626 L 312 602 L 310 581 L 310 564 L 310 552 L 310 538 L 310 529 L 310 524 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_left_panel)"
                          onclick="selectPart('left_panel', '3ª Piega (Sfondo Cartine)', 'sacchetto')"/>

                    <!-- Taschino Porta Cartine (con asola ritagliata) -->
                    <path class="interactive-part"
                          data-part="cartine"
                          fill-rule="evenodd"
                          d="M 588 576 L 593 590 L 593 605 L 590 621 L 590 638 L 588 660 L 590 686 L 588 698 L 586 714 L 567 717 L 536 714 L 507 714 L 467 712 L 436 712 L 398 712 L 355 707 L 324 705 L 314 693 L 314 671 L 317 657 L 314 633 L 314 621 L 314 619 L 314 614 L 312 588 L 312 567 L 312 548 L 317 543 L 340 545 L 364 548 L 386 548 L 414 552 L 452 557 L 483 560 L 512 562 L 540 564 L 569 567 L 581 569 L 588 571 Z M 318 621 L 334 621 L 350 622 L 366 624 L 388 626 L 413 626 L 434 628 L 454 628 L 471 629 L 486 633 L 500 633 L 516 637 L 532 640 L 538 644 L 536 651 L 518 653 L 482 653 L 450 651 L 420 649 L 389 646 L 361 640 L 339 635 L 323 629 L 320 624 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_cartine)"
                          onclick="event.stopPropagation(); selectPart('cartine', 'Taschino Porta Cartine', 'sacchetto')"/>

                    <!-- Maschera di ombre reali presa direttamente dalla foto originale -->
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
        groupClosed.classList.remove('hide-base');
        if (shadowClosed) shadowClosed.style.opacity = closedDone ? '0.58' : '0';
    }
    if (groupOpen) {
        const allOpenDone = ['right_flap', 'filtri', 'left_panel', 'cartine'].every(p => Boolean(userSelections[p]));
        groupOpen.classList.remove('hide-base');
        if (shadowOpen) shadowOpen.style.opacity = allOpenDone ? '0.58' : '0';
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
    box.style.cssText = 'position:fixed;bottom:14px;left:14px;right:14px;background:#1a1a1a;color:#fff;padding:12px 16px;border-radius:12px;font-family:monospace;font-size:12px;z-index:2000;max-height:210px;overflow:auto;box-shadow:0 10px 30px rgba(0,0,0,0.35);';
    box.innerHTML = `
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
            <span style="color:#4caf50;font-weight:bold;">MODALITÀ CALIBRAZIONE:</span>
            <select id="calibPartSelect" style="background:#333;color:#fff;border:1px solid #555;padding:4px 8px;border-radius:6px;font-size:12px;"></select>
            <button type="button" id="calibBtnPen" style="background:#2c5e3b;color:#fff;border:none;padding:5px 10px;border-radius:6px;cursor:pointer;font-weight:bold;">✏️ Penna: OFF</button>
            <button type="button" id="calibBtnInsert" style="background:#6a1b9a;color:#fff;border:none;padding:5px 10px;border-radius:6px;cursor:pointer;font-weight:bold;">➕ Aggiungi punto: OFF</button>
            <button type="button" id="calibBtnUndo" style="background:#555;color:#fff;border:none;padding:5px 10px;border-radius:6px;cursor:pointer;">↩ Annulla punto</button>
            <button type="button" id="calibBtnClear" style="background:#c62828;color:#fff;border:none;padding:5px 10px;border-radius:6px;cursor:pointer;">🗑 Svuota tracciato</button>
            <button type="button" id="calibBtnCopy" style="background:#1976d2;color:#fff;border:none;padding:5px 10px;border-radius:6px;cursor:pointer;">📋 Copia tutto</button>
            <span style="margin-left:auto;display:inline-flex;align-items:center;gap:6px;">
                <button type="button" id="calibZoomOut" style="background:#444;color:#fff;border:none;padding:4px 9px;border-radius:6px;cursor:pointer;font-weight:bold;">−</button>
                <span id="calibZoomVal" style="min-width:44px;text-align:center;color:#4caf50;font-weight:bold;">100%</span>
                <button type="button" id="calibZoomIn" style="background:#444;color:#fff;border:none;padding:4px 9px;border-radius:6px;cursor:pointer;font-weight:bold;">+</button>
                <button type="button" id="calibZoomReset" style="background:#555;color:#fff;border:none;padding:4px 8px;border-radius:6px;cursor:pointer;">Reset</button>
            </span>
        </div>
        <div style="font-size:11px;color:#aaa;margin-bottom:6px;">Trascina i <b>pallini rossi</b> per tappare spiragli. Con <b>➕ Aggiungi punto ON</b> (o <b>Shift + clic</b>) inserisci un vertice. <b>Doppio clic</b> per eliminarlo.</div>
        <div id="calibOut"></div>
    `;
    document.body.appendChild(box);

    const out = document.getElementById('calibOut');
    const sel = document.getElementById('calibPartSelect');
    const btnPen = document.getElementById('calibBtnPen');
    const btnInsert = document.getElementById('calibBtnInsert');
    const btnUndo = document.getElementById('calibBtnUndo');
    const btnClear = document.getElementById('calibBtnClear');
    const btnCopy = document.getElementById('calibBtnCopy');
    const btnZoomIn = document.getElementById('calibZoomIn');
    const btnZoomOut = document.getElementById('calibZoomOut');
    const btnZoomReset = document.getElementById('calibZoomReset');
    const zoomVal = document.getElementById('calibZoomVal');
    const paths = Array.from(document.querySelectorAll('.overlay-svg path.interactive-part, .overlay-svg path.flap-crease-3d'));

    const previewContainer = document.querySelector('.preview-container');
    if (previewContainer) {
        previewContainer.style.overflow = 'auto';
        previewContainer.style.alignItems = 'flex-start';
        previewContainer.style.justifyContent = 'flex-start';
    }
    const bagStage = document.querySelector('.bag-stage');
    if (bagStage) {
        bagStage.style.margin = 'auto';
        bagStage.style.height = 'auto';
        bagStage.style.transformOrigin = 'top left';
        bagStage.style.transition = 'max-width 0.12s ease';
    }

    let calibZoom = 1;
    let penMode = false;
    let insertMode = false;
    let penPoints = [];

    function getPathLabel(p) {
        const stage = p.closest('#groupClosed') ? 'CHIUSO' : (p.closest('#groupOpen') ? 'APERTO' : 'VISTA');
        return `[${stage}] ${p.dataset.part || 'pannello'}`;
    }

    function applyCalibZoom(newZoom) {
        calibZoom = Math.max(0.5, Math.min(4, Math.round(newZoom * 100) / 100));
        if (bagStage) {
            bagStage.style.maxWidth = Math.round(560 * calibZoom) + 'px';
        }
        zoomVal.textContent = Math.round(calibZoom * 100) + '%';
    }

    btnZoomIn.addEventListener('click', () => applyCalibZoom(calibZoom + 0.5));
    btnZoomOut.addEventListener('click', () => applyCalibZoom(calibZoom - 0.5));
    btnZoomReset.addEventListener('click', () => applyCalibZoom(1));

    if (previewContainer) {
        previewContainer.addEventListener('wheel', e => {
            if (e.ctrlKey || e.metaKey || e.altKey) {
                e.preventDefault();
                applyCalibZoom(calibZoom + (e.deltaY < 0 ? 0.25 : -0.25));
            }
        }, { passive: false });
    }

    paths.forEach((p, idx) => {
        const opt = document.createElement('option');
        opt.value = String(idx);
        opt.textContent = getPathLabel(p);
        sel.appendChild(opt);
    });

    function getActivePath() {
        const idx = parseInt(sel.value, 10);
        return (!Number.isNaN(idx) && paths[idx]) ? paths[idx] : paths[0];
    }

    function dump() {
        out.innerHTML = '';
        paths.forEach(p => {
            const row = document.createElement('div');
            row.style.marginBottom = '4px';
            row.textContent = getPathLabel(p) + ': d="' + p.getAttribute('d') + '"';
            out.appendChild(row);
        });
    }

    function parseSubpaths(d) {
        const subpaths = [];
        (d || '').split(/(?=[Mm])/).forEach(part => {
            const tokens = part.match(/[A-Za-z]|-?\d+(\.\d+)?/g) || [];
            const pts = [];
            for (let i = 0; i < tokens.length; i++) {
                if (/^-?\d/.test(tokens[i]) && /^-?\d/.test(tokens[i + 1])) {
                    pts.push({ x: parseFloat(tokens[i]), y: parseFloat(tokens[i + 1]) });
                    i++;
                }
            }
            if (pts.length) subpaths.push(pts);
        });
        return subpaths;
    }

    function buildPathFromSubpaths(subpaths) {
        return subpaths.map(pts =>
            pts.map((pt, i) => (i === 0 ? `M ${Math.round(pt.x)} ${Math.round(pt.y)}` : `L ${Math.round(pt.x)} ${Math.round(pt.y)}`)).join(' ') + (pts.length > 2 ? ' Z' : '')
        ).join(' ');
    }

    function distToSegmentSq(px, py, x1, y1, x2, y2) {
        const l2 = (x2 - x1) ** 2 + (y2 - y1) ** 2;
        if (l2 === 0) return (px - x1) ** 2 + (py - y1) ** 2;
        let t = Math.max(0, Math.min(1, ((px - x1) * (x2 - x1) + (py - y1) * (y2 - y1)) / l2));
        return (px - (x1 + t * (x2 - x1))) ** 2 + (py - (y1 + t * (y2 - y1))) ** 2;
    }

    function insertPointNear(path, nx, ny) {
        const subpaths = parseSubpaths(path.getAttribute('d'));
        if (!subpaths.length) return;
        let best = { dist: Infinity, spIdx: 0, insertAt: 0 };
        subpaths.forEach((pts, spIdx) => {
            for (let i = 0; i < pts.length; i++) {
                const a = pts[i], b = pts[(i + 1) % pts.length];
                const d = distToSegmentSq(nx, ny, a.x, a.y, b.x, b.y);
                if (d < best.dist) best = { dist: d, spIdx, insertAt: i + 1 };
            }
        });
        subpaths[best.spIdx].splice(best.insertAt, 0, { x: nx, y: ny });
        path.setAttribute('d', buildPathFromSubpaths(subpaths));
        renderHandles();
        dump();
    }

    function renderHandles() {
        document.querySelectorAll('.calib-handle').forEach(el => el.remove());
        if (penMode) return;
        const activePath = getActivePath();
        if (!activePath) return;
        const svg = activePath.closest('svg');
        const subpaths = parseSubpaths(activePath.getAttribute('d'));
        subpaths.forEach((pts, spIdx) => {
            pts.forEach((pt, ptIdx) => {
                const c = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                c.setAttribute('class', 'calib-handle');
                c.setAttribute('cx', pt.x);
                c.setAttribute('cy', pt.y);
                c.setAttribute('r', '5.5');
                c.setAttribute('fill', '#e53935');
                c.setAttribute('stroke', '#ffffff');
                c.setAttribute('stroke-width', '1.8');
                c.style.cursor = 'move';
                c.addEventListener('dblclick', e => {
                    e.stopPropagation();
                    if (pts.length > 3) {
                        subpaths[spIdx].splice(ptIdx, 1);
                        activePath.setAttribute('d', buildPathFromSubpaths(subpaths));
                        renderHandles();
                        dump();
                    }
                });
                c.addEventListener('pointerdown', e => {
                    e.stopPropagation();
                    c.setPointerCapture(e.pointerId);
                    const onMove = ev => {
                        const rect = svg.getBoundingClientRect();
                        const nx = Math.round(((ev.clientX - rect.left) / rect.width) * 1000);
                        const ny = Math.round(((ev.clientY - rect.top) / rect.height) * 750);
                        subpaths[spIdx][ptIdx] = { x: nx, y: ny };
                        c.setAttribute('cx', nx);
                        c.setAttribute('cy', ny);
                        activePath.setAttribute('d', buildPathFromSubpaths(subpaths));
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
    }

    function updatePenPath() {
        const path = getActivePath();
        if (!path || penPoints.length === 0) return;
        const d = penPoints.map((pt, i) => (i === 0 ? `M ${pt.x} ${pt.y}` : `L ${pt.x} ${pt.y}`)).join(' ') + (penPoints.length > 2 ? ' Z' : '');
        path.setAttribute('d', d);
        dump();
    }

    document.querySelectorAll('.overlay-svg').forEach(svg => {
        svg.addEventListener('click', e => {
            const path = getActivePath();
            if (!path || path.closest('svg') !== svg) return;
            const rect = svg.getBoundingClientRect();
            const nx = Math.round(((e.clientX - rect.left) / rect.width) * 1000);
            const ny = Math.round(((e.clientY - rect.top) / rect.height) * 750);
            if (penMode) {
                e.preventDefault(); e.stopPropagation();
                penPoints.push({ x: nx, y: ny });
                updatePenPath();
            } else if (insertMode || e.shiftKey) {
                e.preventDefault(); e.stopPropagation();
                insertPointNear(path, nx, ny);
            }
        }, true);
    });

    sel.addEventListener('change', () => { penPoints = []; renderHandles(); });
    btnPen.addEventListener('click', () => {
        penMode = !penMode;
        if (penMode) { insertMode = false; btnInsert.textContent = '➕ Aggiungi punto: OFF'; btnInsert.style.background = '#6a1b9a'; }
        btnPen.textContent = penMode ? '✏️ Penna: ON' : '✏️ Penna: OFF';
        btnPen.style.background = penMode ? '#e65100' : '#2c5e3b';
        penPoints = [];
        document.querySelectorAll('.overlay-svg').forEach(svg => { svg.style.cursor = penMode ? 'crosshair' : 'default'; });
        renderHandles();
    });
    btnInsert.addEventListener('click', () => {
        insertMode = !insertMode;
        if (insertMode) { penMode = false; btnPen.textContent = '✏️ Penna: OFF'; btnPen.style.background = '#2c5e3b'; }
        btnInsert.textContent = insertMode ? '➕ Aggiungi punto: ON' : '➕ Aggiungi punto: OFF';
        btnInsert.style.background = insertMode ? '#8e24aa' : '#6a1b9a';
        document.querySelectorAll('.overlay-svg').forEach(svg => { svg.style.cursor = insertMode ? 'copy' : 'default'; });
        renderHandles();
    });
    btnUndo.addEventListener('click', () => { if (penPoints.length > 0) { penPoints.pop(); updatePenPath(); } });
    btnClear.addEventListener('click', () => { penPoints = []; const path = getActivePath(); if (path) { path.setAttribute('d', ''); dump(); } });
    btnCopy.addEventListener('click', () => {
        navigator.clipboard?.writeText(paths.map(p => `${getPathLabel(p)}: d="${p.getAttribute('d')}"`).join('\n'));
        btnCopy.textContent = '✓ Copiato!';
        setTimeout(() => { btnCopy.textContent = '📋 Copia tutto'; }, 1500);
    });

    renderHandles();
    dump();
}
</script>
</body>
</html>