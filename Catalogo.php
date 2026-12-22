<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
            --bg-cream: #f4f1ea;
            --text-dark: #1a1a1a;
            --text-muted: #555555;
        }
        * { box-sizing: border-box; }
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
            border-radius: 18px;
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
        }
        .card-body { padding: 18px; display: flex; flex-direction: column; flex: 1; }
        .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .card-head h3 { margin: 0; font-size: 1.05rem; font-weight: 800; }
        .card-price { font-weight: 900; color: var(--primary); font-size: 0.92rem; white-space: nowrap; }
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
        .gallery { display: flex; gap: 16px; }
        .thumbs { display: flex; flex-direction: column; gap: 12px; }
        .thumb-btn {
            width: 82px;
            height: 82px;
            border-radius: 12px;
            border: 2px solid transparent;
            color: white;
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            opacity: 0.72;
            transition: all 0.2s;
        }
        .thumb-btn.active { border-color: var(--primary); opacity: 1; transform: scale(1.04); }
        .main-visual {
            flex: 1;
            min-height: 460px;
            border-radius: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 30px;
            position: relative;
            box-shadow: 0 18px 36px rgba(0,0,0,0.1);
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
            .gallery { flex-direction: column-reverse; }
            .thumbs { flex-direction: row; overflow-x: auto; }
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
                <div class="main-visual" id="detailMainVisual">
                    <span class="card-badge" id="detailBadge" style="top:18px; left:18px; font-size:0.75rem;"></span>
                    <div id="detailEmoji" style="font-size:4.8rem; margin-bottom:14px;"></div>
                    <div id="detailViewLabel" style="font-size:1.8rem; font-weight:900; text-transform:uppercase;"></div>
                    <div id="detailViewSub" style="font-size:0.95rem; opacity:0.9; margin-top:8px;"></div>
                </div>
            </div>

            <div class="detail-info">
                <div class="eyebrow" id="detailCat"></div>
                <h1 id="detailTitle"></h1>
                <div class="detail-price" id="detailPrice"></div>
                <p id="detailDesc" style="color:var(--text-muted); font-size:0.98rem; line-height:1.65; margin-top:18px;"></p>

                <div class="specs-row" id="detailSpecs"></div>

                <a id="detailConfigLink" href="configuratore.php" class="btn-config">
                    <span>Configura il tuo</span>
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

<script>
const products = [
    {
        id: 'sacchetto-piccolo',
        title: 'Sacchettino Piccolo',
        cat: 'sacchetti',
        catLabel: 'Sacchetti Portamagnesite',
        price: '35,00 €',
        tag: 'Compatto da Falesia',
        emoji: '🧗',
        color: '#2c5e3b',
        shortDesc: 'Chalk bag leggera e compatta per arrampicata sportiva, vie lunghe e falesia.',
        fullDesc: 'Il nostro Sacchettino Piccolo è pensato per chi cerca leggerezza e massima libertà in parete, con apertura comoda e ottima tenuta della magnesite.',
        specs: ['Diametro ~11 cm', 'Altezza ~17 cm', 'Peso ~90 g', 'Cucitura Doppia'],
        features: [
            'Corpo personalizzabile in 3 o più tessuti recuperati',
            'Interno morbido in pile anti-dispersione magnesite',
            'Porta spazzolino elastico e taschina zip opzionali',
            'Passanti posteriori per cintura o moschettone'
        ],
        views: [
            { label: 'Fronte', sub: 'Taglio classico con etichetta in pelle', bg: 'linear-gradient(135deg, #2c5e3b, #1d3f27)' },
            { label: 'Retro', sub: 'Tasca opzionale con zip', bg: 'linear-gradient(135deg, #3c5443, #233328)' },
            { label: 'Fondo', sub: 'Base piatta rinforzata', bg: 'linear-gradient(135deg, #4b5d50, #2b382f)' }
        ]
    },
    {
        id: 'sacchetto-grande',
        title: 'Sacchettino Grande (Boulder)',
        cat: 'sacchetti',
        catLabel: 'Sacchetti Portamagnesite',
        price: '45,00 €',
        tag: 'Roll-Top • Più Scelto',
        emoji: '🎒',
        color: '#153e66',
        shortDesc: 'Boulder bucket capiente con chiusura roll-top e fibbia laterale a scatto.',
        fullDesc: 'Il nostro modello iconico da boulder: base rettangolare-ovale anti-ribaltamento, chiusura superiore arrotolabile e ampia tasca posteriore con cerniera zip.',
        specs: ['Base ~16x13 cm', 'Altezza ~22 cm', 'Chiusura Roll-Top', 'Anti-Ribaltamento'],
        features: [
            'Costole laterali e pannelli frontali/posteriori indipendenti',
            'Ampia tasca posteriore a tutta larghezza con zip',
            'Doppio passante elastico per spazzole',
            'Fibbie laterali robuste per chiusura ermetica'
        ],
        views: [
            { label: 'Fronte', sub: 'Denim, etichetta & fascia etnica', bg: 'linear-gradient(135deg, #153e66, #0d2742)' },
            { label: 'Retro', sub: 'Tasca segreta a tutta larghezza con zip', bg: 'linear-gradient(135deg, #6e1d24, #3d1014)' },
            { label: 'Fianco', sub: 'Costola morbida e fibbia roll-top', bg: 'linear-gradient(135deg, #334155, #1e293b)' }
        ]
    },
    {
        id: 'portatabacco',
        title: 'Portatabacco Sartoriale',
        cat: 'accessori',
        catLabel: 'Accessori Upcycled',
        price: '25,00 €',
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
            { label: 'Chiuso', sub: 'Profilo compatto da tasca', bg: 'linear-gradient(135deg, #6e472b, #452b18)' },
            { label: 'Aperto', sub: 'Vano cartine, zip filtri & tasca principale', bg: 'linear-gradient(135deg, #8a5a36, #573720)' },
            { label: 'Cuciture', sub: 'Fodera interna e bordo ribattuto', bg: 'linear-gradient(135deg, #5c4033, #36241c)' }
        ]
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
            { label: 'Prototipi', sub: 'Marsupi, Astucci & Borse', bg: 'linear-gradient(135deg, #5c554d, #3a3530)' },
            { label: 'Materiali', sub: 'Denim grezzo & tappezzeria', bg: 'linear-gradient(135deg, #4b4741, #2e2b27)' }
        ],
        comingSoon: true
    }
];

let currentProduct = null;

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
        card.innerHTML = `
            <div class="card-visual" style="background: linear-gradient(135deg, ${p.color}dd, ${p.color});">
                <span class="card-badge">${p.tag}</span>
                <div style="font-size:3.2rem; margin-bottom:8px;">${p.emoji}</div>
                <strong style="text-transform:uppercase; font-size:0.9rem;">${p.title}</strong>
            </div>
            <div class="card-body">
                <div class="card-head">
                    <h3>${p.title}</h3>
                    <span class="card-price">${p.price}</span>
                </div>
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
    document.getElementById('detailDesc').innerText = p.fullDesc;
    document.getElementById('detailBadge').innerText = p.tag;
    document.getElementById('detailEmoji').innerText = p.emoji;

    document.getElementById('detailSpecs').innerHTML = p.specs.map(s => `<span class="spec-pill">${s}</span>`).join('');
    document.getElementById('detailFeatures').innerHTML = p.features.map(f => `<li>${f}</li>`).join('');

    const link = document.getElementById('detailConfigLink');
    if (p.comingSoon) {
        link.href = 'donazioni.php';
        link.innerHTML = '<span>Dona una stoffa per la priorità</span><span>&rarr;</span>';
    } else {
        link.href = 'configuratore.php?modello=' + encodeURIComponent(p.id);
        link.innerHTML = '<span>Configura il tuo</span><span>&rarr;</span>';
    }

    const thumbs = document.getElementById('detailThumbs');
    thumbs.innerHTML = '';
    p.views.forEach((v, idx) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'thumb-btn' + (idx === 0 ? ' active' : '');
        b.style.background = v.bg;
        b.innerText = v.label;
        b.onclick = () => selectView(idx);
        thumbs.appendChild(b);
    });

    selectView(0);
    document.getElementById('listView').style.display = 'none';
    document.getElementById('detailView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function selectView(idx) {
    if (!currentProduct) return;
    const v = currentProduct.views[idx];
    document.getElementById('detailMainVisual').style.background = v.bg;
    document.getElementById('detailViewLabel').innerText = v.label;
    document.getElementById('detailViewSub').innerText = v.sub;
    document.querySelectorAll('.thumb-btn').forEach((b, i) => b.classList.toggle('active', i === idx));
}

function closeDetail() {
    document.getElementById('detailView').style.display = 'none';
    document.getElementById('listView').style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

renderCatalog('all');
</script>
</body>
</html>