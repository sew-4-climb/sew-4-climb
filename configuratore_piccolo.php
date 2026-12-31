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
            background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 15px 35px; border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: relative; z-index: 10;
        }
        .logo { font-weight: 900; font-size: 1.1rem; letter-spacing: 1px; color: var(--text-dark); text-decoration: none; }
        .nav-right { display: flex; align-items: center; gap: 20px; }
        .cart-icon { position: relative; text-decoration: none; display: flex; align-items: center; color: var(--text-dark); }
        .cart-badge {
            position: absolute; top: -8px; right: -10px; background: #e53935;
            color: white; border-radius: 50%; padding: 2px 6px; font-size: 0.7rem; font-weight: bold;
        }
        .main-container {
            display: grid; grid-template-columns: 1fr 440px;
            height: calc(100vh - 60px); padding: 20px; gap: 20px;
            max-width: 1440px; margin: 0 auto;
        }
        .preview-container {
            position: relative; width: 100%; height: 100%;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.45); backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: var(--card-radius); border: 1px solid rgba(255, 255, 255, 0.65);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            padding: 68px 16px 16px;
            overflow: hidden;
        }
        .view-controls {
            position: absolute; top: 18px; left: 50%; transform: translateX(-50%);
            display: flex; gap: 10px; z-index: 20;
        }
        .btn-view {
            background: rgba(255, 255, 255, 0.9); border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 10px 18px; border-radius: 30px; font-size: 0.84rem; font-weight: 700;
            cursor: pointer; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.25s ease; color: var(--text-dark);
        }
        .btn-view:hover { background: #ffffff; transform: translateY(-1px); }
        .btn-view.active {
            background: var(--primary); color: white; border-color: var(--primary);
            box-shadow: 0 6px 16px rgba(44, 94, 59, 0.28);
        }
        .bag-stage {
            width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            min-height: 0;
        }
        .photo-stage {
            position: relative;
            width: auto;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 0; overflow: hidden;
            background: #ffffff; box-shadow: 0 18px 36px rgba(0, 0, 0, 0.10);
            line-height: 0;
        }
        .photo-stage .base-photo {
            width: 100%; height: 100%; object-fit: fill; display: block;
            user-select: none; -webkit-user-drag: none;
            transition: opacity 0.35s ease;
        }
        .photo-stage .overlay-svg {
            position: absolute; inset: 0; width: 100%; height: 100%;
            mix-blend-mode: multiply; pointer-events: auto;
            transition: opacity 0.25s ease;
        }
        .interactive-part {
            cursor: pointer;
            transition: opacity 0.2s ease, filter 0.2s ease, stroke 0.2s ease, stroke-width 0.2s ease;
            stroke: rgba(44, 94, 59, 0.42);
            stroke-width: 2px;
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
        #groupBack .interactive-part.has-fabric {
            filter: url(#fabricDepthBack);
        }
        .panel {
            background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: var(--card-radius); border: 1px solid rgba(255, 255, 255, 0.8);
            padding: 30px; box-shadow: 0 15px 35px rgba(0, 0, 0, 0.06);
            overflow-y: auto; display: flex; flex-direction: column; justify-content: space-between;
        }
        h2 { font-size: 1.12rem; margin: 0 0 12px 0; font-weight: 800; }
        .active-info {
            background: rgba(44, 94, 59, 0.1); border: 1px solid rgba(44, 94, 59, 0.25);
            border-radius: 12px; padding: 14px 18px; font-size: 0.92rem; font-weight: 700;
            color: var(--primary); margin-bottom: 18px;
        }
        .grid-fabric { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .fabric-card {
            position: relative; border: 2px solid rgba(0, 0, 0, 0.06); border-radius: 14px;
            overflow: hidden; cursor: pointer; transition: transform 0.2s ease, border-color 0.2s ease;
            text-align: center; padding: 6px; background: white;
        }
        .fabric-card:hover { border-color: var(--primary); transform: translateY(-2px); }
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
        .btn-remove-acc:hover { background: rgba(229, 57, 53, 0.14); }
        .btn-order {
            background: var(--primary); color: white; border: none; padding: 18px;
            border-radius: 35px; font-size: 1.05rem; font-weight: 800; cursor: pointer;
            width: 100%; margin-top: 20px; box-shadow: 0 8px 20px rgba(44, 94, 59, 0.3);
            transition: background 0.2s ease, transform 0.2s ease;
        }
        .btn-order:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .empty-msg {
            color: var(--text-muted); font-size: 0.88rem; grid-column: span 3;
            padding: 22px; text-align: center; background: rgba(255, 255, 255, 0.6);
            border-radius: 14px; border: 1px dashed rgba(0, 0, 0, 0.15);
        }
        /* --- MODALE E TOAST CUSTOM BRANDED --- */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0, 0, 0, 0.45); backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            display: flex; align-items: center; justify-content: center;
            z-index: 1000; opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .modal-overlay.active { opacity: 1; pointer-events: auto; }
        .modal-card {
            background: #f4f1ea; border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 24px; width: 90%; max-width: 450px; padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            transform: translateY(20px); transition: transform 0.3s ease; text-align: center;
        }
        .modal-overlay.active .modal-card { transform: translateY(0); }
        .modal-icon-badge {
            width: 56px; height: 56px; background: rgba(229, 57, 53, 0.12);
            color: #d32f2f; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; margin: 0 auto 16px auto;
        }
        .modal-title { font-size: 1.25rem; font-weight: 800; color: var(--text-dark); margin: 0 0 10px 0; }
        .modal-sub { font-size: 0.9rem; color: var(--text-muted); margin-bottom: 18px; line-height: 1.4; }
        .modal-list {
            background: rgba(255, 255, 255, 0.7); border-radius: 14px;
            padding: 12px 18px; text-align: left; font-size: 0.85rem; font-weight: 600;
            color: #333; max-height: 180px; overflow-y: auto; margin-bottom: 22px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .modal-list ul { margin: 0; padding-left: 20px; }
        .modal-list li { margin-bottom: 6px; }
        .modal-list li:last-child { margin-bottom: 0; }
        .btn-modal-close {
            background: var(--primary); color: white; border: none; padding: 14px 28px;
            border-radius: 30px; font-weight: 800; font-size: 0.95rem;
            cursor: pointer; width: 100%; transition: background 0.2s ease;
        }
        .btn-modal-close:hover { background: var(--primary-dark); }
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
            .main-container { grid-template-columns: 1fr; height: auto; padding: 10px 10px 96px; gap: 12px; }
            .preview-container { min-height: auto; height: auto; padding: 62px 8px 12px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.72); }
            .view-controls { top: 12px; left: 10px; right: 10px; transform: none; z-index: 20; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; justify-content: center; }
            .btn-view { white-space: nowrap; flex-shrink: 0; padding: 8px 14px; font-size: 0.8rem; }
            .bag-stage { width: 100%; height: auto; }
            .photo-stage { width: 100%; height: auto; max-height: 68vh; border-radius: 0; }
            .panel { padding: 20px 18px 28px; backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(255, 255, 255, 0.96); }
            .panel form {
                position: fixed; left: 0; right: 0; bottom: 0; margin: 0 !important;
                padding: 12px 16px; background: rgba(255, 255, 255, 0.98);
                backdrop-filter: none; border-top: 1px solid rgba(0, 0, 0, 0.08);
                z-index: 900; box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.08);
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
            <button class="btn-view active" id="btnFront" onclick="switchView('front')">Vista Fronte</button>
            <button class="btn-view" id="btnBack" onclick="switchView('back')">Vista Retro</button>
        </div>

        <div class="bag-stage">
            <!-- VISTA FRONTE (Foto base fantasma 4:3) -->
            <div class="photo-stage" id="groupFront">
                <img src="img/configuratore/piccolo-fronte-base.jpg" alt="Sacchettino Piccolo Fronte" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <filter id="fabricDepth" x="-10%" y="-10%" width="120%" height="124%">
                            <feDropShadow dx="0" dy="7" stdDeviation="5.5" flood-color="#000000" flood-opacity="0.45"/>
                        </filter>
                        <filter id="seamContrast">
                            <feColorMatrix type="matrix" values="
                                1.25 0    0    0 -0.10
                                0    1.25 0    0 -0.10
                                0    0    1.25 0 -0.10
                                0    0    0    1  0"/>
                        </filter>
                        <filter id="topCreaseShadow" x="-12%" y="-15%" width="124%" height="145%">
                            <feDropShadow dx="0" dy="6" stdDeviation="4.5" flood-color="#000000" flood-opacity="0.65"/>
                        </filter>
                        <clipPath id="clip_top_front">
                            <path d="M 406 214 L 394 214 L 385 214 L 379 216 L 373 220 L 365 224 L 358 230 L 352 236 L 348 239 L 346 245 L 344 253 L 346 261 L 350 266 L 354 274 L 356 282 L 358 286 L 362 289 L 362 293 L 367 299 L 365 303 L 365 313 L 365 320 L 365 332 L 367 336 L 371 343 L 369 349 L 369 359 L 369 366 L 369 372 L 371 380 L 379 386 L 388 391 L 396 395 L 402 399 L 408 403 L 415 409 L 427 413 L 437 416 L 444 418 L 452 420 L 463 422 L 473 424 L 487 424 L 500 422 L 515 422 L 527 422 L 540 420 L 556 420 L 571 420 L 588 416 L 602 413 L 617 411 L 631 405 L 635 401 L 642 393 L 646 388 L 652 384 L 656 380 L 660 376 L 660 368 L 658 363 L 658 361 L 660 355 L 665 345 L 671 336 L 675 328 L 679 316 L 679 307 L 681 301 L 681 297 L 683 291 L 687 284 L 687 280 L 683 272 L 679 268 L 677 263 L 671 257 L 665 251 L 662 247 L 652 243 L 646 243 L 646 239 L 644 234 L 640 230 L 637 224 L 633 222 L 625 216 L 615 213 L 612 213 L 612 216 L 612 222 L 612 230 L 612 232 L 612 236 L 619 241 L 623 245 L 629 249 L 631 253 L 631 255 L 635 261 L 638 264 L 644 266 L 650 268 L 654 270 L 654 272 L 654 274 L 650 276 L 642 276 L 637 278 L 633 282 L 627 284 L 621 288 L 615 289 L 613 291 L 608 291 L 598 291 L 593 290 L 583 288 L 574 286 L 562 286 L 549 284 L 537 283 L 526 283 L 510 281 L 494 280 L 482 279 L 460 275 L 450 273 L 438 270 L 429 268 L 413 266 L 402 263 L 387 261 L 373 259 L 373 257 L 377 251 L 383 249 L 387 245 L 390 241 L 396 241 L 404 241 L 410 239 L 410 224 Z"/>
                        </clipPath>
                        <pattern id="pat_top_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_back_panel_front" patternUnits="userSpaceOnUse" x="395" y="200" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_brush" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                    </defs>

                    <!-- Bordo interno del Pannello Schiena (visibile dietro il pile nella vista fronte) -->
                    <path class="interactive-part"
                          data-part="back_panel"
                          d="M 410 238 L 410 232 L 410 226 L 410 222 L 408 216 L 410 214 L 415 213 L 421 213 L 427 213 L 437 213 L 444 213 L 450 213 L 456 211 L 458 209 L 462 209 L 467 209 L 473 209 L 481 209 L 487 209 L 494 207 L 500 207 L 512 207 L 517 207 L 521 207 L 527 207 L 531 207 L 535 207 L 540 207 L 546 207 L 552 207 L 558 207 L 563 207 L 567 207 L 571 207 L 577 209 L 583 209 L 585 209 L 590 209 L 592 209 L 598 209 L 602 209 L 604 209 L 608 211 L 612 211 L 612 216 L 612 222 L 612 228 L 612 234 L 612 236 L 606 236 L 592 236 L 581 234 L 569 234 L 562 232 L 550 232 L 537 232 L 529 230 L 519 232 L 500 234 L 479 234 L 467 236 L 454 238 L 442 236 L 433 238 L 421 238 L 415 239 L 412 239 L 410 239 Z"
                          stroke-linejoin="round"
                          stroke-linecap="round"
                          fill="url(#pat_back_panel_front)"
                          onclick="event.stopPropagation(); selectPart('back_panel', 'Pannello Schiena &amp; Fondo (Unico)', 'sacchetto')"/>

                    <!-- Fascia Superiore (Coulisse) — lascia scoperto il pile nero interno -->
                    <path class="interactive-part"
                          data-part="top_front"
                          d="M 406 214 L 394 214 L 385 214 L 379 216 L 373 220 L 365 224 L 358 230 L 352 236 L 348 239 L 346 245 L 344 253 L 346 261 L 350 266 L 354 274 L 356 282 L 358 286 L 362 289 L 362 293 L 367 299 L 365 303 L 365 313 L 365 320 L 365 332 L 367 336 L 371 343 L 369 349 L 369 359 L 369 366 L 369 372 L 371 380 L 379 386 L 388 391 L 396 395 L 402 399 L 408 403 L 415 409 L 427 413 L 437 416 L 444 418 L 452 420 L 463 422 L 473 424 L 487 424 L 500 422 L 515 422 L 527 422 L 540 420 L 556 420 L 571 420 L 588 416 L 602 413 L 617 411 L 631 405 L 635 401 L 642 393 L 646 388 L 652 384 L 656 380 L 660 376 L 660 368 L 658 363 L 658 361 L 660 355 L 665 345 L 671 336 L 675 328 L 679 316 L 679 307 L 681 301 L 681 297 L 683 291 L 687 284 L 687 280 L 683 272 L 679 268 L 677 263 L 671 257 L 665 251 L 662 247 L 652 243 L 646 243 L 646 239 L 644 234 L 640 230 L 637 224 L 633 222 L 625 216 L 615 213 L 612 213 L 612 216 L 612 222 L 612 230 L 612 232 L 612 236 L 619 241 L 623 245 L 629 249 L 631 253 L 631 255 L 635 261 L 638 264 L 644 266 L 650 268 L 654 270 L 654 272 L 654 274 L 650 276 L 642 276 L 637 278 L 633 282 L 627 284 L 621 288 L 615 289 L 613 291 L 608 291 L 598 291 L 593 290 L 583 288 L 574 286 L 562 286 L 549 284 L 537 283 L 526 283 L 510 281 L 494 280 L 482 279 L 460 275 L 450 273 L 438 270 L 429 268 L 413 266 L 402 263 L 387 261 L 373 259 L 373 257 L 377 251 L 383 249 L 387 245 L 390 241 L 396 241 L 404 241 L 410 239 L 410 224 Z"
                          fill="url(#pat_top_front)"
                          onclick="selectPart('top_front', 'Fascia Superiore (Coulisse)', 'sacchetto')"/>

                    <!-- Cuciture e ombre naturali fatte risalire dalla foto base sopra la stoffa -->
                    <image href="img/configuratore/piccolo-fronte-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           clip-path="url(#clip_top_front)"
                           style="pointer-events:none; mix-blend-mode:multiply; opacity:0.42; filter:url(#seamContrast);"/>

                    <!-- Ombra morbida di stacco e cucitura inferiore sulla fascia superiore -->
                    <path d="M 375 384 L 377 384 L 385 388 L 394 395 L 406 403 L 423 411 L 442 420 L 463 424 L 477 424 L 500 422 L 519 422 L 544 420 L 563 420 L 583 416 L 602 414 L 615 413 L 625 409 L 635 403 L 640 401 L 642 395 L 644 391 L 646 388 L 650 384 L 656 384"
                          fill="none"
                          stroke="#000000"
                          stroke-opacity="0.32"
                          stroke-width="3.2"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          style="pointer-events:none; filter:url(#topCreaseShadow);"/>
                    <path d="M 380 379 Q 512 424 652 379"
                          fill="none"
                          stroke="rgba(255,255,255,0.42)"
                          stroke-width="1.2"
                          stroke-dasharray="4,3.5"
                          style="pointer-events:none;"/>

                    <!-- Corpo Inferiore (Fronte) -->
                    <path class="interactive-part"
                          data-part="bottom_front"
                          d="M 366 367 L 366 364 L 364 373 L 365 379 L 365 381 L 363 382 L 362 388 L 361 395 L 361 408 L 362 413 L 362 419 L 364 426 L 366 433 L 370 437 L 371 441 L 374 449 L 378 455 L 381 459 L 383 463 L 385 465 L 387 468 L 385 471 L 384 474 L 382 479 L 381 481 L 379 485 L 376 489 L 375 492 L 374 496 L 373 501 L 373 504 L 371 508 L 369 513 L 367 516 L 365 519 L 366 523 L 365 527 L 365 531 L 364 534 L 364 536 L 366 541 L 367 544 L 373 551 L 376 554 L 380 558 L 382 561 L 384 563 L 387 564 L 390 568 L 393 572 L 396 576 L 400 579 L 403 581 L 417 589 L 423 594 L 431 599 L 438 602 L 444 604 L 449 607 L 454 610 L 459 612 L 467 617 L 474 617 L 482 622 L 492 625 L 503 628 L 508 630 L 515 633 L 523 633 L 528 630 L 533 628 L 538 628 L 544 625 L 551 622 L 559 620 L 567 617 L 572 615 L 582 615 L 590 612 L 595 607 L 603 607 L 608 605 L 612 602 L 614 599 L 618 593 L 622 590 L 626 588 L 634 585 L 637 582 L 643 576 L 649 568 L 652 560 L 655 551 L 658 547 L 660 542 L 662 536 L 663 528 L 666 522 L 666 514 L 666 507 L 669 502 L 669 496 L 671 491 L 671 485 L 669 477 L 668 471 L 669 465 L 669 460 L 668 454 L 665 448 L 665 442 L 662 434 L 662 428 L 660 422 L 662 413 L 663 403 L 663 393 L 663 385 L 662 379 L 662 376 L 657 379 L 654 383 L 648 387 L 645 391 L 642 394 L 637 399 L 634 403 L 628 407 L 620 411 L 611 413 L 600 414 L 589 416 L 580 419 L 572 420 L 558 420 L 543 422 L 531 422 L 518 423 L 505 423 L 491 425 L 478 425 L 463 423 L 451 420 L 438 417 L 425 413 L 414 408 L 402 400 L 389 393 L 380 388 L 372 383 L 369 374 Z"
                          stroke-linejoin="round"
                          stroke-linecap="round"
                          fill="url(#pat_bottom_front)"
                          onclick="selectPart('bottom_front', 'Corpo Inferiore (Fronte)', 'sacchetto')"/>

                    <!-- Maschera di ombre reali (pieghe, cuciture, profondità) applicata sopra il render finale -->
                    <image id="shadowMaskFront"
                           href="img/configuratore/piccolo-fronte-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>

            <!-- VISTA RETRO (Foto base fantasma 4:3) -->
            <div class="photo-stage" id="groupBack" style="display:none;">
                <img src="img/configuratore/piccolo-retro-base.jpg" alt="Sacchettino Piccolo Retro" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <filter id="fabricDepthBack" x="-10%" y="-10%" width="120%" height="124%">
                            <feDropShadow dx="0" dy="7" stdDeviation="5.5" flood-color="#000000" flood-opacity="0.45"/>
                        </filter>
                        <pattern id="pat_back_panel" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_passanti" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_top_front_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_front_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                    </defs>

                    <!-- Fascia Superiore (front-up) visibile sul fianco sinistro e sul bordo superiore interno nella vista retro -->
                    <path class="interactive-part"
                          data-part="top_front"
                          d="M 402 205 L 395 205 L 391 203 L 388 202 L 380 202 L 371 202 L 360 199 L 349 197 L 337 196 L 326 194 L 323 193 L 328 190 L 335 188 L 342 185 L 346 183 L 352 183 L 357 180 L 366 180 L 374 177 L 380 177 L 386 176 L 391 176 L 395 174 L 402 174 L 406 174 L 411 173 L 415 173 L 422 173 L 426 171 L 432 171 L 437 171 L 443 171 L 446 171 L 451 171 L 455 170 L 460 170 L 465 170 L 471 170 L 475 170 L 478 170 L 483 170 L 489 170 L 494 170 L 500 170 L 506 170 L 509 170 L 515 170 L 522 170 L 528 171 L 532 171 L 538 171 L 546 171 L 552 173 L 558 173 L 565 174 L 572 174 L 578 176 L 583 176 L 585 177 L 591 179 L 595 179 L 597 179 L 602 180 L 608 182 L 612 183 L 617 185 L 623 188 L 629 190 L 637 185 L 638 210 L 640 219 L 640 230 L 640 236 L 643 240 L 645 245 L 645 270 L 645 280 L 643 296 L 648 294 L 651 293 L 652 290 L 652 287 L 652 283 L 651 280 L 652 274 L 652 270 L 654 268 L 657 247 L 657 243 L 657 237 L 657 231 L 657 223 L 657 216 L 655 210 L 654 207 L 657 202 L 658 193 L 660 188 L 658 183 L 655 177 L 652 171 L 648 168 L 643 165 L 634 162 L 626 159 L 618 156 L 610 155 L 603 153 L 596 152 L 589 151 L 582 150 L 572 149 L 564 147 L 555 147 L 547 146 L 535 145 L 526 145 L 515 145 L 502 145 L 493 144 L 481 144 L 466 144 L 455 145 L 442 144 L 431 144 L 420 145 L 411 146 L 401 147 L 393 149 L 381 150 L 366 152 L 348 155 L 337 159 L 327 160 L 322 161 L 317 164 L 313 165 L 309 168 L 304 169 L 302 172 L 296 174 L 291 178 L 289 181 L 288 185 L 285 189 L 285 194 L 285 198 L 287 203 L 289 208 L 290 209 L 289 213 L 288 215 L 287 218 L 287 223 L 287 227 L 287 233 L 288 236 L 288 241 L 289 243 L 290 245 L 291 247 L 291 250 L 291 252 L 292 254 L 293 255 L 296 255 L 299 254 L 300 255 L 301 256 L 304 255 L 307 252 L 310 249 L 313 247 L 316 245 L 313 243 L 315 240 L 316 235 L 320 233 L 322 235 L 324 237 L 326 240 L 327 242 L 327 245 L 329 249 L 329 253 L 328 255 L 327 259 L 326 259 L 322 260 L 320 258 L 318 256 L 316 256 L 313 259 L 311 260 L 309 261 L 308 262 L 307 263 L 309 264 L 310 265 L 312 265 L 313 265 L 316 267 L 318 270 L 330 281 L 334 283 L 334 285 L 334 287 L 333 290 L 330 292 L 329 295 L 326 299 L 321 301 L 318 305 L 316 305 L 312 304 L 308 298 L 298 291 L 296 289 L 293 287 L 292 283 L 292 290 L 292 295 L 293 297 L 291 298 L 290 299 L 292 304 L 293 306 L 300 314 L 308 316 L 316 319 L 319 323 L 331 325 L 342 327 L 354 328 L 362 329 L 372 332 L 381 333 L 391 333 L 398 333 Z"
                          stroke-linejoin="round"
                          stroke-linecap="round"
                          fill="url(#pat_top_front_back)"
                          onclick="event.stopPropagation(); selectPart('top_front', 'Fascia Superiore (Coulisse)', 'sacchetto')"/>

                    <!-- Corpo Inferiore (front-bottom) visibile sul fianco sinistro e destro nella vista retro -->
                    <path class="interactive-part"
                          data-part="bottom_front"
                          d="M 288 300 L 299 312 L 304 315 L 311 317 L 316 319 L 319 323 L 328 324 L 337 325 L 344 327 L 352 328 L 360 328 L 366 331 L 371 332 L 380 333 L 393 334 L 398 333 L 400 340 L 401 417 L 398 422 L 396 426 L 392 431 L 389 435 L 387 442 L 384 447 L 384 450 L 381 460 L 377 471 L 373 483 L 371 494 L 369 508 L 367 519 L 366 532 L 366 542 L 365 545 L 363 552 L 361 556 L 357 559 L 353 561 L 348 563 L 340 563 L 335 563 L 330 561 L 322 555 L 318 551 L 312 545 L 310 537 L 308 532 L 306 526 L 301 521 L 297 503 L 297 488 L 297 478 L 294 470 L 294 463 L 293 450 L 292 440 L 293 435 L 292 421 L 292 414 L 292 405 L 291 388 L 291 381 L 291 373 L 291 368 L 291 361 L 289 341 L 290 325 L 289 318 L 288 310 Z M 645 295 L 652 292 L 654 289 L 654 294 L 654 299 L 653 305 L 653 309 L 653 314 L 653 319 L 653 324 L 653 332 L 654 340 L 653 346 L 654 352 L 654 358 L 654 364 L 654 369 L 654 380 L 654 387 L 654 395 L 654 404 L 654 409 L 653 416 L 651 421 L 651 426 L 651 431 L 651 435 L 653 443 L 654 452 L 655 456 L 655 462 L 655 465 L 656 471 L 655 476 L 655 479 L 655 486 L 654 492 L 653 497 L 652 505 L 651 507 L 647 507 L 643 508 L 638 509 L 635 509 L 630 510 L 628 510 L 635 500 L 637 491 L 638 486 L 638 479 L 638 469 L 639 462 L 640 456 L 638 449 L 639 443 L 638 436 L 640 421 L 640 412 L 639 400 L 638 392 L 638 382 L 639 372 L 642 361 L 642 355 L 644 341 L 644 323 L 644 313 L 644 307 L 644 301 L 644 296 Z"
                          stroke-linejoin="round"
                          stroke-linecap="round"
                          fill="url(#pat_bottom_front_back)"
                          onclick="event.stopPropagation(); selectPart('bottom_front', 'Corpo Inferiore (Fronte)', 'sacchetto')"/>

                    <!-- Pannello Schiena Unico -->
                    <path class="interactive-part"
                          data-part="back_panel"
                          d="M 406 205 L 403 205 L 410 205 L 416 205 L 420 205 L 426 206 L 430 206 L 434 206 L 438 206 L 440 206 L 443 207 L 446 208 L 448 209 L 452 209 L 455 209 L 461 209 L 464 209 L 470 209 L 475 210 L 481 209 L 485 210 L 491 210 L 493 210 L 498 212 L 500 212 L 502 212 L 504 212 L 509 212 L 512 210 L 516 210 L 521 210 L 527 209 L 535 209 L 538 208 L 545 208 L 552 206 L 558 206 L 564 206 L 570 205 L 578 205 L 583 203 L 589 203 L 592 201 L 597 200 L 600 199 L 607 198 L 611 197 L 615 197 L 622 196 L 625 194 L 627 191 L 630 190 L 634 189 L 636 187 L 639 203 L 638 214 L 639 219 L 639 226 L 638 231 L 638 234 L 640 237 L 642 240 L 643 242 L 644 244 L 645 267 L 645 272 L 645 277 L 644 281 L 643 287 L 643 290 L 643 294 L 642 296 L 644 298 L 644 303 L 644 309 L 644 314 L 643 319 L 643 323 L 644 332 L 644 344 L 642 351 L 642 356 L 642 360 L 640 362 L 639 367 L 638 371 L 638 377 L 638 382 L 638 387 L 639 394 L 639 401 L 639 406 L 640 410 L 640 418 L 640 424 L 639 428 L 638 433 L 638 437 L 638 441 L 639 444 L 638 447 L 638 451 L 640 453 L 639 459 L 639 463 L 638 470 L 638 476 L 638 480 L 638 485 L 637 489 L 636 494 L 635 498 L 633 503 L 630 506 L 629 509 L 628 510 L 626 512 L 624 512 L 616 514 L 598 519 L 585 522 L 575 525 L 564 529 L 556 534 L 551 537 L 538 536 L 519 536 L 509 538 L 502 542 L 496 547 L 490 551 L 484 556 L 480 560 L 472 561 L 462 563 L 452 564 L 440 568 L 430 567 L 422 570 L 410 569 L 402 571 L 399 556 L 373 574 L 361 573 L 345 572 L 337 568 L 335 563 L 336 562 L 338 562 L 340 563 L 344 563 L 346 563 L 351 562 L 354 560 L 356 559 L 360 556 L 363 552 L 366 545 L 367 540 L 402 419 L 401 407 L 399 352 L 402 337 L 399 326 L 397 306 L 399 256 L 400 240 L 401 226 L 402 213 L 402 207 L 403 206 Z"
                          stroke-linejoin="round"
                          stroke-linecap="round"
                          fill="url(#pat_back_panel)"
                          onclick="selectPart('back_panel', 'Pannello Schiena &amp; Fondo (Unico)', 'sacchetto')"/>

                    <!-- Passanti per Laccio / Cintura -->
                    <g id="element_passanti">
                        <path class="interactive-part"
                              data-part="passanti"
                              d="M 498 249 L 500 232 L 533 228 L 533 245 L 533 255 L 533 261 L 533 270 L 533 280 L 531 289 L 529 299 L 525 305 L 523 314 L 521 324 L 517 330 L 515 339 L 496 341 L 487 341 L 490 320 L 492 314 L 496 305 L 500 293 L 504 282 L 504 268 L 504 255 L 502 249 L 502 239 Z M 587 330 L 588 330 L 588 316 L 596 311 L 606 289 L 612 270 L 613 251 L 612 238 L 606 232 L 606 218 L 613 216 L 629 213 L 631 230 L 635 245 L 637 263 L 635 278 L 621 299 L 613 314 L 608 322 L 606 330 L 588 334 Z"
                              stroke-linejoin="round"
                              stroke-linecap="round"
                              fill="url(#pat_passanti)"
                              onclick="event.stopPropagation(); selectPart('passanti', 'Accessorio: Passanti per Laccio / Cintura', 'acc_passanti')"/>
                    </g>

                    <!-- Maschera di ombre reali (pieghe, cuciture, passanti e laccio nero) applicata sopra il render finale -->
                    <image id="shadowMaskBack"
                           href="img/configuratore/piccolo-retro-base.jpg"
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
            <div class="active-info" id="activePartLabel">Fascia Superiore (Coulisse)</div>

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
let userSelections = {};
let lastRenderedCategory = null;

function switchView(view) {
    document.getElementById('btnFront').classList.toggle('active', view === 'front');
    document.getElementById('btnBack').classList.toggle('active', view === 'back');
    document.getElementById('groupFront').style.display = view === 'front' ? 'block' : 'none';
    document.getElementById('groupBack').style.display = view === 'back' ? 'block' : 'none';

    if (view === 'front') selectPart('top_front', 'Fascia Superiore (Coulisse)', 'sacchetto');
    else selectPart('back_panel', 'Pannello Schiena & Fondo (Unico)', 'sacchetto');
}

function selectPart(partId, label, cat) {
    currentSelectedPart = partId;
    currentCategory = cat;
    document.getElementById('activePartLabel').innerText = label;
    document.getElementById('btnRemoveContainer').style.display = (partId === 'brush' || partId === 'passanti') ? 'block' : 'none';
    const el = document.getElementById('element_' + partId);
    if (el) el.style.display = 'block';

    document.querySelectorAll('.interactive-part').forEach(node => {
        node.classList.toggle('is-selected', node.dataset.part === partId);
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

    const patternIdsMap = {
        top_front: ['pat_top_front', 'pat_top_front_back'],
        bottom_front: ['pat_bottom_front', 'pat_bottom_front_back'],
        back_panel: ['pat_back_panel', 'pat_back_panel_front'],
        passanti: ['pat_passanti'],
        brush: ['pat_brush']
    };

    const targetIds = patternIdsMap[currentSelectedPart] || ['pat_' + currentSelectedPart];
    targetIds.forEach(pid => {
        const pat = document.getElementById(pid);
        if (pat) {
            const isUserSpace = pat.getAttribute('patternUnits') === 'userSpaceOnUse';
            const size = isUserSpace ? (parseFloat(pat.getAttribute('width')) || 240) : 1;
            pat.innerHTML = `<image href="img/fabrics/${item.foto}" x="0" y="0" width="${size}" height="${size}" preserveAspectRatio="xMidYMid slice"/>`;
        }
    });

    document.querySelectorAll(`.interactive-part[data-part="${currentSelectedPart}"]`).forEach(el => {
        el.classList.add('has-fabric');
    });

    updateBasePhotoVisibility();
    renderFabricGrid();
}

function updateBasePhotoVisibility() {
    // Manteniamo sempre visibile la foto di base affinché il laccio nero,
    // il cordino e l'interno in pile nero restino sempre visibili e reali
    // anche a configurazione completata (grazie a mix-blend-mode: multiply).
    const groupFront = document.getElementById('groupFront');
    const groupBack = document.getElementById('groupBack');
    if (groupFront) groupFront.classList.remove('hide-base');
    if (groupBack) groupBack.classList.remove('hide-base');

    // Attiva la maschera di ombre reali sopra il render una volta scelte le stoffe
    const frontDone = Boolean(userSelections['top_front'] && userSelections['bottom_front']);
    const backDone = Boolean(userSelections['back_panel']);
    const shadowFront = document.getElementById('shadowMaskFront');
    const shadowBack = document.getElementById('shadowMaskBack');
    if (shadowFront) shadowFront.style.opacity = frontDone ? '0.62' : '0';
    if (shadowBack) shadowBack.style.opacity = backDone ? '0.62' : '0';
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

window.onload = function() {
    selectPart('top_front', 'Fascia Superiore (Coulisse)', 'sacchetto');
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
        <div style="font-size:11px;color:#aaa;margin-bottom:6px;">Trascina i <b>pallini rossi</b> per tappare spiragli. Con <b>➕ Aggiungi punto ON</b> (o <b>Shift + clic</b>) inserisci un nuovo vertice sul bordo. <b>Doppio clic</b> su un pallino per eliminarlo.</div>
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
    const paths = Array.from(document.querySelectorAll('.overlay-svg path.interactive-part'));

    const previewContainer = document.querySelector('.preview-container');
    if (previewContainer) {
        previewContainer.style.overflow = 'auto';
        previewContainer.style.alignItems = 'flex-start';
        previewContainer.style.justifyContent = 'flex-start';
    }
    const bagStage = document.querySelector('.bag-stage');
    if (bagStage) {
        bagStage.style.margin = 'auto';
        bagStage.style.transformOrigin = 'top left';
        bagStage.style.transition = 'max-width 0.12s ease';
    }

    let calibZoom = 1;
    let penMode = false;
    let insertMode = false;
    let penPoints = [];

    function getPathLabel(p) {
        const stage = p.closest('#groupFront') ? 'FRONTE' : (p.closest('#groupBack') ? 'RETRO' : 'VISTA');
        return `[${stage}] ${p.dataset.part || 'pannello'}`;
    }

    function applyCalibZoom(newZoom) {
        calibZoom = Math.max(0.5, Math.min(4, Math.round(newZoom * 100) / 100));
        if (bagStage) {
            bagStage.style.maxWidth = Math.round(520 * calibZoom) + 'px';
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
                const delta = e.deltaY < 0 ? 0.25 : -0.25;
                applyCalibZoom(calibZoom + delta);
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
        const parts = (d || '').split(/(?=[Mm])/);
        parts.forEach(part => {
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
        let t = ((px - x1) * (x2 - x1) + (py - y1) * (y2 - y1)) / l2;
        t = Math.max(0, Math.min(1, t));
        return (px - (x1 + t * (x2 - x1))) ** 2 + (py - (y1 + t * (y2 - y1))) ** 2;
    }

    function insertPointNear(path, nx, ny) {
        const subpaths = parseSubpaths(path.getAttribute('d'));
        if (!subpaths.length) return;
        let best = { dist: Infinity, spIdx: 0, insertAt: 0 };
        subpaths.forEach((pts, spIdx) => {
            for (let i = 0; i < pts.length; i++) {
                const a = pts[i];
                const b = pts[(i + 1) % pts.length];
                const d = distToSegmentSq(nx, ny, a.x, a.y, b.x, b.y);
                if (d < best.dist) {
                    best = { dist: d, spIdx, insertAt: i + 1 };
                }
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
                e.preventDefault();
                e.stopPropagation();
                penPoints.push({ x: nx, y: ny });
                updatePenPath();
            } else if (insertMode || e.shiftKey) {
                e.preventDefault();
                e.stopPropagation();
                insertPointNear(path, nx, ny);
            }
        }, true);
    });

    sel.addEventListener('change', () => {
        penPoints = [];
        renderHandles();
    });

    btnPen.addEventListener('click', () => {
        penMode = !penMode;
        if (penMode) {
            insertMode = false;
            btnInsert.textContent = '➕ Aggiungi punto: OFF';
            btnInsert.style.background = '#6a1b9a';
        }
        btnPen.textContent = penMode ? '✏️ Penna: ON' : '✏️ Penna: OFF';
        btnPen.style.background = penMode ? '#e65100' : '#2c5e3b';
        penPoints = [];
        document.querySelectorAll('.overlay-svg').forEach(svg => {
            svg.style.cursor = penMode ? 'crosshair' : 'default';
        });
        renderHandles();
    });

    btnInsert.addEventListener('click', () => {
        insertMode = !insertMode;
        if (insertMode) {
            penMode = false;
            btnPen.textContent = '✏️ Penna: OFF';
            btnPen.style.background = '#2c5e3b';
        }
        btnInsert.textContent = insertMode ? '➕ Aggiungi punto: ON' : '➕ Aggiungi punto: OFF';
        btnInsert.style.background = insertMode ? '#8e24aa' : '#6a1b9a';
        document.querySelectorAll('.overlay-svg').forEach(svg => {
            svg.style.cursor = insertMode ? 'copy' : 'default';
        });
        renderHandles();
    });

    btnUndo.addEventListener('click', () => {
        if (penPoints.length > 0) {
            penPoints.pop();
            updatePenPath();
        }
    });

    btnClear.addEventListener('click', () => {
        penPoints = [];
        const path = getActivePath();
        if (path) {
            path.setAttribute('d', '');
            dump();
        }
    });

    btnCopy.addEventListener('click', () => {
        const text = paths.map(p => `${getPathLabel(p)}: d="${p.getAttribute('d')}"`).join('\n');
        navigator.clipboard?.writeText(text);
        btnCopy.textContent = '✓ Copiato!';
        setTimeout(() => { btnCopy.textContent = '📋 Copia tutto'; }, 1500);
    });

    renderHandles();
    dump();
}
</script>
</body>
</html>