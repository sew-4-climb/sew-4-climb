<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/db.php';

$recensioni_db = [];
if (isset($pdo) && $pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT prodotto_id, autore, punteggio, testo FROM recensioni WHERE usata = 1 ORDER BY data_creazione DESC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $pid = $row['prodotto_id'];
            if (!isset($recensioni_db[$pid])) {
                $recensioni_db[$pid] = [];
            }
            $recensioni_db[$pid][] = [
                'author' => $row['autore'],
                'score'  => (int)$row['punteggio'],
                'text'   => $row['testo']
            ];
        }
    } catch (Exception $e) {
        $recensioni_db = [];
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogo — Sew 4 Climb</title>
    <style>
        :root {
            --primary: #2c5e3b;
            --primary-dark: #1e4228;
            --bg-cream: #FEFDFD;
            --text-dark: #1a1a1a;
            --text-muted: #555555;
        }
        * { box-sizing: border-box; }
        html, body {
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--bg-cream);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .container {
            max-width: 1240px;
            width: 100%;
            margin: 0 auto;
            padding: 50px 24px 80px;
            flex: 1;
        }
        .top-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 36px;
        }
        .eyebrow {
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--primary);
        }
        h1 { font-size: 2.4rem; font-weight: 900; margin: 6px 0 8px; }
        .sub { color: var(--text-muted); font-size: 0.98rem; margin: 0; }
        .filters { display: flex; flex-wrap: wrap; gap: 8px; }
        .cat-btn {
            background: white;
            color: #444;
            border: 1px solid rgba(0,0,0,0.1);
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .cat-btn.active { background: var(--primary); color: white; border-color: var(--primary); }

        .catalog-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }
        .prod-card {
            background: white;
            border-radius: 0;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.06);
            box-shadow: 0 6px 20px rgba(0,0,0,0.04);
            display: flex;
            flex-direction: column;
            cursor: pointer;
            transition: transform 0.25s, box-shadow 0.25s;
        }
        .prod-card:hover { transform: translateY(-5px); box-shadow: 0 14px 30px rgba(0,0,0,0.09); }
        .card-visual {
            height: 230px;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 20px;
            overflow: hidden;
        }
        .card-visual img.real-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
            transition: opacity 0.35s ease;
        }
        .card-visual img.hover-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
            opacity: 0;
            transition: opacity 0.35s ease;
        }
        .prod-card:hover .card-visual img.hover-photo {
            opacity: 1;
        }
        .card-visual::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255,255,255,0) 58%, rgba(0,0,0,0.08) 100%);
            pointer-events: none;
            z-index: 2;
        }
        .card-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(255,255,255,0.95);
            color: #1a1a1a;
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
            z-index: 2;
        }
        .card-body { padding: 18px; display: flex; flex-direction: column; flex: 1; }
        .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .card-head h3 { margin: 0; font-size: 1.05rem; font-weight: 800; }
        .card-price { font-weight: 900; color: var(--primary); font-size: 0.92rem; white-space: nowrap; }

        /* Recensioni con moschettoni e menu a tendina scorrevole */
        .reviews-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f7f4ee;
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 20px;
            padding: 4px 10px;
            margin-top: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-dark);
            cursor: pointer;
            transition: background 0.2s ease;
            width: fit-content;
        }
        .reviews-toggle:hover { background: #ebe5d9; }
        .carabiners {
            display: inline-flex;
            align-items: center;
            gap: 2px;
        }
        .carabiner-icon {
            width: 15px;
            height: 15px;
            display: inline-block;
        }
        .reviews-chevron {
            font-size: 0.7rem;
            color: var(--text-muted);
            transition: transform 0.25s ease;
        }
        .reviews-toggle.open .reviews-chevron {
            transform: rotate(180deg);
        }
        .reviews-dropdown {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, opacity 0.25s ease, margin 0.25s ease;
            opacity: 0;
            background: #fbf9f5;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.07);
        }
        .reviews-dropdown.open {
            max-height: 190px;
            overflow-y: auto;
            opacity: 1;
            margin-top: 10px;
            padding: 10px 12px;
        }
        .review-item {
            padding: 8px 0;
            border-bottom: 1px dashed rgba(0,0,0,0.09);
            font-size: 0.78rem;
            line-height: 1.45;
        }
        .review-item:last-child { border-bottom: none; padding-bottom: 2px; }
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3px;
            font-weight: 800;
            color: var(--text-dark);
        }
        .review-text { margin: 0; color: var(--text-muted); }
        .review-note {
            margin: 6px 0 0;
            font-size: 0.7rem;
            color: #777;
            font-style: italic;
            text-align: center;
        }

        .card-desc { color: var(--text-muted); font-size: 0.85rem; margin: 10px 0 16px; flex: 1; line-height: 1.5; }
        .card-foot {
            border-top: 1px solid rgba(0,0,0,0.06);
            padding-top: 12px;
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--primary);
            display: flex;
            justify-content: space-between;
        }

        /* Vista Dettaglio stile Braghe80 */
        #detailView { display: none; }
        .btn-back {
            background: none;
            border: none;
            font-weight: 700;
            color: #555;
            font-size: 0.92rem;
            cursor: pointer;
            padding: 0;
            margin-bottom: 24px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back:hover { color: var(--primary); }
        .detail-layout {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 48px;
            align-items: start;
        }
        .gallery { display: flex; gap: 16px; min-width: 0; }
        .thumbs { display: flex; flex-direction: column; gap: 12px; }
        .thumb-btn {
            width: 82px;
            height: 82px;
            border-radius: 0;
            border: 2px solid transparent;
            color: white;
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            opacity: 0.72;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
            padding: 0;
        }
        .thumb-btn img.real-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .thumb-btn.active { border-color: var(--primary); opacity: 1; transform: scale(1.04); }
        .main-visual-wrap {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .main-visual {
            width: 100%;
            aspect-ratio: 4 / 3;
            min-height: 340px;
            max-height: 560px;
            border-radius: 0;
            position: relative;
            background: #e9ecef;
            box-shadow: 0 18px 36px rgba(0,0,0,0.1);
            overflow: hidden;
            cursor: zoom-in;
        }
        /* Carosello stile Instagram: tutte le slide affiancate in orizzontale */
        .slides-track {
            display: flex;
            width: 100%;
            height: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .slides-track::-webkit-scrollbar {
            display: none;
        }
        .slide-item {
            flex: 0 0 100%;
            width: 100%;
            height: 100%;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 30px;
            scroll-snap-align: center;
            scroll-snap-stop: always;
            overflow: hidden;
        }
        .slide-item img.real-photo {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
            transition: transform 0.25s ease;
            transform-origin: center center;
        }
        .main-visual:hover .slide-item img.real-photo {
            transform: scale(1.03);
        }
        .slide-counter {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.92);
            color: #1a1a1a;
            font-size: 0.78rem;
            font-weight: 800;
            padding: 5px 11px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            z-index: 3;
            letter-spacing: 0.4px;
        }
        .slider-dots {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 14px;
        }
        .slider-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            border: none;
            padding: 0;
            background: #bdb9b0;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .slider-dot.active {
            width: 24px;
            background: #1a1a1a;
        }
        .zoom-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.94);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 16px;
            overflow: hidden;
            cursor: default;
        }
        .zoom-modal.active {
            display: flex;
        }
        .zoom-modal img {
            max-width: 96vw;
            max-height: 92vh;
            object-fit: contain;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            cursor: zoom-in;
            transition: transform 0.2s ease;
            transform-origin: center center;
        }
        .zoom-modal.zoomed img {
            transform: scale(2.2);
            cursor: zoom-out;
            transition: transform 0.08s linear;
        }
        .zoom-close {
            position: fixed;
            top: 20px;
            right: 24px;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: none;
            background: rgba(255,255,255,0.16);
            color: white;
            font-size: 1.6rem;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .zoom-close:hover {
            background: rgba(255,255,255,0.28);
        }
        .detail-info h1 { font-size: 2.3rem; margin: 6px 0 12px; }
        .detail-price { font-size: 1.8rem; font-weight: 900; padding-bottom: 18px; border-bottom: 1px solid rgba(0,0,0,0.1); }
        .specs-row { display: flex; flex-wrap: wrap; gap: 8px; margin: 18px 0 26px; }
        .spec-pill { background: white; border: 1px solid rgba(0,0,0,0.1); padding: 6px 12px; border-radius: 10px; font-size: 0.78rem; font-weight: 700; }
        .btn-config {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            background: var(--primary);
            color: white;
            text-decoration: none;
            font-weight: 800;
            font-size: 1.05rem;
            padding: 18px;
            border-radius: 40px;
            box-shadow: 0 10px 24px rgba(44,94,59,0.3);
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-config:hover { background: var(--primary-dark); transform: translateY(-2px); }
        details { border-top: 1px solid rgba(0,0,0,0.1); padding: 14px 0; }
        details:last-of-type { border-bottom: 1px solid rgba(0,0,0,0.1); }
        summary { font-weight: 700; font-size: 0.92rem; cursor: pointer; }
        details ul, details p { font-size: 0.88rem; color: var(--text-muted); line-height: 1.55; margin: 10px 0 0; }

        .footer { background: #0a0a0a; color: #666; text-align: center; padding: 28px 20px; font-size: 0.85rem; }

        @media (max-width: 1024px) {
            .catalog-grid { grid-template-columns: repeat(2, 1fr); }
            .detail-layout { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .catalog-grid { grid-template-columns: 1fr; }
            .container { padding: 24px 16px 80px; }
            .gallery {
                flex-direction: column-reverse;
                width: calc(100% + 32px);
                margin-left: -16px;
                margin-right: -16px;
            }
            .thumbs { display: none; }
            .main-visual {
                aspect-ratio: 4 / 3;
                min-height: 260px;
                background: #e9ecef;
                box-shadow: 0 10px 24px rgba(0,0,0,0.08);
            }
            .slide-counter { top: 12px; right: 12px; font-size: 0.74rem; padding: 4px 10px; }
            #detailView { padding-bottom: 90px; }
            .btn-config {
                position: fixed;
                left: 16px;
                right: 16px;
                bottom: 16px;
                width: auto;
                z-index: 900;
                padding: 16px;
                box-shadow: 0 10px 28px rgba(44, 94, 59, 0.4);
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/header.php'; ?>

<main class="container">
    <!-- ELENCO PRODOTTI -->
    <div id="listView">
        <div class="top-row">
            <div>
                <div class="eyebrow">I Nostri Modelli Sartoriali</div>
                <h1>Catalogo Prodotti</h1>
                <p class="sub">Clicca su un modello per aprire la scheda tecnica e configurarlo con le stoffe del magazzino.</p>
            </div>
            <div class="filters">
                <button class="cat-btn active" onclick="renderCatalog('all', this)">Tutti</button>
                <button class="cat-btn" onclick="renderCatalog('sacchetti', this)">Sacchetti Portamagnesite</button>
                <button class="cat-btn" onclick="renderCatalog('accessori', this)">Accessori</button>
                <button class="cat-btn" onclick="renderCatalog('futuri', this)">In Arrivo</button>
            </div>
        </div>
        <div class="catalog-grid" id="catalogGrid"></div>
    </div>

    <!-- SCHEDA DETTAGLIO PRODOTTO -->
    <div id="detailView">
        <button class="btn-back" onclick="closeDetail()">&larr; Torna al Catalogo</button>
        <div class="detail-layout">
            <div class="gallery">
                <div class="thumbs" id="detailThumbs"></div>
                <div class="main-visual-wrap">
                    <div class="main-visual" id="detailMainVisual" onclick="openFullscreenModal()">
                        <div class="slides-track" id="detailSlidesTrack"></div>
                        <span class="card-badge" id="detailBadge" style="top:18px; left:18px; font-size:0.75rem;"></span>
                        <span class="slide-counter" id="detailCounter">1/1</span>
                    </div>
                    <div class="slider-dots" id="detailDots"></div>
                </div>
            </div>

            <div class="detail-info">
                <div class="eyebrow" id="detailCat"></div>
                <h1 id="detailTitle"></h1>
                <div class="detail-price" id="detailPrice"></div>
                <div id="detailReviewsWrap" style="margin-top:12px;"></div>
                <p id="detailDesc" style="color:var(--text-muted); font-size:0.98rem; line-height:1.65; margin-top:18px;"></p>

                <div class="specs-row" id="detailSpecs"></div>

                <a id="detailConfigLink" href="configuratore.php" class="btn-config">
                    <span>Configura</span>
                    <span>&rarr;</span>
                </a>
                <p style="font-size:0.78rem; color:#666; text-align:center; margin:10px 0 26px;">
                    Sceglierai tessuti, costole, fondo e accessori direttamente dal nostro magazzino reale.
                </p>

                <details open>
                    <summary>Caratteristiche Tecniche</summary>
                    <ul id="detailFeatures"></ul>
                </details>
                <details>
                    <summary>Materiali & Sostenibilità</summary>
                    <p>Ogni pezzo è tagliato e cucito a mano utilizzando denim vintage recuperato, camicie in flanella, velluto a coste e rimanenze di tappezzeria.</p>
                </details>
                <details>
                    <summary>Tempi di Realizzazione & Spedizione</summary>
                    <p>Realizzazione artigianale in 3–5 giorni lavorativi dall'ordine. Spedizione tracciata in tutta Italia in 24/48h.</p>
                </details>
            </div>
        </div>
    </div>
</main>

<div class="footer">&copy; 2026 Sew 4 Climb — Fatto a mano in Italia</div>

<div class="zoom-modal" id="zoomModal" onclick="closeZoomModal()">
    <button type="button" class="zoom-close" onclick="closeZoomModal()" aria-label="Chiudi zoom">&times;</button>
    <img id="zoomModalImg" src="" alt="Anteprima ingrandita" onclick="toggleModalZoom(event)">
</div>

<script>
const products = [
    {
        id: 'sacchetto-piccolo',
        title: 'Sacchettino Piccolo',
        cat: 'sacchetti',
        catLabel: 'Sacchetti Portamagnesite',
        price: '20,00 €',
        tag: 'Compatto da Falesia',
        emoji: '🧗',
        color: '#2c5e3b',
        shortDesc: 'Chalk bag leggera e compatta per arrampicata sportiva, vie lunghe e falesia.',
        fullDesc: 'Il nostro Sacchettino Piccolo è pensato per chi cerca leggerezza e massima libertà in parete, con apertura comoda e ottima tenuta della magnesite.',
        specs: ['Diametro ~13 cm', 'Altezza ~16 cm', 'Peso ~120 g', 'Cucitura Doppia'],
        features: [
            'Corpo personalizzabile in 3 o più tessuti recuperati',
            'Interno morbido in pile anti-dispersione magnesite',
            'Porta spazzolino elastico e taschina zip opzionali',
            'Passanti posteriori per cintura o moschettone'
        ],
        views: [
            { label: 'Fronte', sub: 'Taglio classico con etichetta in pelle', bg: 'linear-gradient(135deg, #2c5e3b, #1d3f27)', img: 'img/catalogo/piccolo-fronte.jpg' },
            { label: 'Retro', sub: 'Passanti posteriori e cintura regolabile', bg: 'linear-gradient(135deg, #3c5443, #233328)', img: 'img/catalogo/piccolo-retro.jpg' },
            { label: 'In Azione', sub: 'Pronto per la falesia e la magnesite', bg: 'linear-gradient(135deg, #4b5d50, #2b382f)', img: 'img/catalogo/piccolo-magnesite.jpg' }
        ],
        rating: 0,
        reviews: []
    },
    {
        id: 'sacchetto-grande',
        title: 'Sacchettino Grande (Boulder)',
        cat: 'sacchetti',
        catLabel: 'Sacchetti Portamagnesite',
        price: '30,00 €',
        tag: 'Roll-Top • Più Scelto',
        emoji: '🎒',
        color: '#153e66',
        shortDesc: 'Boulder bucket capiente con chiusura roll-top e fibbia laterale a scatto.',
        fullDesc: 'Il nostro modello iconico da boulder: base rettangolare-ovale anti-ribaltamento, chiusura superiore arrotolabile e ampia tasca posteriore con cerniera zip.',
        specs: ['Base ~15x11 cm', 'Altezza ~22 cm', 'Peso ~220 g', 'Chiusura Roll-Top', 'Anti-Ribaltamento'],
        features: [
            'Costole laterali e pannelli frontali/posteriori indipendenti',
            'Ampia tasca posteriore a tutta larghezza con zip',
            'Doppio passante elastico per spazzole',
            'Fibbie laterali robuste per chiusura ermetica'
        ],
        views: [
            { label: 'Fronte', sub: 'Denim, etichetta & fascia etnica', bg: 'linear-gradient(135deg, #153e66, #0d2742)', img: 'img/catalogo/grande-fronte.jpg' },
            { label: 'Retro (Zip)', sub: 'Tasca segreta a tutta larghezza con zip', bg: 'linear-gradient(135deg, #6e1d24, #3d1014)', img: 'img/catalogo/grande-retro.jpg' },
            { label: 'Roll-Top', sub: 'Chiusura superiore arrotolabile', bg: 'linear-gradient(135deg, #334155, #1e293b)', img: 'img/catalogo/grande-chiuso.jpg' },
            { label: 'In Azione', sub: 'Capiente e pronto per la magnesite', bg: 'linear-gradient(135deg, #475569, #334155)', img: 'img/catalogo/grande-magnesite.jpg' }
        ],
        rating: 0,
        reviews: []
    },
    {
        id: 'portatabacco',
        title: 'Portatabacco Sartoriale',
        cat: 'accessori',
        catLabel: 'Accessori Upcycled',
        price: '15,00 €',
        tag: 'Pratico & Unico',
        emoji: '🪡',
        color: '#6e472b',
        shortDesc: 'Custodia tascabile con tasca per cartine e comparto filtri con zip.',
        fullDesc: 'Realizzato con i ritagli più pregiati delle nostre lavorazioni (denim, flanella tartan e tessuti etnici), compatto e pensato per durare.',
        specs: ['Chiuso ~15x8 cm', 'Tasca Cartine', 'Taschino Filtri Zip', 'Chiusura Sicura'],
        features: [
            'Scomparto principale rivestito',
            'Taschino estraibile per libretto cartine',
            'Tasca con cerniera per filtri e accendino',
            'Completamente personalizzabile negli abbinamenti'
        ],
        views: [
            { label: 'Chiuso', sub: 'Profilo compatto da tasca', bg: 'linear-gradient(135deg, #6e472b, #452b18)', img: 'img/catalogo/portatabacco-chiuso.jpg' },
            { label: 'Aperto', sub: 'Vano cartine, zip filtri & tasca principale', bg: 'linear-gradient(135deg, #8a5a36, #573720)', img: 'img/catalogo/portatabacco-aperto.jpg' },
            { label: 'Cuciture', sub: 'Fodera interna e bordo ribattuto', bg: 'linear-gradient(135deg, #5c4033, #36241c)', img: 'img/catalogo/portatabacco-cuciture.jpg' },
            { label: 'Stop Motion', sub: '', bg: 'linear-gradient(135deg, #6e472b, #452b18)', img: 'img/stopmotion/frame-01.jpg', isStopMotion: true }
        ],
        rating: 0,
        reviews: []
    },
    {
        id: 'prossimi-modelli',
        title: 'Nuovi Modelli in Arrivo',
        cat: 'futuri',
        catLabel: 'Collezione Futura',
        price: 'Prossimamente',
        tag: 'Coming Soon',
        emoji: '✨',
        color: '#5c554d',
        shortDesc: 'Prototipi di astucci, marsupi da parete e zaini upcycled.',
        fullDesc: 'Il laboratorio Sew 4 Climb è in continua evoluzione: stiamo sviluppando nuovi accessori per arrampicatori, sempre 100% da tessuti di recupero.',
        specs: ['Fase Prototipo', 'Tessuti Upcycled', 'Edizione Limitata'],
        features: [
            'Priorità ai primi pezzi per chi dona stoffe',
            'Stessa filosofia artigianale fatta a mano in Italia'
        ],
        views: [
            { label: 'Prototipi', sub: 'Marsupi, Astucci & Borse', bg: 'linear-gradient(135deg, #5c554d, #3a3530)', img: 'img/catalogo/futuri-prototipi.jpg' },
            { label: 'Materiali', sub: 'Denim grezzo & tappezzeria', bg: 'linear-gradient(135deg, #4b4741, #2e2b27)', img: 'img/catalogo/futuri-materiali.jpg' }
        ],
        comingSoon: true,
        rating: 0,
        reviews: []
    }
];

let currentProduct = null;
let currentViewIdx = 0;
let stopMotionTimer = null;
let stopMotionIdx = 0;
let stopMotionPreloaded = false;
const STOPMOTION_FRAMES = Array.from({ length: 12 }, (_, i) => `img/stopmotion/frame-${String(i + 1).padStart(2, '0')}.jpg`);

function preloadStopMotionFrames() {
    if (stopMotionPreloaded) return;
    stopMotionPreloaded = true;
    STOPMOTION_FRAMES.forEach((src, i) => {
        if (i === 0) return;
        setTimeout(() => {
            const pre = new Image();
            pre.src = src;
        }, i * 180);
    });
}

function stopStopMotion() {
    if (stopMotionTimer) {
        clearInterval(stopMotionTimer);
        stopMotionTimer = null;
    }
}

function startStopMotion() {
    stopStopMotion();
    stopMotionIdx = 0;
    const smImg = document.getElementById('stopMotionImg');
    if (!smImg) return;
    preloadStopMotionFrames();
    if (smImg.parentElement) {
        smImg.parentElement.style.background = '#e9ecef';
    }
    smImg.src = STOPMOTION_FRAMES[0];

    const scheduleNextFrame = () => {
        stopMotionTimer = setTimeout(() => {
            if (!stopMotionTimer) return;
            const nextIdx = (stopMotionIdx + 1) % STOPMOTION_FRAMES.length;
            const nextSrc = STOPMOTION_FRAMES[nextIdx];
            const loader = new Image();

            const showFrame = () => {
                if (!stopMotionTimer) return;
                stopMotionIdx = nextIdx;
                smImg.src = nextSrc;
                scheduleNextFrame();
            };

            loader.onload = () => {
                if (typeof loader.decode === 'function') {
                    loader.decode().then(showFrame).catch(showFrame);
                } else {
                    showFrame();
                }
            };
            loader.onerror = () => {
                // Se il frame fallisce il caricamento, resta sull'immagine attuale e riprova al giro successivo
                scheduleNextFrame();
            };
            loader.src = nextSrc;
        }, 950);
    };

    scheduleNextFrame();
}

function renderCarabiners(score, max = 5) {
    let html = '<span class="carabiners" aria-label="' + score + ' su ' + max + ' moschettoni">';
    const filled = Math.round(score);
    for (let i = 1; i <= max; i++) {
        const color = i <= filled ? '#2c5e3b' : '#c9c2b5';
        html += `<svg class="carabiner-icon" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3c-3.5 0-5.5 2.3-5.5 6.2 0 4.8 1.5 11.8 5.5 11.8 3.2 0 5.5-2.6 5.5-6.2 0-1.6-.4-3.1-1-4.3"/>
            <line x1="16.2" y1="6.2" x2="14.2" y2="10.8" stroke-width="2.3"/>
        </svg>`;
    }
    html += '</span>';
    return html;
}

function buildReviewsMarkup(p, scopeId) {
    const count = p.reviews ? p.reviews.length : 0;
    if (count === 0) {
        return `<div style="font-size:0.76rem; color:#888; margin-top:8px;">Nessuna recensione ancora</div>`;
    }
    const itemsHtml = p.reviews.map(r => `
        <div class="review-item">
            <div class="review-header">
                <span>${r.author}</span>
                ${renderCarabiners(r.score)}
            </div>
            <p class="review-text">${r.text}</p>
        </div>
    `).join('');

    return `
        <button type="button" class="reviews-toggle" onclick="toggleReviews(event, '${scopeId}')">
            ${renderCarabiners(p.rating)}
            <span>${p.rating.toFixed(1)} (${count})</span>
            <span class="reviews-chevron">▼</span>
        </button>
        <div class="reviews-dropdown" id="rev-${scopeId}" onclick="event.stopPropagation()">
            ${itemsHtml}
            <p class="review-note">Potrai lasciare la tua recensione al termine dell'ordine.</p>
        </div>
    `;
}

function toggleReviews(event, scopeId) {
    event.stopPropagation();
    const btn = event.currentTarget;
    const panel = document.getElementById('rev-' + scopeId);
    if (!panel) return;
    btn.classList.toggle('open');
    panel.classList.toggle('open');
}

function renderCatalog(filter, btn) {
    if (btn) {
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    }
    const grid = document.getElementById('catalogGrid');
    grid.innerHTML = '';
    const list = filter === 'all' ? products : products.filter(p => p.cat === filter);

    list.forEach(p => {
        const card = document.createElement('div');
        card.className = 'prod-card';
        card.onclick = () => openDetail(p.id);
        const hoverImgHtml = (p.views && p.views[1] && p.views[1].img)
            ? `<img class="hover-photo" src="${p.views[1].img}" alt="${p.title} - ${p.views[1].label}" loading="lazy" decoding="async" onerror="this.remove();">`
            : '';
        card.innerHTML = `
            <div class="card-visual" style="background: #eae6de;">
                <img class="real-photo" src="${p.views[0].img}" alt="${p.title}" loading="lazy" decoding="async" onerror="this.style.display='none'; this.parentElement.style.background='linear-gradient(135deg, ${p.color}dd, ${p.color})'; this.parentElement.querySelector('.card-fallback').style.display='flex';">
                ${hoverImgHtml}
                <span class="card-badge">${p.tag}</span>
                <div class="card-fallback" style="display:none; flex-direction:column; align-items:center; justify-content:center;">
                    <div style="font-size:3.2rem; margin-bottom:8px;">${p.emoji}</div>
                    <strong style="text-transform:uppercase; font-size:0.9rem;">${p.title}</strong>
                </div>
            </div>
            <div class="card-body">
                <div class="card-head">
                    <h3>${p.title}</h3>
                    <span class="card-price">${p.price}</span>
                </div>
                ${buildReviewsMarkup(p, 'card-' + p.id)}
                <p class="card-desc">${p.shortDesc}</p>
                <div class="card-foot">
                    <span>Scopri il modello</span>
                    <span>&rarr;</span>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

function openDetail(id) {
    const p = products.find(item => item.id === id);
    if (!p) return;
    currentProduct = p;

    document.getElementById('detailCat').innerText = p.catLabel + ' • Upcycled in Italy';
    document.getElementById('detailTitle').innerText = p.title;
    document.getElementById('detailPrice').innerText = p.price;
    document.getElementById('detailReviewsWrap').innerHTML = buildReviewsMarkup(p, 'detail-' + p.id);
    document.getElementById('detailDesc').innerText = p.fullDesc;
    document.getElementById('detailBadge').innerText = p.tag;

    document.getElementById('detailSpecs').innerHTML = p.specs.map(s => `<span class="spec-pill">${s}</span>`).join('');
    document.getElementById('detailFeatures').innerHTML = p.features.map(f => `<li>${f}</li>`).join('');

    const link = document.getElementById('detailConfigLink');
    if (p.comingSoon) {
        link.href = 'donazioni.php';
        link.innerHTML = '<span>Dona una stoffa per la priorità</span><span>&rarr;</span>';
    } else if (p.id === 'sacchetto-grande') {
        link.href = 'configuratore.php';
        link.innerHTML = '<span>Configura</span><span>&rarr;</span>';
    } else if (p.id === 'sacchetto-piccolo') {
        link.href = 'configuratore_piccolo.php';
        link.innerHTML = '<span>Configura</span><span>&rarr;</span>';
    } else if (p.id === 'portatabacco') {
        link.href = 'configuratore_portatabacco.php';
        link.innerHTML = '<span>Configura</span><span>&rarr;</span>';
    } else {
        link.href = 'configuratore.php?modello=' + encodeURIComponent(p.id);
        link.innerHTML = '<span>Configura</span><span>&rarr;</span>';
    }

    const thumbs = document.getElementById('detailThumbs');
    thumbs.innerHTML = '';
    const dots = document.getElementById('detailDots');
    dots.innerHTML = '';
    const track = document.getElementById('detailSlidesTrack');
    track.innerHTML = '';

    p.views.forEach((v, idx) => {
        // Precarica solo la seconda foto per non appesantire il 4G con tutto lo stop motion
        if (idx === 1 && !v.isStopMotion) {
            const pre = new Image();
            pre.src = v.img;
        }

        // Slide reale affiancata nel carosello stile Instagram
        const slide = document.createElement('div');
        slide.className = 'slide-item';
        slide.style.background = v.bg;
        const imgIdAttr = v.isStopMotion ? 'id="stopMotionImg"' : '';
        slide.innerHTML = `
            <img ${imgIdAttr} class="real-photo" src="${v.img}" alt="${v.label}" loading="${idx <= 1 ? 'eager' : 'lazy'}" decoding="async" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';" onload="this.style.display='block'; this.nextElementSibling.style.display='none';">
            <div class="slide-placeholder" style="display:none;">
                <div style="font-size:4.8rem; margin-bottom:14px;">${p.emoji}</div>
                <div style="font-size:1.8rem; font-weight:900; text-transform:uppercase;">${v.label}</div>
                <div style="font-size:0.95rem; opacity:0.9; margin-top:8px;">${v.sub}</div>
            </div>
        `;
        track.appendChild(slide);

        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'thumb-btn' + (idx === 0 ? ' active' : '');
        b.style.background = v.bg;
        b.innerHTML = `<img class="real-photo" src="${v.img}" alt="${v.label}" loading="lazy" decoding="async" onerror="this.style.display='none'"><span>${v.label}</span>`;
        b.onclick = () => selectView(idx);
        thumbs.appendChild(b);

        const d = document.createElement('button');
        d.type = 'button';
        d.className = 'slider-dot' + (idx === 0 ? ' active' : '');
        d.setAttribute('aria-label', v.label);
        d.onclick = () => selectView(idx);
        dots.appendChild(d);
    });

    track.scrollLeft = 0;
    syncActiveSlideUI(0);
    if (p.views.some(v => v.isStopMotion)) {
        setTimeout(preloadStopMotionFrames, 1500);
    }
    document.getElementById('listView').style.display = 'none';
    document.getElementById('detailView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function syncActiveSlideUI(idx) {
    if (!currentProduct) return;
    if (currentViewIdx === idx && stopMotionTimer && currentProduct.views[idx]?.isStopMotion) return;
    stopStopMotion();
    currentViewIdx = idx;
    const v = currentProduct.views[idx];
    document.getElementById('detailCounter').innerText = (idx + 1) + '/' + currentProduct.views.length;
    document.querySelectorAll('.thumb-btn').forEach((b, i) => b.classList.toggle('active', i === idx));
    document.querySelectorAll('.slider-dot').forEach((d, i) => d.classList.toggle('active', i === idx));

    if (v && v.isStopMotion) {
        startStopMotion();
    }
}

function selectView(idx) {
    if (!currentProduct) return;
    const track = document.getElementById('detailSlidesTrack');
    if (!track) return;
    track.scrollTo({ left: idx * track.clientWidth, behavior: 'smooth' });
    syncActiveSlideUI(idx);
}

function openFullscreenModal() {
    const track = document.getElementById('detailSlidesTrack');
    const activeSlide = track ? track.children[currentViewIdx] : null;
    const img = activeSlide ? activeSlide.querySelector('img.real-photo') : null;
    if (!img || img.style.display === 'none' || !img.src) return;
    const modal = document.getElementById('zoomModal');
    const modalImg = document.getElementById('zoomModalImg');
    modalImg.src = img.src;
    modalImg.style.transformOrigin = 'center center';
    modal.classList.remove('zoomed');
    modal.classList.add('active');
}

function closeZoomModal() {
    const modal = document.getElementById('zoomModal');
    const modalImg = document.getElementById('zoomModalImg');
    modal.classList.remove('active', 'zoomed');
    modalImg.style.transformOrigin = 'center center';
}

function updateModalZoomOrigin(clientX, clientY) {
    const modalImg = document.getElementById('zoomModalImg');
    if (!modalImg) return;
    const rect = modalImg.getBoundingClientRect();
    const x = Math.max(0, Math.min(100, ((clientX - rect.left) / rect.width) * 100));
    const y = Math.max(0, Math.min(100, ((clientY - rect.top) / rect.height) * 100));
    modalImg.style.transformOrigin = `${x}% ${y}%`;
}

function toggleModalZoom(event) {
    event.stopPropagation();
    const modal = document.getElementById('zoomModal');
    const modalImg = document.getElementById('zoomModalImg');
    if (!modal || !modalImg) return;
    const isZoomed = modal.classList.toggle('zoomed');
    if (isZoomed) {
        updateModalZoomOrigin(event.clientX, event.clientY);
    } else {
        modalImg.style.transformOrigin = 'center center';
    }
}

// Panning (desktop + mobile) dentro il modal zoomato e sync del carosello nativo stile Instagram
(function initZoomAndSwipe() {
    const track = document.getElementById('detailSlidesTrack');
    const modal = document.getElementById('zoomModal');
    const modalImg = document.getElementById('zoomModalImg');
    if (!track || !modal || !modalImg) return;
    let scrollRaf = null;

    modal.addEventListener('mousemove', e => {
        if (modal.classList.contains('zoomed')) {
            updateModalZoomOrigin(e.clientX, e.clientY);
        }
    });

    modal.addEventListener('touchmove', e => {
        if (modal.classList.contains('zoomed') && e.touches.length === 1) {
            updateModalZoomOrigin(e.touches[0].clientX, e.touches[0].clientY);
            e.preventDefault();
        }
    }, { passive: false });

    // Aggiorna contatore, pallini, miniature e stop-motion mentre scorri (touch mobile o touchpad desktop)
    track.addEventListener('scroll', () => {
        if (!currentProduct || !track.clientWidth) return;
        if (scrollRaf) cancelAnimationFrame(scrollRaf);
        scrollRaf = requestAnimationFrame(() => {
            const idx = Math.round(track.scrollLeft / track.clientWidth);
            const clamped = Math.max(0, Math.min(currentProduct.views.length - 1, idx));
            if (clamped !== currentViewIdx) {
                syncActiveSlideUI(clamped);
            }
        });
    }, { passive: true });
})();

function closeDetail() {
    stopStopMotion();
    document.getElementById('detailView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

const dbReviewsByProduct = <?= json_encode($recensioni_db, JSON_UNESCAPED_UNICODE) ?>;
products.forEach(p => {
    const list = dbReviewsByProduct[p.id] || [];
    p.reviews = list;
    p.rating = list.length
        ? (list.reduce((sum, r) => sum + Number(r.score || 0), 0) / list.length)
        : 0;
});

renderCatalog('all');
</script>
</body>
</html>