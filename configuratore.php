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
        'nome' => 'Chalk Bag Custom Sew 4 Climb',
        'prezzo' => 30.00,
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
    <title>Configuratore Sacchettone Boulder — Sew 4 Climb</title>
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
        }
        .photo-stage .overlay-svg {
            position: absolute; inset: 0; width: 100%; height: 100%;
            mix-blend-mode: multiply;
            pointer-events: auto;
        }
        .interactive-part {
            cursor: pointer;
            transition: opacity 0.2s ease, stroke 0.2s ease, stroke-width 0.2s ease;
            stroke: rgba(44, 94, 59, 0.55);
            stroke-width: 2.2px;
            stroke-dasharray: 6, 4;
        }
        .interactive-part:hover {
            stroke: var(--primary);
            stroke-width: 3.5px;
            stroke-dasharray: none;
        }
        .interactive-part.is-selected {
            stroke: var(--primary);
            stroke-width: 4px;
            stroke-dasharray: none;
        }
        .interactive-part.has-fabric {
            stroke: transparent !important;
            stroke-width: 0 !important;
        }
        .interactive-part[data-part="zipper"].has-fabric {
            fill-opacity: 0.78;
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
        .btn-order {
            background: var(--primary); color: white; border: none; padding: 18px;
            border-radius: 35px; font-size: 1.05rem; font-weight: 800; cursor: pointer;
            width: 100%; margin-top: 20px; box-shadow: 0 8px 20px rgba(44, 94, 59, 0.3);
        }
        .btn-order:hover { background: var(--primary-dark); }
        .empty-msg {
            color: var(--text-muted); font-size: 0.88rem; grid-column: span 3;
            padding: 22px; text-align: center; background: rgba(255, 255, 255, 0.6);
            border-radius: 14px; border: 1px dashed rgba(0, 0, 0, 0.15);
        }
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0, 0, 0, 0.45); backdrop-filter: blur(6px);
            display: flex; align-items: center; justify-content: center;
            z-index: 1000; opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .modal-overlay.active { opacity: 1; pointer-events: auto; }
        .modal-card {
            background: #f4f1ea; border-radius: 24px; width: 90%; max-width: 450px; padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2); text-align: center;
        }
        .modal-list {
            background: rgba(255, 255, 255, 0.7); border-radius: 14px;
            padding: 12px 18px; text-align: left; font-size: 0.85rem; font-weight: 600;
            color: #333; max-height: 180px; overflow-y: auto; margin-bottom: 22px;
        }
        .btn-modal-close {
            background: var(--primary); color: white; border: none; padding: 14px 28px;
            border-radius: 30px; font-weight: 800; font-size: 0.95rem; cursor: pointer; width: 100%;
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
            .main-container { grid-template-columns: 1fr; height: auto; padding: 10px 10px 96px; gap: 12px; }
            .preview-container { min-height: auto; height: auto; padding: 62px 8px 12px; }
            .view-controls { top: 12px; left: 10px; right: 10px; transform: none; overflow-x: auto; justify-content: center; }
            .btn-view { white-space: nowrap; flex-shrink: 0; padding: 8px 14px; font-size: 0.8rem; }
            .bag-stage { width: 100%; height: auto; }
            .photo-stage { width: 100%; height: auto; max-height: 68vh; border-radius: 0; }
            .panel form {
                position: fixed; left: 0; right: 0; bottom: 0; margin: 0 !important;
                padding: 12px 16px; background: rgba(255, 255, 255, 0.98);
                border-top: 1px solid rgba(0, 0, 0, 0.08); z-index: 900;
            }
            .btn-order { margin-top: 0; padding: 15px; font-size: 1rem; }
        }
    </style>
</head>
<body>

<div class="header">
    <a href="catalogo.php" class="logo">&larr; CATALOGO</a>
    <span style="font-weight:800; font-size:0.95rem; color:var(--primary);">Sacchettino Grande (Boulder) — 30,00 €</span>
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
            <button class="btn-view" id="btnBack" onclick="switchView('back')">Vista Retro (Zip)</button>
            <button class="btn-view" id="btnBottom" onclick="switchView('bottom')">Dal Basso (Fondo)</button>
        </div>

        <div class="bag-stage">
            <!-- VISTA FRONTE (Foto base neutra 4:3) -->
            <div class="photo-stage" id="groupFront">
                <img src="img/configuratore/grande-fronte-base.jpg" alt="Sacchettone Boulder Fronte" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <pattern id="pat_side_left" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_side_right" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_top_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_front" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_base_front" patternUnits="userSpaceOnUse" x="360" y="610" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_tag" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_brush" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <clipPath id="clip_front_shadows">
                            <path d="M 363 678 L 364 678 L 371 672 L 379 669 L 386 663 L 388 656 L 388 649 L 389 638 L 388 628 L 386 613 L 384 603 L 384 594 L 384 587 L 386 579 L 389 571 L 389 560 L 391 546 L 393 538 L 391 535 L 391 531 L 393 528 L 393 522 L 391 517 L 391 512 L 391 504 L 389 501 L 389 496 L 389 487 L 391 481 L 393 472 L 391 463 L 391 454 L 389 444 L 388 437 L 386 426 L 386 415 L 384 401 L 386 388 L 386 379 L 386 371 L 386 363 L 386 354 L 386 351 L 384 344 L 382 333 L 382 326 L 384 319 L 384 313 L 384 308 L 380 297 L 375 278 L 373 263 L 368 244 L 361 221 L 352 199 L 348 187 L 343 172 L 341 160 L 339 153 L 318 160 L 311 164 L 303 167 L 299 169 L 295 172 L 289 171 L 286 174 L 280 179 L 270 183 L 252 191 L 249 193 L 243 196 L 248 208 L 254 204 L 259 203 L 264 201 L 268 201 L 270 206 L 273 206 L 279 204 L 284 203 L 307 192 L 318 187 L 320 183 L 325 187 L 327 196 L 332 208 L 336 217 L 339 226 L 338 229 L 325 237 L 295 249 L 295 256 L 291 258 L 286 262 L 280 268 L 275 272 L 270 274 L 264 274 L 263 278 L 255 288 L 250 297 L 246 306 L 245 315 L 245 326 L 246 335 L 248 342 L 250 347 L 248 351 L 245 360 L 245 372 L 245 385 L 243 394 L 243 403 L 243 424 L 241 437 L 243 446 L 241 456 L 243 471 L 245 479 L 248 490 L 250 499 L 250 506 L 250 517 L 255 546 L 257 558 L 259 569 L 259 578 L 264 592 L 264 604 L 270 615 L 275 624 L 284 629 L 293 637 L 300 642 L 311 649 L 321 656 L 332 662 L 341 669 L 354 674 L 363 678 Z"/>
                            <path d="M 721 624 L 723 629 L 729 628 L 732 624 L 736 619 L 739 613 L 743 601 L 746 598 L 749 591 L 750 585 L 750 578 L 751 572 L 752 566 L 754 559 L 755 549 L 754 538 L 755 530 L 754 511 L 755 504 L 754 496 L 754 490 L 754 485 L 754 479 L 754 472 L 755 464 L 755 457 L 754 451 L 752 443 L 752 435 L 751 426 L 750 417 L 749 410 L 749 403 L 746 393 L 743 382 L 740 371 L 738 360 L 735 351 L 733 339 L 731 329 L 727 316 L 726 310 L 725 303 L 724 296 L 724 289 L 721 280 L 721 273 L 721 264 L 721 257 L 720 249 L 715 245 L 713 239 L 711 234 L 708 229 L 708 224 L 710 216 L 711 213 L 708 208 L 706 203 L 704 198 L 702 192 L 700 189 L 699 180 L 699 174 L 698 170 L 698 165 L 696 161 L 699 160 L 700 158 L 701 152 L 700 149 L 699 146 L 694 143 L 688 141 L 686 139 L 685 135 L 681 133 L 677 130 L 670 127 L 665 126 L 669 132 L 673 140 L 674 147 L 679 155 L 682 161 L 685 164 L 686 172 L 689 180 L 693 195 L 698 204 L 699 209 L 700 221 L 702 229 L 702 236 L 704 248 L 704 254 L 707 257 L 707 264 L 710 274 L 711 289 L 712 297 L 713 304 L 717 318 L 719 328 L 720 339 L 720 346 L 721 353 L 727 363 L 730 372 L 732 380 L 736 390 L 740 434 L 740 440 L 740 453 L 740 466 L 743 477 L 744 485 L 743 495 L 743 502 L 743 515 L 743 521 L 743 530 L 743 538 L 744 543 L 745 562 L 745 572 L 743 588 L 741 596 L 738 604 L 734 610 L 730 617 L 729 619 Z"/>
                            <path d="M 339 151 L 357 147 L 384 142 L 395 142 L 404 138 L 421 137 L 441 133 L 470 129 L 495 126 L 507 124 L 525 122 L 561 122 L 580 122 L 604 122 L 620 122 L 629 122 L 636 122 L 641 124 L 652 124 L 659 126 L 664 126 L 673 140 L 675 149 L 679 158 L 684 165 L 688 178 L 691 187 L 695 199 L 698 208 L 700 219 L 702 228 L 704 237 L 704 246 L 704 254 L 709 258 L 707 269 L 709 278 L 711 287 L 713 296 L 713 306 L 716 319 L 718 329 L 720 338 L 720 346 L 720 349 L 705 351 L 691 353 L 680 353 L 671 353 L 657 356 L 632 360 L 604 363 L 570 367 L 543 367 L 514 374 L 486 372 L 459 374 L 427 378 L 398 381 L 389 383 L 388 383 L 385 368 L 387 356 L 382 338 L 382 331 L 382 322 L 386 317 L 384 308 L 382 303 L 379 296 L 377 281 L 377 269 L 373 256 L 366 242 L 361 222 L 352 203 L 350 190 L 343 174 L 339 154 Z"/>
                            <path d="M 389 656 L 404 662 L 420 662 L 432 663 L 461 660 L 493 656 L 514 654 L 543 653 L 570 651 L 598 646 L 625 646 L 648 642 L 688 635 L 709 629 L 720 624 L 729 619 L 736 608 L 743 594 L 745 579 L 746 569 L 745 553 L 743 528 L 743 515 L 743 499 L 743 485 L 741 472 L 741 456 L 741 446 L 741 433 L 739 417 L 738 404 L 734 385 L 730 376 L 729 365 L 725 356 L 721 351 L 720 347 L 689 353 L 671 353 L 657 354 L 641 358 L 621 360 L 596 363 L 564 367 L 546 365 L 536 369 L 525 372 L 516 372 L 502 372 L 482 372 L 450 374 L 421 378 L 407 379 L 396 381 L 389 381 L 386 385 L 384 396 L 384 406 L 386 417 L 388 429 L 389 442 L 391 449 L 391 458 L 391 465 L 393 471 L 391 478 L 389 485 L 391 499 L 391 504 L 391 512 L 391 517 L 395 524 L 391 529 L 393 537 L 391 542 L 389 565 L 388 572 L 384 583 L 384 594 L 384 603 L 386 617 L 389 629 L 389 649 Z"/>
                            <path d="M 363 678 L 389 656 L 404 662 L 432 663 L 493 656 L 543 653 L 598 646 L 648 642 L 688 635 L 720 624 L 721 628 L 700 638 L 656 648 L 598 656 L 520 666 L 444 674 L 386 678 Z"/>
                        </clipPath>
                    </defs>

                    <path class="interactive-part" data-part="side_left"
                          d="M 363 678 L 364 678 L 371 672 L 379 669 L 386 663 L 388 656 L 388 649 L 389 638 L 388 628 L 386 613 L 384 603 L 384 594 L 384 587 L 386 579 L 389 571 L 389 560 L 391 546 L 393 538 L 391 535 L 391 531 L 393 528 L 393 522 L 391 517 L 391 512 L 391 504 L 389 501 L 389 496 L 389 487 L 391 481 L 393 472 L 391 463 L 391 454 L 389 444 L 388 437 L 386 426 L 386 415 L 384 401 L 386 388 L 386 379 L 386 371 L 386 363 L 386 354 L 386 351 L 384 344 L 382 333 L 382 326 L 384 319 L 384 313 L 384 308 L 380 297 L 375 278 L 373 263 L 368 244 L 361 221 L 352 199 L 348 187 L 343 172 L 341 160 L 339 153 L 318 160 L 311 164 L 303 167 L 299 169 L 295 172 L 289 171 L 286 174 L 280 179 L 270 183 L 252 191 L 249 193 L 243 196 L 248 208 L 254 204 L 259 203 L 264 201 L 268 201 L 270 206 L 273 206 L 279 204 L 284 203 L 307 192 L 318 187 L 320 183 L 325 187 L 327 196 L 332 208 L 336 217 L 339 226 L 338 229 L 325 237 L 295 249 L 295 256 L 291 258 L 286 262 L 280 268 L 275 272 L 270 274 L 264 274 L 263 278 L 255 288 L 250 297 L 246 306 L 245 315 L 245 326 L 246 335 L 248 342 L 250 347 L 248 351 L 245 360 L 245 372 L 245 385 L 243 394 L 243 403 L 243 424 L 241 437 L 243 446 L 241 456 L 243 471 L 245 479 L 248 490 L 250 499 L 250 506 L 250 517 L 255 546 L 257 558 L 259 569 L 259 578 L 264 592 L 264 604 L 270 615 L 275 624 L 284 629 L 293 637 L 300 642 L 311 649 L 321 656 L 332 662 L 341 669 L 354 674 L 363 678 Z"
                          stroke-linejoin="round" fill="url(#pat_side_left)"
                          onclick="selectPart('side_left', 'Fianco Sinistro', 'sacchetto')"/>

                    <path class="interactive-part" data-part="side_right"
                          d="M 721 624 L 723 629 L 729 628 L 732 624 L 736 619 L 739 613 L 743 601 L 746 598 L 749 591 L 750 585 L 750 578 L 751 572 L 752 566 L 754 559 L 755 549 L 754 538 L 755 530 L 754 511 L 755 504 L 754 496 L 754 490 L 754 485 L 754 479 L 754 472 L 755 464 L 755 457 L 754 451 L 752 443 L 752 435 L 751 426 L 750 417 L 749 410 L 749 403 L 746 393 L 743 382 L 740 371 L 738 360 L 735 351 L 733 339 L 731 329 L 727 316 L 726 310 L 725 303 L 724 296 L 724 289 L 721 280 L 721 273 L 721 264 L 721 257 L 720 249 L 715 245 L 713 239 L 711 234 L 708 229 L 708 224 L 710 216 L 711 213 L 708 208 L 706 203 L 704 198 L 702 192 L 700 189 L 699 180 L 699 174 L 698 170 L 698 165 L 696 161 L 699 160 L 700 158 L 701 152 L 700 149 L 699 146 L 694 143 L 688 141 L 686 139 L 685 135 L 681 133 L 677 130 L 670 127 L 665 126 L 669 132 L 673 140 L 674 147 L 679 155 L 682 161 L 685 164 L 686 172 L 689 180 L 693 195 L 698 204 L 699 209 L 700 221 L 702 229 L 702 236 L 704 248 L 704 254 L 707 257 L 707 264 L 710 274 L 711 289 L 712 297 L 713 304 L 717 318 L 719 328 L 720 339 L 720 346 L 721 353 L 727 363 L 730 372 L 732 380 L 736 390 L 740 434 L 740 440 L 740 453 L 740 466 L 743 477 L 744 485 L 743 495 L 743 502 L 743 515 L 743 521 L 743 530 L 743 538 L 744 543 L 745 562 L 745 572 L 743 588 L 741 596 L 738 604 L 734 610 L 730 617 L 729 619 Z"
                          stroke-linejoin="round" fill="url(#pat_side_right)"
                          onclick="selectPart('side_right', 'Fianco Destro', 'sacchetto')"/>

                    <path class="interactive-part" data-part="top_front"
                          d="M 339 151 L 357 147 L 384 142 L 395 142 L 404 138 L 421 137 L 441 133 L 470 129 L 495 126 L 507 124 L 525 122 L 561 122 L 580 122 L 604 122 L 620 122 L 629 122 L 636 122 L 641 124 L 652 124 L 659 126 L 664 126 L 673 140 L 675 149 L 679 158 L 684 165 L 688 178 L 691 187 L 695 199 L 698 208 L 700 219 L 702 228 L 704 237 L 704 246 L 704 254 L 709 258 L 707 269 L 709 278 L 711 287 L 713 296 L 713 306 L 716 319 L 718 329 L 720 338 L 720 346 L 720 349 L 705 351 L 691 353 L 680 353 L 671 353 L 657 356 L 632 360 L 604 363 L 570 367 L 543 367 L 514 374 L 486 372 L 459 374 L 427 378 L 398 381 L 389 383 L 388 383 L 385 368 L 387 356 L 382 338 L 382 331 L 382 322 L 386 317 L 384 308 L 382 303 L 379 296 L 377 281 L 377 269 L 373 256 L 366 242 L 361 222 L 352 203 L 350 190 L 343 174 L 339 154 Z"
                          stroke-linejoin="round" fill="url(#pat_top_front)"
                          onclick="selectPart('top_front', 'Parte Superiore (Fronte)', 'sacchetto')"/>

                    <path class="interactive-part" data-part="bottom_front"
                          d="M 389 656 L 404 662 L 420 662 L 432 663 L 461 660 L 493 656 L 514 654 L 543 653 L 570 651 L 598 646 L 625 646 L 648 642 L 688 635 L 709 629 L 720 624 L 729 619 L 736 608 L 743 594 L 745 579 L 746 569 L 745 553 L 743 528 L 743 515 L 743 499 L 743 485 L 741 472 L 741 456 L 741 446 L 741 433 L 739 417 L 738 404 L 734 385 L 730 376 L 729 365 L 725 356 L 721 351 L 720 347 L 689 353 L 671 353 L 657 354 L 641 358 L 621 360 L 596 363 L 564 367 L 546 365 L 536 369 L 525 372 L 516 372 L 502 372 L 482 372 L 450 374 L 421 378 L 407 379 L 396 381 L 389 381 L 386 385 L 384 396 L 384 406 L 386 417 L 388 429 L 389 442 L 391 449 L 391 458 L 391 465 L 393 471 L 391 478 L 389 485 L 391 499 L 391 504 L 391 512 L 391 517 L 395 524 L 391 529 L 393 537 L 391 542 L 389 565 L 388 572 L 384 583 L 384 594 L 384 603 L 386 617 L 389 629 L 389 649 Z"
                          stroke-linejoin="round" fill="url(#pat_bottom_front)"
                          onclick="selectPart('bottom_front', 'Corpo Inferiore (Fronte)', 'sacchetto')"/>

                    <!-- Bordo del Fondo visibile sotto al corpo inferiore nella vista Fronte -->
                    <path class="interactive-part" data-part="bottom_base"
                          d="M 363 678 L 389 656 L 404 662 L 432 663 L 493 656 L 543 653 L 598 646 L 648 642 L 688 635 L 720 624 L 721 628 L 700 638 L 656 648 L 598 656 L 520 666 L 444 674 L 386 678 Z"
                          stroke-linejoin="round" fill="url(#pat_bottom_base_front)"
                          onclick="selectPart('bottom_base', 'Base del Fondo (Vista dal Basso)', 'sacchetto')"/>

                    <g id="element_tag">
                        <path class="interactive-part" data-part="tag"
                              d="M 384 202 L 526 178 L 540 278 L 398 302 Z"
                              stroke-linejoin="round" fill="url(#pat_tag)"
                              onclick="event.stopPropagation(); selectPart('tag', 'Accessorio: Etichetta in Pelle', 'acc_tag')"/>
                    </g>

                    <g id="element_brush">
                        <path class="interactive-part" data-part="brush"
                              d="M 614 508 L 613 526 L 614 535 L 613 538 L 620 538 L 625 537 L 630 537 L 641 535 L 654 535 L 666 531 L 668 531 L 673 531 L 677 533 L 682 531 L 691 531 L 702 529 L 709 529 L 713 528 L 718 526 L 723 526 L 723 526 L 725 521 L 725 515 L 725 510 L 727 503 L 725 497 L 720 497 L 714 497 L 713 499 L 711 501 L 702 501 L 693 501 L 679 501 L 671 501 L 668 503 L 663 503 L 656 504 L 648 504 L 639 506 L 632 504 L 629 504 L 621 506 L 616 506 Z"
                              stroke-linejoin="round" fill="url(#pat_brush)"
                              onclick="event.stopPropagation(); selectPart('brush', 'Accessorio: Porta Spazzolina', 'acc_brush')"/>
                    </g>

                    <!-- Ombre reali in scala di grigi ritagliate sui contorni della stoffa -->
                    <image id="shadowMaskFront"
                           href="img/configuratore/grande-fronte-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           clip-path="url(#clip_front_shadows)"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>

            <!-- VISTA RETRO (Foto base neutra 4:3) -->
            <div class="photo-stage" id="groupBack" style="display:none;">
                <img src="img/configuratore/grande-retro-base.jpg" alt="Sacchettone Boulder Retro" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <pattern id="pat_side_left_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_side_right_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_top_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_back" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_base_back" patternUnits="userSpaceOnUse" x="300" y="610" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_zipper" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <clipPath id="clip_back_shadows">
                            <path d="M 318 637 L 302 638 L 291 640 L 286 640 L 280 635 L 280 628 L 273 621 L 268 610 L 266 601 L 263 592 L 261 587 L 259 579 L 255 569 L 252 563 L 250 553 L 250 544 L 246 533 L 246 522 L 245 513 L 243 504 L 243 494 L 243 485 L 243 476 L 246 465 L 245 458 L 245 451 L 243 444 L 239 435 L 236 424 L 236 410 L 234 392 L 234 379 L 234 371 L 234 354 L 238 344 L 241 329 L 245 322 L 248 317 L 250 308 L 248 299 L 241 292 L 232 281 L 229 271 L 227 258 L 225 251 L 225 242 L 221 233 L 221 221 L 221 213 L 223 210 L 225 206 L 225 201 L 229 199 L 236 197 L 245 197 L 255 196 L 263 194 L 263 190 L 263 181 L 261 183 L 261 176 L 259 171 L 261 165 L 263 160 L 263 153 L 261 151 L 252 151 L 239 151 L 229 156 L 221 158 L 221 153 L 220 147 L 220 142 L 227 140 L 234 138 L 238 135 L 241 135 L 248 137 L 254 137 L 261 135 L 270 133 L 275 133 L 282 131 L 288 133 L 291 133 L 291 144 L 289 156 L 289 171 L 289 185 L 293 213 L 295 229 L 295 242 L 295 254 L 296 269 L 296 279 L 302 285 L 309 288 L 311 299 L 311 310 L 309 319 L 307 328 L 305 333 L 304 337 L 304 346 L 305 353 L 304 365 L 304 378 L 302 385 L 295 394 L 291 403 L 286 408 L 282 413 L 275 428 L 271 431 L 268 440 L 266 447 L 264 458 L 264 469 L 264 483 L 268 501 L 275 512 L 275 517 L 280 526 L 284 537 L 289 544 L 291 554 L 295 560 L 296 569 L 298 578 L 300 596 L 302 612 L 309 624 L 316 633 L 318 637 Z"/>
                            <path d="M 695 647 L 707 646 L 716 644 L 723 637 L 729 628 L 732 615 L 736 608 L 741 594 L 745 579 L 745 567 L 748 551 L 746 538 L 746 522 L 746 515 L 746 504 L 748 494 L 748 481 L 748 465 L 752 451 L 752 440 L 752 429 L 757 419 L 759 413 L 759 406 L 761 401 L 764 388 L 771 383 L 773 374 L 779 360 L 782 342 L 786 329 L 788 315 L 791 299 L 795 283 L 796 267 L 796 256 L 798 244 L 798 235 L 800 228 L 798 226 L 793 221 L 784 219 L 779 213 L 773 206 L 766 199 L 761 192 L 757 185 L 754 179 L 748 178 L 739 178 L 730 178 L 721 178 L 721 174 L 723 167 L 725 160 L 729 158 L 736 158 L 745 158 L 750 156 L 757 156 L 766 160 L 773 162 L 779 165 L 784 167 L 784 162 L 786 153 L 779 149 L 771 146 L 761 140 L 755 138 L 750 138 L 741 142 L 734 144 L 729 142 L 721 140 L 711 140 L 700 140 L 693 140 L 689 149 L 689 165 L 691 174 L 688 187 L 684 194 L 680 204 L 679 212 L 671 219 L 670 226 L 668 233 L 670 242 L 671 251 L 670 265 L 668 283 L 670 292 L 675 294 L 675 303 L 673 312 L 677 319 L 679 328 L 680 335 L 684 347 L 684 356 L 688 367 L 689 378 L 693 390 L 693 401 L 696 410 L 700 419 L 702 426 L 702 438 L 705 451 L 705 458 L 705 469 L 707 479 L 709 490 L 709 508 L 707 529 L 704 549 L 696 567 L 693 587 L 689 601 L 688 619 L 682 631 L 675 644 L 673 649 L 680 644 L 686 644 L 686 644 L 693 646 L 698 647 Z"/>
                            <path d="M 292 134 L 291 141 L 290 158 L 288 172 L 289 187 L 292 199 L 294 218 L 296 236 L 296 256 L 296 273 L 300 282 L 307 288 L 311 292 L 311 301 L 312 305 L 320 305 L 328 303 L 340 303 L 347 303 L 351 303 L 357 303 L 365 303 L 372 303 L 378 300 L 387 298 L 393 298 L 406 297 L 418 297 L 427 297 L 436 298 L 442 299 L 449 300 L 460 304 L 473 305 L 485 305 L 499 305 L 518 303 L 530 303 L 544 301 L 555 301 L 566 299 L 583 299 L 594 296 L 603 295 L 617 294 L 626 294 L 638 291 L 653 289 L 661 289 L 667 288 L 670 286 L 669 279 L 669 267 L 669 260 L 674 246 L 671 238 L 669 231 L 670 223 L 672 216 L 675 214 L 680 210 L 681 203 L 682 194 L 685 188 L 688 185 L 690 174 L 690 168 L 689 158 L 689 150 L 689 145 L 688 138 L 671 137 L 661 140 L 616 140 L 600 141 L 589 140 L 574 140 L 554 141 L 535 141 L 517 142 L 498 142 L 482 141 L 452 142 L 437 141 L 416 142 L 397 142 L 372 141 L 347 141 L 333 142 L 322 143 L 319 138 L 311 136 L 301 135 Z"/>
                            <path d="M 311 305 L 318 304 L 328 303 L 337 303 L 349 304 L 358 303 L 372 303 L 376 300 L 383 298 L 393 297 L 403 297 L 417 297 L 426 297 L 438 297 L 447 299 L 453 300 L 455 303 L 462 303 L 467 305 L 475 305 L 483 305 L 493 305 L 500 305 L 507 305 L 515 304 L 524 303 L 531 303 L 539 303 L 547 303 L 557 303 L 569 303 L 579 300 L 584 299 L 591 298 L 600 298 L 607 297 L 615 297 L 622 297 L 629 295 L 635 295 L 642 292 L 649 291 L 656 291 L 662 291 L 665 291 L 670 291 L 672 295 L 673 301 L 673 306 L 663 304 L 652 306 L 646 307 L 637 307 L 629 308 L 621 308 L 617 308 L 609 309 L 604 310 L 598 310 L 590 312 L 584 314 L 575 314 L 562 315 L 548 317 L 537 319 L 521 319 L 509 317 L 496 318 L 483 319 L 472 317 L 455 317 L 442 315 L 436 313 L 421 312 L 408 312 L 394 312 L 394 313 L 394 317 L 394 321 L 394 322 L 399 323 L 401 323 L 402 324 L 409 325 L 415 327 L 421 327 L 428 328 L 436 329 L 443 331 L 449 331 L 455 332 L 462 332 L 467 332 L 475 333 L 487 334 L 497 334 L 503 335 L 511 335 L 520 336 L 528 337 L 536 337 L 543 337 L 554 337 L 562 336 L 572 334 L 578 334 L 584 333 L 592 333 L 600 329 L 609 329 L 615 327 L 627 324 L 631 323 L 636 323 L 640 323 L 645 322 L 652 322 L 656 321 L 664 321 L 669 321 L 673 322 L 676 322 L 678 328 L 678 332 L 679 335 L 679 337 L 673 334 L 660 334 L 647 335 L 642 336 L 636 341 L 629 341 L 619 343 L 611 344 L 602 346 L 593 347 L 585 349 L 576 351 L 569 352 L 558 352 L 545 353 L 530 353 L 517 353 L 503 352 L 494 351 L 484 350 L 473 347 L 463 346 L 451 346 L 436 346 L 420 345 L 406 342 L 397 337 L 383 333 L 369 332 L 356 332 L 339 332 L 325 332 L 311 333 L 307 333 L 306 331 Z"/>
                            <path d="M 306 334 L 319 333 L 330 332 L 338 332 L 348 331 L 357 331 L 365 331 L 376 332 L 385 334 L 391 336 L 401 341 L 412 343 L 428 345 L 440 346 L 457 347 L 474 347 L 489 351 L 504 351 L 516 352 L 531 353 L 546 353 L 566 353 L 582 351 L 610 346 L 622 343 L 636 341 L 644 337 L 655 336 L 667 336 L 675 337 L 683 341 L 687 356 L 689 369 L 689 377 L 692 387 L 693 401 L 699 414 L 703 428 L 703 441 L 707 454 L 706 467 L 711 489 L 708 508 L 709 519 L 708 527 L 708 543 L 703 553 L 699 561 L 697 576 L 693 588 L 690 602 L 690 610 L 688 621 L 681 631 L 674 640 L 669 648 L 660 650 L 643 652 L 626 652 L 610 650 L 590 650 L 564 652 L 548 648 L 536 648 L 521 648 L 510 648 L 493 648 L 474 648 L 455 648 L 436 648 L 421 648 L 402 648 L 386 648 L 367 650 L 348 648 L 333 645 L 324 640 L 317 636 L 314 629 L 307 621 L 302 614 L 300 602 L 300 586 L 298 571 L 293 562 L 288 545 L 283 536 L 279 524 L 276 512 L 271 507 L 267 498 L 264 486 L 264 471 L 264 460 L 264 440 L 269 431 L 276 424 L 281 414 L 290 402 L 295 390 L 300 383 L 305 379 L 305 355 L 305 348 L 305 340 L 305 333 L 302 336 Z"/>
                            <path d="M 295 642 L 305 649 L 314 653 L 325 654 L 336 656 L 345 654 L 352 656 L 359 658 L 368 660 L 380 660 L 389 660 L 400 660 L 409 660 L 416 660 L 432 663 L 448 663 L 455 663 L 463 662 L 468 662 L 477 662 L 482 662 L 491 662 L 498 662 L 507 662 L 516 662 L 529 662 L 536 660 L 545 660 L 555 660 L 564 662 L 573 662 L 596 663 L 604 663 L 621 663 L 638 663 L 652 663 L 664 663 L 670 662 L 679 660 L 691 654 L 696 651 L 698 649 L 686 646 L 679 646 L 670 646 L 654 649 L 641 651 L 621 651 L 580 651 L 570 651 L 557 651 L 546 649 L 529 649 L 507 647 L 482 647 L 482 647 L 459 646 L 445 646 L 430 646 L 418 646 L 400 647 L 388 647 L 373 647 L 361 649 L 352 649 L 336 646 L 327 642 L 320 638 L 313 638 L 305 638 L 300 638 L 296 640 Z"/>
                        </clipPath>
                    </defs>

                    <path class="interactive-part" data-part="side_left"
                          d="M 318 637 L 302 638 L 291 640 L 286 640 L 280 635 L 280 628 L 273 621 L 268 610 L 266 601 L 263 592 L 261 587 L 259 579 L 255 569 L 252 563 L 250 553 L 250 544 L 246 533 L 246 522 L 245 513 L 243 504 L 243 494 L 243 485 L 243 476 L 246 465 L 245 458 L 245 451 L 243 444 L 239 435 L 236 424 L 236 410 L 234 392 L 234 379 L 234 371 L 234 354 L 238 344 L 241 329 L 245 322 L 248 317 L 250 308 L 248 299 L 241 292 L 232 281 L 229 271 L 227 258 L 225 251 L 225 242 L 221 233 L 221 221 L 221 213 L 223 210 L 225 206 L 225 201 L 229 199 L 236 197 L 245 197 L 255 196 L 263 194 L 263 190 L 263 181 L 261 183 L 261 176 L 259 171 L 261 165 L 263 160 L 263 153 L 261 151 L 252 151 L 239 151 L 229 156 L 221 158 L 221 153 L 220 147 L 220 142 L 227 140 L 234 138 L 238 135 L 241 135 L 248 137 L 254 137 L 261 135 L 270 133 L 275 133 L 282 131 L 288 133 L 291 133 L 291 144 L 289 156 L 289 171 L 289 185 L 293 213 L 295 229 L 295 242 L 295 254 L 296 269 L 296 279 L 302 285 L 309 288 L 311 299 L 311 310 L 309 319 L 307 328 L 305 333 L 304 337 L 304 346 L 305 353 L 304 365 L 304 378 L 302 385 L 295 394 L 291 403 L 286 408 L 282 413 L 275 428 L 271 431 L 268 440 L 266 447 L 264 458 L 264 469 L 264 483 L 268 501 L 275 512 L 275 517 L 280 526 L 284 537 L 289 544 L 291 554 L 295 560 L 296 569 L 298 578 L 300 596 L 302 612 L 309 624 L 316 633 L 318 637 Z"
                          stroke-linejoin="round" fill="url(#pat_side_left_back)"
                          onclick="selectPart('side_left', 'Fianco Sinistro', 'sacchetto')"/>

                    <path class="interactive-part" data-part="side_right"
                          d="M 695 647 L 707 646 L 716 644 L 723 637 L 729 628 L 732 615 L 736 608 L 741 594 L 745 579 L 745 567 L 748 551 L 746 538 L 746 522 L 746 515 L 746 504 L 748 494 L 748 481 L 748 465 L 752 451 L 752 440 L 752 429 L 757 419 L 759 413 L 759 406 L 761 401 L 764 388 L 771 383 L 773 374 L 779 360 L 782 342 L 786 329 L 788 315 L 791 299 L 795 283 L 796 267 L 796 256 L 798 244 L 798 235 L 800 228 L 798 226 L 793 221 L 784 219 L 779 213 L 773 206 L 766 199 L 761 192 L 757 185 L 754 179 L 748 178 L 739 178 L 730 178 L 721 178 L 721 174 L 723 167 L 725 160 L 729 158 L 736 158 L 745 158 L 750 156 L 757 156 L 766 160 L 773 162 L 779 165 L 784 167 L 784 162 L 786 153 L 779 149 L 771 146 L 761 140 L 755 138 L 750 138 L 741 142 L 734 144 L 729 142 L 721 140 L 711 140 L 700 140 L 693 140 L 689 149 L 689 165 L 691 174 L 688 187 L 684 194 L 680 204 L 679 212 L 671 219 L 670 226 L 668 233 L 670 242 L 671 251 L 670 265 L 668 283 L 670 292 L 675 294 L 675 303 L 673 312 L 677 319 L 679 328 L 680 335 L 684 347 L 684 356 L 688 367 L 689 378 L 693 390 L 693 401 L 696 410 L 700 419 L 702 426 L 702 438 L 705 451 L 705 458 L 705 469 L 707 479 L 709 490 L 709 508 L 707 529 L 704 549 L 696 567 L 693 587 L 689 601 L 688 619 L 682 631 L 675 644 L 673 649 L 680 644 L 686 644 L 686 644 L 693 646 L 698 647 Z"
                          stroke-linejoin="round" fill="url(#pat_side_right_back)"
                          onclick="selectPart('side_right', 'Fianco Destro', 'sacchetto')"/>

                    <path class="interactive-part" data-part="top_back"
                          d="M 292 134 L 291 141 L 290 158 L 288 172 L 289 187 L 292 199 L 294 218 L 296 236 L 296 256 L 296 273 L 300 282 L 307 288 L 311 292 L 311 301 L 312 305 L 320 305 L 328 303 L 340 303 L 347 303 L 351 303 L 357 303 L 365 303 L 372 303 L 378 300 L 387 298 L 393 298 L 406 297 L 418 297 L 427 297 L 436 298 L 442 299 L 449 300 L 460 304 L 473 305 L 485 305 L 499 305 L 518 303 L 530 303 L 544 301 L 555 301 L 566 299 L 583 299 L 594 296 L 603 295 L 617 294 L 626 294 L 638 291 L 653 289 L 661 289 L 667 288 L 670 286 L 669 279 L 669 267 L 669 260 L 674 246 L 671 238 L 669 231 L 670 223 L 672 216 L 675 214 L 680 210 L 681 203 L 682 194 L 685 188 L 688 185 L 690 174 L 690 168 L 689 158 L 689 150 L 689 145 L 688 138 L 671 137 L 661 140 L 616 140 L 600 141 L 589 140 L 574 140 L 554 141 L 535 141 L 517 142 L 498 142 L 482 141 L 452 142 L 437 141 L 416 142 L 397 142 L 372 141 L 347 141 L 333 142 L 322 143 L 319 138 L 311 136 L 301 135 Z"
                          stroke-linejoin="round" fill="url(#pat_top_back)"
                          onclick="selectPart('top_back', 'Parte Superiore (Retro)', 'sacchetto')"/>

                    <path class="interactive-part" data-part="zipper"
                          d="M 311 305 L 318 304 L 328 303 L 337 303 L 349 304 L 358 303 L 372 303 L 376 300 L 383 298 L 393 297 L 403 297 L 417 297 L 426 297 L 438 297 L 447 299 L 453 300 L 455 303 L 462 303 L 467 305 L 475 305 L 483 305 L 493 305 L 500 305 L 507 305 L 515 304 L 524 303 L 531 303 L 539 303 L 547 303 L 557 303 L 569 303 L 579 300 L 584 299 L 591 298 L 600 298 L 607 297 L 615 297 L 622 297 L 629 295 L 635 295 L 642 292 L 649 291 L 656 291 L 662 291 L 665 291 L 670 291 L 672 295 L 673 301 L 673 306 L 663 304 L 652 306 L 646 307 L 637 307 L 629 308 L 621 308 L 617 308 L 609 309 L 604 310 L 598 310 L 590 312 L 584 314 L 575 314 L 562 315 L 548 317 L 537 319 L 521 319 L 509 317 L 496 318 L 483 319 L 472 317 L 455 317 L 442 315 L 436 313 L 421 312 L 408 312 L 394 312 L 394 313 L 394 317 L 394 321 L 394 322 L 399 323 L 401 323 L 402 324 L 409 325 L 415 327 L 421 327 L 428 328 L 436 329 L 443 331 L 449 331 L 455 332 L 462 332 L 467 332 L 475 333 L 487 334 L 497 334 L 503 335 L 511 335 L 520 336 L 528 337 L 536 337 L 543 337 L 554 337 L 562 336 L 572 334 L 578 334 L 584 333 L 592 333 L 600 329 L 609 329 L 615 327 L 627 324 L 631 323 L 636 323 L 640 323 L 645 322 L 652 322 L 656 321 L 664 321 L 669 321 L 673 322 L 676 322 L 678 328 L 678 332 L 679 335 L 679 337 L 673 334 L 660 334 L 647 335 L 642 336 L 636 341 L 629 341 L 619 343 L 611 344 L 602 346 L 593 347 L 585 349 L 576 351 L 569 352 L 558 352 L 545 353 L 530 353 L 517 353 L 503 352 L 494 351 L 484 350 L 473 347 L 463 346 L 451 346 L 436 346 L 420 345 L 406 342 L 397 337 L 383 333 L 369 332 L 356 332 L 339 332 L 325 332 L 311 333 L 307 333 L 306 331 Z"
                          stroke-linejoin="round" fill="url(#pat_zipper)"
                          onclick="event.stopPropagation(); selectPart('zipper', 'Colore Cerniera Zip', 'cerniera')"/>

                    <path class="interactive-part" data-part="bottom_back"
                          d="M 306 334 L 319 333 L 330 332 L 338 332 L 348 331 L 357 331 L 365 331 L 376 332 L 385 334 L 391 336 L 401 341 L 412 343 L 428 345 L 440 346 L 457 347 L 474 347 L 489 351 L 504 351 L 516 352 L 531 353 L 546 353 L 566 353 L 582 351 L 610 346 L 622 343 L 636 341 L 644 337 L 655 336 L 667 336 L 675 337 L 683 341 L 687 356 L 689 369 L 689 377 L 692 387 L 693 401 L 699 414 L 703 428 L 703 441 L 707 454 L 706 467 L 711 489 L 708 508 L 709 519 L 708 527 L 708 543 L 703 553 L 699 561 L 697 576 L 693 588 L 690 602 L 690 610 L 688 621 L 681 631 L 674 640 L 669 648 L 660 650 L 643 652 L 626 652 L 610 650 L 590 650 L 564 652 L 548 648 L 536 648 L 521 648 L 510 648 L 493 648 L 474 648 L 455 648 L 436 648 L 421 648 L 402 648 L 386 648 L 367 650 L 348 648 L 333 645 L 324 640 L 317 636 L 314 629 L 307 621 L 302 614 L 300 602 L 300 586 L 298 571 L 293 562 L 288 545 L 283 536 L 279 524 L 276 512 L 271 507 L 267 498 L 264 486 L 264 471 L 264 460 L 264 440 L 269 431 L 276 424 L 281 414 L 290 402 L 295 390 L 300 383 L 305 379 L 305 355 L 305 348 L 305 340 L 305 333 L 302 336 Z"
                          stroke-linejoin="round" fill="url(#pat_bottom_back)"
                          onclick="selectPart('bottom_back', 'Corpo Inferiore (Retro)', 'sacchetto')"/>

                    <!-- Bordo del Fondo visibile sotto al corpo inferiore nella vista Retro -->
                    <path class="interactive-part" data-part="bottom_base"
                          d="M 295 642 L 305 649 L 314 653 L 325 654 L 336 656 L 345 654 L 352 656 L 359 658 L 368 660 L 380 660 L 389 660 L 400 660 L 409 660 L 416 660 L 432 663 L 448 663 L 455 663 L 463 662 L 468 662 L 477 662 L 482 662 L 491 662 L 498 662 L 507 662 L 516 662 L 529 662 L 536 660 L 545 660 L 555 660 L 564 662 L 573 662 L 596 663 L 604 663 L 621 663 L 638 663 L 652 663 L 664 663 L 670 662 L 679 660 L 691 654 L 696 651 L 698 649 L 686 646 L 679 646 L 670 646 L 654 649 L 641 651 L 621 651 L 580 651 L 570 651 L 557 651 L 546 649 L 529 649 L 507 647 L 482 647 L 482 647 L 459 646 L 445 646 L 430 646 L 418 646 L 400 647 L 388 647 L 373 647 L 361 649 L 352 649 L 336 646 L 327 642 L 320 638 L 313 638 L 305 638 L 300 638 L 296 640 Z"
                          stroke-linejoin="round" fill="url(#pat_bottom_base_back)"
                          onclick="selectPart('bottom_base', 'Base del Fondo (Vista dal Basso)', 'sacchetto')"/>

                    <image id="shadowMaskBack"
                           href="img/configuratore/grande-retro-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           clip-path="url(#clip_back_shadows)"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>

            <!-- VISTA DAL BASSO (Foto base neutra 4:3) -->
            <div class="photo-stage" id="groupBottom" style="display:none;">
                <img src="img/configuratore/grande-fondo-base.jpg" alt="Sacchettone Boulder Fondo" class="base-photo">
                <svg viewBox="0 0 1000 750" preserveAspectRatio="none" class="overlay-svg">
                    <defs>
                        <pattern id="pat_bottom_base" patternUnits="objectBoundingBox" patternContentUnits="objectBoundingBox" width="1" height="1"><rect width="1" height="1" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_front_bot" patternUnits="userSpaceOnUse" x="260" y="130" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_bottom_back_bot" patternUnits="userSpaceOnUse" x="260" y="540" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_side_left_bot" patternUnits="userSpaceOnUse" x="180" y="200" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <pattern id="pat_side_right_bot" patternUnits="userSpaceOnUse" x="700" y="200" width="240" height="240"><rect width="240" height="240" fill="transparent"/></pattern>
                        <clipPath id="clip_bottom_shadows">
                            <path d="M 289 227 L 285 225 L 281 219 L 279 216 L 278 210 L 278 207 L 290 203 L 299 198 L 302 195 L 306 191 L 316 190 L 328 187 L 337 185 L 347 182 L 354 179 L 361 178 L 369 178 L 375 176 L 383 176 L 393 175 L 400 174 L 408 173 L 417 172 L 426 171 L 430 171 L 437 171 L 443 171 L 449 170 L 455 170 L 463 170 L 471 170 L 479 169 L 487 169 L 493 169 L 502 169 L 507 169 L 513 168 L 521 169 L 527 169 L 535 170 L 545 170 L 551 170 L 558 170 L 565 170 L 574 170 L 582 170 L 590 170 L 599 170 L 606 170 L 612 170 L 619 170 L 626 171 L 633 172 L 638 173 L 648 177 L 655 179 L 662 181 L 670 183 L 674 185 L 679 185 L 684 185 L 689 187 L 693 187 L 698 189 L 701 190 L 703 195 L 708 197 L 712 200 L 717 204 L 721 206 L 724 208 L 726 212 L 726 217 L 721 222 L 719 225 L 718 228 L 717 231 L 715 232 L 709 227 L 700 224 L 696 221 L 690 216 L 682 215 L 666 214 L 640 214 L 612 215 L 596 215 L 569 215 L 540 215 L 509 216 L 487 216 L 470 214 L 449 213 L 433 213 L 413 214 L 396 214 L 383 214 L 371 214 L 353 213 L 338 213 L 334 210 L 320 210 L 311 210 L 307 215 L 298 221 L 294 223 L 293 224 Z"/>
                            <path d="M 283 554 L 279 561 L 273 566 L 268 570 L 264 573 L 268 576 L 274 577 L 277 580 L 281 582 L 289 585 L 295 586 L 300 589 L 306 591 L 314 592 L 321 593 L 327 595 L 337 596 L 345 597 L 351 597 L 357 598 L 363 598 L 368 598 L 371 598 L 376 599 L 381 599 L 389 602 L 394 602 L 400 602 L 406 602 L 413 602 L 417 603 L 423 603 L 429 603 L 433 603 L 445 603 L 451 603 L 456 603 L 463 602 L 469 602 L 475 602 L 481 603 L 488 603 L 496 603 L 504 602 L 507 602 L 512 602 L 517 602 L 521 602 L 530 602 L 536 602 L 545 603 L 552 603 L 562 603 L 570 603 L 579 603 L 587 603 L 593 601 L 601 601 L 613 599 L 626 599 L 635 598 L 645 597 L 655 597 L 665 597 L 674 596 L 680 593 L 687 593 L 694 591 L 701 589 L 710 586 L 718 584 L 726 579 L 733 574 L 735 571 L 729 566 L 723 560 L 718 555 L 708 560 L 704 565 L 699 568 L 690 570 L 685 573 L 671 573 L 660 573 L 642 573 L 620 574 L 606 576 L 592 576 L 570 576 L 556 576 L 538 576 L 518 574 L 501 574 L 480 576 L 460 576 L 436 576 L 413 576 L 394 574 L 376 574 L 356 576 L 339 573 L 327 574 L 314 572 L 304 568 L 295 565 L 289 557 L 285 554 Z"/>
                            <path d="M 283 552 L 279 558 L 274 564 L 267 568 L 263 571 L 261 568 L 255 564 L 251 557 L 248 549 L 242 540 L 237 530 L 233 522 L 227 511 L 224 505 L 220 498 L 219 492 L 214 485 L 212 477 L 208 470 L 205 461 L 202 455 L 199 445 L 195 435 L 192 426 L 188 416 L 187 404 L 187 393 L 186 384 L 187 376 L 187 367 L 188 354 L 188 352 L 192 346 L 194 339 L 196 330 L 201 321 L 202 315 L 206 309 L 211 301 L 214 292 L 220 286 L 225 274 L 229 266 L 233 261 L 240 254 L 244 247 L 250 240 L 255 234 L 258 230 L 258 228 L 261 223 L 264 220 L 268 216 L 271 214 L 274 210 L 276 210 L 279 214 L 281 220 L 285 222 L 287 223 L 289 227 L 290 230 L 285 236 L 279 240 L 273 245 L 267 251 L 263 258 L 261 263 L 260 276 L 258 284 L 262 291 L 262 302 L 260 309 L 260 321 L 261 330 L 261 340 L 261 348 L 260 361 L 260 373 L 261 379 L 261 393 L 261 402 L 260 415 L 260 423 L 260 433 L 260 441 L 261 455 L 261 461 L 262 471 L 262 483 L 262 491 L 262 498 L 262 503 L 260 511 L 260 517 L 262 523 L 262 528 L 265 536 L 271 540 L 280 547 L 282 549 L 282 555 Z"/>
                            <path d="M 720 553 L 729 546 L 733 541 L 733 539 L 739 530 L 739 524 L 740 515 L 743 510 L 743 504 L 740 501 L 740 498 L 739 488 L 739 479 L 739 467 L 740 461 L 740 453 L 742 445 L 739 433 L 740 422 L 740 407 L 740 399 L 739 391 L 739 386 L 742 377 L 742 372 L 740 368 L 740 360 L 742 348 L 742 338 L 742 332 L 742 320 L 744 311 L 743 308 L 743 304 L 744 296 L 745 286 L 742 266 L 739 259 L 737 255 L 731 248 L 729 243 L 726 240 L 720 236 L 719 234 L 717 232 L 720 227 L 723 223 L 724 220 L 729 217 L 727 213 L 727 210 L 732 214 L 736 220 L 739 222 L 743 227 L 749 232 L 755 238 L 762 246 L 768 254 L 776 264 L 781 272 L 785 280 L 792 289 L 798 298 L 800 305 L 804 313 L 807 318 L 811 327 L 814 336 L 817 345 L 818 354 L 820 367 L 820 378 L 821 388 L 821 398 L 820 408 L 817 418 L 812 432 L 806 446 L 799 461 L 790 479 L 782 495 L 776 510 L 769 524 L 765 532 L 758 541 L 752 549 L 748 559 L 743 564 L 738 570 L 736 572 L 726 563 L 720 557 Z"/>
                            <path d="M 260 514 L 262 494 L 262 485 L 262 472 L 261 460 L 260 447 L 260 432 L 260 413 L 261 397 L 261 387 L 260 368 L 261 347 L 260 338 L 260 326 L 261 313 L 260 305 L 262 296 L 258 277 L 260 265 L 265 253 L 274 244 L 283 237 L 289 233 L 296 224 L 303 219 L 311 212 L 324 212 L 334 212 L 346 215 L 359 211 L 375 215 L 384 214 L 394 214 L 412 212 L 425 215 L 435 214 L 448 214 L 473 213 L 495 216 L 511 216 L 543 213 L 584 214 L 602 214 L 632 213 L 649 212 L 675 216 L 688 217 L 698 223 L 706 227 L 718 234 L 727 242 L 731 249 L 739 259 L 744 271 L 744 281 L 744 297 L 742 307 L 743 321 L 740 369 L 742 376 L 740 387 L 740 396 L 740 407 L 740 419 L 740 434 L 742 447 L 740 460 L 740 471 L 740 481 L 740 488 L 740 499 L 743 504 L 743 512 L 740 524 L 738 532 L 735 537 L 731 543 L 724 546 L 719 550 L 716 555 L 710 560 L 703 564 L 700 568 L 689 570 L 678 572 L 665 573 L 653 573 L 567 578 L 525 575 L 437 578 L 401 576 L 349 574 L 334 573 L 316 573 L 298 566 L 285 552 L 274 546 L 264 534 L 261 524 Z"/>
                        </clipPath>
                    </defs>

                    <!-- Corpo Inferiore Fronte (visibile sul bordo superiore nella vista dal basso) -->
                    <path class="interactive-part"
                          data-part="bottom_front"
                          d="M 289 227 L 285 225 L 281 219 L 279 216 L 278 210 L 278 207 L 290 203 L 299 198 L 302 195 L 306 191 L 316 190 L 328 187 L 337 185 L 347 182 L 354 179 L 361 178 L 369 178 L 375 176 L 383 176 L 393 175 L 400 174 L 408 173 L 417 172 L 426 171 L 430 171 L 437 171 L 443 171 L 449 170 L 455 170 L 463 170 L 471 170 L 479 169 L 487 169 L 493 169 L 502 169 L 507 169 L 513 168 L 521 169 L 527 169 L 535 170 L 545 170 L 551 170 L 558 170 L 565 170 L 574 170 L 582 170 L 590 170 L 599 170 L 606 170 L 612 170 L 619 170 L 626 171 L 633 172 L 638 173 L 648 177 L 655 179 L 662 181 L 670 183 L 674 185 L 679 185 L 684 185 L 689 187 L 693 187 L 698 189 L 701 190 L 703 195 L 708 197 L 712 200 L 717 204 L 721 206 L 724 208 L 726 212 L 726 217 L 721 222 L 719 225 L 718 228 L 717 231 L 715 232 L 709 227 L 700 224 L 696 221 L 690 216 L 682 215 L 666 214 L 640 214 L 612 215 L 596 215 L 569 215 L 540 215 L 509 216 L 487 216 L 470 214 L 449 213 L 433 213 L 413 214 L 396 214 L 383 214 L 371 214 L 353 213 L 338 213 L 334 210 L 320 210 L 311 210 L 307 215 L 298 221 L 294 223 L 293 224 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_bottom_front_bot)"
                          onclick="selectPart('bottom_front', 'Corpo Inferiore (Fronte)', 'sacchetto')"/>

                    <!-- Corpo Inferiore Retro (visibile sul bordo inferiore nella vista dal basso) -->
                    <path class="interactive-part"
                          data-part="bottom_back"
                          d="M 283 554 L 279 561 L 273 566 L 268 570 L 264 573 L 268 576 L 274 577 L 277 580 L 281 582 L 289 585 L 295 586 L 300 589 L 306 591 L 314 592 L 321 593 L 327 595 L 337 596 L 345 597 L 351 597 L 357 598 L 363 598 L 368 598 L 371 598 L 376 599 L 381 599 L 389 602 L 394 602 L 400 602 L 406 602 L 413 602 L 417 603 L 423 603 L 429 603 L 433 603 L 445 603 L 451 603 L 456 603 L 463 602 L 469 602 L 475 602 L 481 603 L 488 603 L 496 603 L 504 602 L 507 602 L 512 602 L 517 602 L 521 602 L 530 602 L 536 602 L 545 603 L 552 603 L 562 603 L 570 603 L 579 603 L 587 603 L 593 601 L 601 601 L 613 599 L 626 599 L 635 598 L 645 597 L 655 597 L 665 597 L 674 596 L 680 593 L 687 593 L 694 591 L 701 589 L 710 586 L 718 584 L 726 579 L 733 574 L 735 571 L 729 566 L 723 560 L 718 555 L 708 560 L 704 565 L 699 568 L 690 570 L 685 573 L 671 573 L 660 573 L 642 573 L 620 574 L 606 576 L 592 576 L 570 576 L 556 576 L 538 576 L 518 574 L 501 574 L 480 576 L 460 576 L 436 576 L 413 576 L 394 574 L 376 574 L 356 576 L 339 573 L 327 574 L 314 572 L 304 568 L 295 565 L 289 557 L 285 554 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_bottom_back_bot)"
                          onclick="selectPart('bottom_back', 'Corpo Inferiore (Retro)', 'sacchetto')"/>

                    <!-- Fianco Sinistro (visibile sul lato sinistro nella vista dal basso) -->
                    <path class="interactive-part"
                          data-part="side_left"
                          d="M 283 552 L 279 558 L 274 564 L 267 568 L 263 571 L 261 568 L 255 564 L 251 557 L 248 549 L 242 540 L 237 530 L 233 522 L 227 511 L 224 505 L 220 498 L 219 492 L 214 485 L 212 477 L 208 470 L 205 461 L 202 455 L 199 445 L 195 435 L 192 426 L 188 416 L 187 404 L 187 393 L 186 384 L 187 376 L 187 367 L 188 354 L 188 352 L 192 346 L 194 339 L 196 330 L 201 321 L 202 315 L 206 309 L 211 301 L 214 292 L 220 286 L 225 274 L 229 266 L 233 261 L 240 254 L 244 247 L 250 240 L 255 234 L 258 230 L 258 228 L 261 223 L 264 220 L 268 216 L 271 214 L 274 210 L 276 210 L 279 214 L 281 220 L 285 222 L 287 223 L 289 227 L 290 230 L 285 236 L 279 240 L 273 245 L 267 251 L 263 258 L 261 263 L 260 276 L 258 284 L 262 291 L 262 302 L 260 309 L 260 321 L 261 330 L 261 340 L 261 348 L 260 361 L 260 373 L 261 379 L 261 393 L 261 402 L 260 415 L 260 423 L 260 433 L 260 441 L 261 455 L 261 461 L 262 471 L 262 483 L 262 491 L 262 498 L 262 503 L 260 511 L 260 517 L 262 523 L 262 528 L 265 536 L 271 540 L 280 547 L 282 549 L 282 555 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_side_left_bot)"
                          onclick="selectPart('side_left', 'Fianco Sinistro', 'sacchetto')"/>

                    <!-- Fianco Destro (visibile sul lato destro nella vista dal basso) -->
                    <path class="interactive-part"
                          data-part="side_right"
                          d="M 720 553 L 729 546 L 733 541 L 733 539 L 739 530 L 739 524 L 740 515 L 743 510 L 743 504 L 740 501 L 740 498 L 739 488 L 739 479 L 739 467 L 740 461 L 740 453 L 742 445 L 739 433 L 740 422 L 740 407 L 740 399 L 739 391 L 739 386 L 742 377 L 742 372 L 740 368 L 740 360 L 742 348 L 742 338 L 742 332 L 742 320 L 744 311 L 743 308 L 743 304 L 744 296 L 745 286 L 742 266 L 739 259 L 737 255 L 731 248 L 729 243 L 726 240 L 720 236 L 719 234 L 717 232 L 720 227 L 723 223 L 724 220 L 729 217 L 727 213 L 727 210 L 732 214 L 736 220 L 739 222 L 743 227 L 749 232 L 755 238 L 762 246 L 768 254 L 776 264 L 781 272 L 785 280 L 792 289 L 798 298 L 800 305 L 804 313 L 807 318 L 811 327 L 814 336 L 817 345 L 818 354 L 820 367 L 820 378 L 821 388 L 821 398 L 820 408 L 817 418 L 812 432 L 806 446 L 799 461 L 790 479 L 782 495 L 776 510 L 769 524 L 765 532 L 758 541 L 752 549 L 748 559 L 743 564 L 738 570 L 736 572 L 726 563 L 720 557 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_side_right_bot)"
                          onclick="selectPart('side_right', 'Fianco Destro', 'sacchetto')"/>

                    <path class="interactive-part"
                          data-part="bottom_base"
                          d="M 260 514 L 262 494 L 262 485 L 262 472 L 261 460 L 260 447 L 260 432 L 260 413 L 261 397 L 261 387 L 260 368 L 261 347 L 260 338 L 260 326 L 261 313 L 260 305 L 262 296 L 258 277 L 260 265 L 265 253 L 274 244 L 283 237 L 289 233 L 296 224 L 303 219 L 311 212 L 324 212 L 334 212 L 346 215 L 359 211 L 375 215 L 384 214 L 394 214 L 412 212 L 425 215 L 435 214 L 448 214 L 473 213 L 495 216 L 511 216 L 543 213 L 584 214 L 602 214 L 632 213 L 649 212 L 675 216 L 688 217 L 698 223 L 706 227 L 718 234 L 727 242 L 731 249 L 739 259 L 744 271 L 744 281 L 744 297 L 742 307 L 743 321 L 740 369 L 742 376 L 740 387 L 740 396 L 740 407 L 740 419 L 740 434 L 742 447 L 740 460 L 740 471 L 740 481 L 740 488 L 740 499 L 743 504 L 743 512 L 740 524 L 738 532 L 735 537 L 731 543 L 724 546 L 719 550 L 716 555 L 710 560 L 703 564 L 700 568 L 689 570 L 678 572 L 665 573 L 653 573 L 567 578 L 525 575 L 437 578 L 401 576 L 349 574 L 334 573 L 316 573 L 298 566 L 285 552 L 274 546 L 264 534 L 261 524 Z"
                          stroke-linejoin="round"
                          fill="url(#pat_bottom_base)"
                          onclick="selectPart('bottom_base', 'Base del Fondo (Vista dal Basso)', 'sacchetto')"/>

                    <image id="shadowMaskBottom"
                           href="img/configuratore/grande-fondo-base.jpg"
                           x="0" y="0" width="1000" height="750"
                           preserveAspectRatio="none"
                           clip-path="url(#clip_bottom_shadows)"
                           style="pointer-events:none; mix-blend-mode:multiply; filter:grayscale(100%) contrast(1.18) brightness(1.06); opacity:0; transition:opacity 0.35s ease;"/>
                </svg>
            </div>
        </div>
    </div>

    <div class="panel">
        <div>
            <h2>Elemento Selezionato:</h2>
            <div class="active-info" id="activePartLabel">Parte Superiore (Fronte)</div>

            <div id="btnRemoveContainer" style="display: none;">
                <button class="btn-remove-acc" onclick="removeSelectedAccessory()">✕ Non inserire questo accessorio</button>
            </div>

            <h2>Scegli Materiale dal Magazzino</h2>
            <div class="grid-fabric" id="fabricGrid"></div>
        </div>

        <form method="POST" action="configuratore.php" style="margin-top: 20px;" onsubmit="return prepareCartData()">
            <input type="hidden" name="azione_carrello" value="1">
            <input type="hidden" name="configurazione_json" id="configJsonInput">
            <button type="submit" class="btn-order">Salva e Aggiungi al Carrello &rarr;</button>
        </form>
    </div>
</div>

<div class="modal-overlay" id="customValidationModal">
    <div class="modal-card">
        <h3 style="margin-top:0;">Configurazione Incompleta</h3>
        <p style="font-size:0.9rem; color:#666;">Completa le seguenti sezioni prima di procedere:</p>
        <div class="modal-list"><ul id="missingItemsList"></ul></div>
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
    document.getElementById('btnBottom').classList.toggle('active', view === 'bottom');
    document.getElementById('groupFront').style.display = view === 'front' ? 'block' : 'none';
    document.getElementById('groupBack').style.display = view === 'back' ? 'block' : 'none';
    document.getElementById('groupBottom').style.display = view === 'bottom' ? 'block' : 'none';

    if (view === 'front') selectPart('top_front', 'Parte Superiore (Fronte)', 'sacchetto');
    else if (view === 'back') selectPart('top_back', 'Parte Superiore (Retro)', 'sacchetto');
    else selectPart('bottom_base', 'Base del Fondo (Vista dal Basso)', 'sacchetto');
}

function selectPart(partId, label, cat) {
    currentSelectedPart = partId;
    currentCategory = cat;
    document.getElementById('activePartLabel').innerText = label;
    document.getElementById('btnRemoveContainer').style.display = ['tag', 'brush'].includes(partId) ? 'block' : 'none';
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
        : allStoffe.filter(s => s.sezione === currentCategory);

    if (!filtered.length) {
        lastRenderedCategory = currentCategory;
        grid.innerHTML = `<div class="empty-msg">I materiali per questa sezione verranno riforniti a breve.</div>`;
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
        const img = item.foto ? `<img src="img/fabrics/${thumb}" width="120" height="65" loading="lazy" class="fabric-img" alt="${item.nome}" onerror="this.onerror=null;this.src='img/fabrics/${item.foto}'">` : `<div class="fabric-img" style="background:#ccc"></div>`;
        card.innerHTML = `<div class="fabric-stock-badge ${avail <= 1 ? 'low' : ''}">${avail} pz</div>${img}<div class="fabric-name">${item.nome}</div>`;
        frag.appendChild(card);
    });
    grid.appendChild(frag);
}

function applyFabric(item) {
    if (!item.foto) return;
    userSelections[currentSelectedPart] = { id: item.id, nome: item.nome };

    const patternIdsMap = {
        side_left: ['pat_side_left', 'pat_side_left_back', 'pat_side_left_bot'],
        side_right: ['pat_side_right', 'pat_side_right_back', 'pat_side_right_bot'],
        top_front: ['pat_top_front'],
        bottom_front: ['pat_bottom_front', 'pat_bottom_front_bot'],
        top_back: ['pat_top_back'],
        bottom_back: ['pat_bottom_back', 'pat_bottom_back_bot'],
        bottom_base: ['pat_bottom_base', 'pat_bottom_base_front', 'pat_bottom_base_back'],
        tag: ['pat_tag'],
        brush: ['pat_brush'],
        zipper: ['pat_zipper']
    };

    (patternIdsMap[currentSelectedPart] || ['pat_' + currentSelectedPart]).forEach(pid => {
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

    const frontDone = ['top_front', 'bottom_front', 'side_left', 'side_right', 'bottom_base'].every(p => Boolean(userSelections[p]));
    const backDone = ['top_back', 'bottom_back', 'side_left', 'side_right', 'bottom_base'].every(p => Boolean(userSelections[p]));
    const bottomDone = ['bottom_base', 'bottom_front', 'bottom_back', 'side_left', 'side_right'].every(p => Boolean(userSelections[p]));
    const sf = document.getElementById('shadowMaskFront');
    const sb = document.getElementById('shadowMaskBack');
    const sbot = document.getElementById('shadowMaskBottom');
    if (sf) sf.style.opacity = frontDone ? '0.62' : '0';
    if (sb) sb.style.opacity = backDone ? '0.62' : '0';
    if (sbot) sbot.style.opacity = bottomDone ? '0.62' : '0';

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
    listElem.innerHTML = missingItems.map(i => `<li>${i}</li>`).join('');
    document.getElementById('customValidationModal').classList.add('active');
}

function closeValidationModal() {
    document.getElementById('customValidationModal').classList.remove('active');
}

function prepareCartData() {
    const required = ['top_front', 'top_back', 'bottom_front', 'bottom_back', 'bottom_base', 'side_left', 'side_right'];
    const labels = {
        top_front: 'Parte Superiore (Fronte)',
        top_back: 'Parte Superiore (Retro)',
        bottom_front: 'Corpo Inferiore (Fronte)',
        bottom_back: 'Corpo Inferiore (Retro)',
        bottom_base: 'Base del Fondo',
        side_left: 'Fianco Sinistro',
        side_right: 'Fianco Destro',
        tag: 'Accessorio: Etichetta in Pelle',
        brush: 'Accessorio: Porta Spazzolina'
    };
    const missing = required.filter(p => !userSelections[p] || userSelections[p].nome === 'Nessuno').map(p => labels[p]);
    ['tag', 'brush'].forEach(a => { if (!userSelections.hasOwnProperty(a)) missing.push(labels[a]); });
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
    selectPart('top_front', 'Parte Superiore (Fronte)', 'sacchetto');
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
        const stage = p.closest('#groupFront') ? 'FRONTE' : (p.closest('#groupBack') ? 'RETRO' : (p.closest('#groupBottom') ? 'FONDO' : 'VISTA'));
        return `[${stage}] ${p.dataset.part || 'pannello'}`;
    }

    function applyCalibZoom(newZoom) {
        calibZoom = Math.max(0.5, Math.min(4, Math.round(newZoom * 100) / 100));
        if (bagStage) bagStage.style.maxWidth = Math.round(560 * calibZoom) + 'px';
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