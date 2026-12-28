<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/mail_config.php'; // Includi il file mail

$is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'])
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');

if (!$is_localhost && !isset($_SESSION['user_email'])) {
    header('Location: login_google.php');
    exit;
}

$email = $_SESSION['user_email'] ?? 'test@localhost.it';
$nome  = $_SESSION['user_name'] ?? 'Cliente Test (Localhost)';
$cart  = $_SESSION['cart'] ?? [];

// Calcolo subtotale prodotti
$subtotale = 0;
foreach ($cart as $item) {
    $subtotale += (float)($item['prezzo'] ?? 0);
}

$soglia_spedizione_gratis = 45.00;
$costo_standard = ($subtotale >= $soglia_spedizione_gratis || $subtotale == 0) ? 0.00 : 6.90;

// I tuoi 3 Payment Link di Stripe (uno per prodotto)
$stripe_links = [
    'portatabacco' => 'https://buy.stripe.com/test_3cI28t0sV7sI2E6exDgMw02', // 15,00 €
    'piccolo'      => 'https://buy.stripe.com/test_eVq00l4JbaEU92uahngMw00', // 20,00 €
    'grande'       => 'https://buy.stripe.com/test_dRm4gB8ZraEUdiK2OVgMw01', // 30,00 €
];
$stripe_payment_link = ''; // Link di riserva (se nel carrello ci sono più prodotti diversi)

function getProductThumb($nome) {
    $n = mb_strtolower($nome);
    if (str_contains($n, 'portatabacco')) {
        return 'img/catalogo/portatabacco-chiuso.jpg';
    }
    if (str_contains($n, 'piccolo')) {
        return 'img/catalogo/piccolo-fronte.jpg';
    }
    return 'img/catalogo/grande-fronte.jpg';
}

function getStripeRedirectUrl($cart, $stripe_links, $fallback_link) {
    if (count($cart) === 1) {
        $n = mb_strtolower($cart[0]['nome'] ?? '');
        if (str_contains($n, 'portatabacco') && !empty($stripe_links['portatabacco'])) {
            return $stripe_links['portatabacco'];
        }
        if (str_contains($n, 'piccolo') && !empty($stripe_links['piccolo'])) {
            return $stripe_links['piccolo'];
        }
        if (!empty($stripe_links['grande'])) {
            return $stripe_links['grande'];
        }
    }
    return $fallback_link;
}

$messaggio = '';
$riepilogo_finale = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conferma_ordine'])) {
    if (!empty($cart)) {
        $cliente_nome = trim($_POST['cliente_nome'] ?? $nome);
        $cliente_email = trim($_POST['cliente_email'] ?? $email);
        $cliente_tel = trim($_POST['cliente_tel'] ?? '');
        $spedizione_scelta = $_POST['spedizione'] ?? 'ritiro';
        $pagamento_scelto = $_POST['pagamento'] ?? 'carta';

        $indirizzo = trim($_POST['indirizzo'] ?? '');
        $citta = trim($_POST['citta'] ?? '');
        $cap = trim($_POST['cap'] ?? '');
        $note_ordine = trim($_POST['note_ordine'] ?? '');

        // Calcolo spedizione lato server
        if ($spedizione_scelta === 'standard') {
            $costo_spedizione = $costo_standard;
            $label_spedizione = 'Spedizione Standard tracciata Italia (24/48h)';
        } else {
            $costo_spedizione = 0.00;
            $label_spedizione = 'Ritiro a mano / Falesia / Palestra';
        }

        $label_pagamento_map = [
            'carta'  => 'Carta di Credito / Apple Pay / Google Pay'
        ];
        $label_pagamento = $label_pagamento_map[$pagamento_scelto] ?? 'Carta di Credito / Apple Pay / Google Pay';

        $totaleOrdine = $subtotale + $costo_spedizione;

        // 1. SCALAMENTO QUANTITÀ DAL DATABASE MYSQL & CREAZIONE TOKEN RECENSIONE
        $reviewLinks = [];
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
            . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . rtrim(dirname($_SERVER['PHP_SELF'] ?? ''), '/\\');

        if (isset($pdo) && $pdo !== null) {
            foreach ($cart as $item) {
                if (!empty($item['dettagli'])) {
                    foreach ($item['dettagli'] as $part => $fabricName) {
                        if ($fabricName !== 'Nessuno' && !empty($fabricName)) {
                            try {
                                $stmt = $pdo->prepare("UPDATE stoffe SET quantita = GREATEST(0, quantita - 1) WHERE LOWER(TRIM(nome)) = LOWER(TRIM(?)) LIMIT 1");
                                $stmt->execute([$fabricName]);
                            } catch (Exception $e) {
                                // Log errore scalamento DB
                            }
                        }
                    }
                }

                // Genera token univoco recensione per ogni prodotto (visibile SOLO al laboratorio)
                $n = mb_strtolower($item['nome'] ?? '');
                $prodotto_id = str_contains($n, 'portatabacco')
                    ? 'portatabacco'
                    : (str_contains($n, 'piccolo') ? 'sacchetto-piccolo' : 'sacchetto-grande');
                $token = bin2hex(random_bytes(16));
                try {
                    $stmtRev = $pdo->prepare("INSERT INTO recensioni (prodotto_id, token, usata) VALUES (?, ?, 0)");
                    $stmtRev->execute([$prodotto_id, $token]);
                    $link = $baseUrl . '/recensione.php?token=' . $token;
                    $reviewLinks[] = [
                        'nome' => $item['nome'],
                        'link' => $link,
                        'qr'   => 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . urlencode($link)
                    ];
                } catch (Exception $e) {
                    // Log errore creazione token recensione
                }
            }
        }

        // 2. COSTRUZIONE EMAIL HTML PER CLIENTE E LABORATORIO SARTORIA
        $subject = "Conferma Ordine Sew 4 Climb — Chalk Bag Custom!";

        $dettagliHtml = "";
        foreach ($cart as $item) {
            $dettagliHtml .= "<div style='background:#f9f9f9; padding:15px; border-radius:10px; margin-bottom:15px;'>";
            $dettagliHtml .= "<h3 style='margin:0 0 10px 0; color:#2c5e3b;'>" . htmlspecialchars($item['nome']) . " (€" . number_format($item['prezzo'], 2, ',', '.') . ")</h3>";
            $dettagliHtml .= "<ul style='margin:0; padding-left:20px; font-size:14px; color:#555;'>";

            if (!empty($item['dettagli'])) {
                foreach ($item['dettagli'] as $k => $v) {
                    $dettagliHtml .= "<li><strong>" . ucfirst($k) . ":</strong> " . htmlspecialchars($v) . "</li>";
                }
            }
            $dettagliHtml .= "</ul></div>";
        }

        $indirizzoHtml = ($spedizione_scelta === 'standard')
            ? "<p style='margin:4px 0;'><strong>Indirizzo:</strong> " . htmlspecialchars($indirizzo) . ", " . htmlspecialchars($cap) . " " . htmlspecialchars($citta) . "</p>"
            : "";

        $noteHtml = !empty($note_ordine)
            ? "<p style='margin:4px 0;'><strong>Note:</strong> " . htmlspecialchars($note_ordine) . "</p>"
            : "";

        $htmlBody = "
        <div style='font-family: Arial, sans-serif; background:#f4f1ea; padding:30px;'>
            <div style='max-width:600px; margin:0 auto; background:white; padding:30px; border-radius:16px;'>
                <h1 style='color:#2c5e3b; margin-top:0;'>SEW 4 CLIMB</h1>
                <h2>Grazie per il tuo ordine, " . htmlspecialchars($cliente_nome) . "!</h2>
                <p>Abbiamo preso in carico la tua richiesta. I nostri artigiani inizieranno a lavorare subito alla tua Chalk Bag personalizzata.</p>
                <hr style='border:none; border-top:1px solid #eee; margin:20px 0;'>
                <p style='margin:4px 0;'><strong>Email:</strong> " . htmlspecialchars($cliente_email) . "</p>
                <p style='margin:4px 0;'><strong>Telefono:</strong> " . htmlspecialchars($cliente_tel) . "</p>
                <p style='margin:4px 0;'><strong>Spedizione:</strong> " . htmlspecialchars($label_spedizione) . " (€" . number_format($costo_spedizione, 2, ',', '.') . ")</p>
                $indirizzoHtml
                <p style='margin:4px 0;'><strong>Pagamento:</strong> " . htmlspecialchars($label_pagamento) . "</p>
                $noteHtml
                <hr style='border:none; border-top:1px solid #eee; margin:20px 0;'>
                <h3>Riepilogo del tuo Sacchetto Custom:</h3>
                $dettagliHtml
                <h3 style='text-align:right; color:#2c5e3b;'>Totale Ordine: €" . number_format($totaleOrdine, 2, ',', '.') . "</h3>
                <hr style='border:none; border-top:1px solid #eee; margin:20px 0;'>
                <p style='font-size:12px; color:#888;'>Sew 4 Climb — Upcycled Climbing Gear</p>
            </div>
        </div>
        ";

        // 3. INVIO EMAIL CON SMTP GMAIL (saltato su localhost)
        if (!$is_localhost) {
            // Email pulita al cliente (senza link recensione)
            inviaEmailOrdine($cliente_email, $cliente_nome, $subject, $htmlBody);

            // Email interna al laboratorio con link univoci e QR Code pronti da stampare
            if (!empty($reviewLinks)) {
                $qrHtml = '';
                foreach ($reviewLinks as $rl) {
                    $qrHtml .= "<div style='background:#f9f9f9; padding:16px; border-radius:10px; margin-bottom:16px; text-align:center;'>";
                    $qrHtml .= "<h4 style='margin:0 0 8px; color:#2c5e3b;'>" . htmlspecialchars($rl['nome']) . "</h4>";
                    $qrHtml .= "<img src='" . htmlspecialchars($rl['qr']) . "' alt='QR Code Recensione' width='200' height='200' style='border:1px solid #ddd; background:#fff; padding:8px; border-radius:8px;'><br>";
                    $qrHtml .= "<p style='font-size:12px; margin:10px 0 6px; word-break:break-all;'><a href='" . htmlspecialchars($rl['link']) . "'>" . htmlspecialchars($rl['link']) . "</a></p>";
                    $qrHtml .= "<p style='font-size:12px; margin:0;'><a href='" . htmlspecialchars($rl['qr']) . "' download='qr-recensione.png' style='color:#2c5e3b; font-weight:bold;'>Scarica QR Code</a></p>";
                    $qrHtml .= "</div>";
                }
                $labBody = "
                <div style='font-family: Arial, sans-serif; background:#f4f1ea; padding:30px;'>
                    <div style='max-width:600px; margin:0 auto; background:white; padding:30px; border-radius:16px;'>
                        <h2 style='color:#2c5e3b; margin-top:0;'>Link & QR Recensione (Uso Interno Laboratorio)</h2>
                        <p>Ordine di <strong>" . htmlspecialchars($cliente_nome) . "</strong> (" . htmlspecialchars($cliente_email) . ")</p>
                        <p style='font-size:13px; color:#555;'>Puoi stampare il QR Code qui sotto e inserirlo nel pacco, oppure inviare il link via email al cliente dopo la consegna.</p>
                        $qrHtml
                    </div>
                </div>";
                inviaEmailOrdine('sew4climb@gmail.com', 'Laboratorio Sew 4 Climb', 'QR & Link Recensione — Ordine di ' . $cliente_nome, $labBody);
            }
        }

        // 4. RIEPILOGO, SVUOTAMENTO CARRELLO E REDIRECT A STRIPE
        $riepilogo_finale = [
            'totale'     => $totaleOrdine,
            'spedizione' => $label_spedizione,
            'pagamento'  => $label_pagamento,
            'email'      => $cliente_email,
        ];

        $redirect_stripe = ($pagamento_scelto === 'carta')
            ? getStripeRedirectUrl($cart, $stripe_links, $stripe_payment_link)
            : '';

        unset($_SESSION['cart']);
        $cart = [];

        if (!empty($redirect_stripe)) {
            header('Location: ' . $redirect_stripe);
            exit;
        }

        $messaggio = "success";
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout & Conferma — Sew 4 Climb</title>
    <style>
        :root {
            --primary: #2c5e3b;
            --primary-dark: #21472c;
            --bg-cream: #f8f6f2;
            --border: #e2ded6;
            --text: #1c1b19;
            --muted: #66635c;
        }
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--bg-cream); margin: 0; padding: 32px 16px; color: var(--text); line-height: 1.45; }
        .container { max-width: 1040px; margin: 0 auto; background: #fff; padding: 36px 40px; border: 1px solid var(--border); border-radius: 6px; }
        h1 { color: var(--text); margin: 0 0 6px; font-size: 1.75rem; font-weight: 700; letter-spacing: -0.02em; }
        .user-badge { color: var(--muted); font-size: 0.88rem; margin-bottom: 28px; padding-bottom: 16px; border-bottom: 1px solid var(--border); }
        .checkout-grid { display: grid; grid-template-columns: 1.35fr 0.85fr; gap: 40px; align-items: start; }
        .checkout-summary-col { position: sticky; top: 24px; background: #faf8f5; border: 1px solid var(--border); border-radius: 6px; padding: 24px; }
        .section-box { padding: 20px 0; border-bottom: 1px solid var(--border); }
        .section-box:first-child { padding-top: 0; }
        .section-box:last-of-type { border-bottom: none; padding-bottom: 0; }
        .section-title { margin: 0 0 14px; font-size: 0.82rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .full { grid-column: span 2; }
        label.field-label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--text); margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="tel"], textarea {
            width: 100%; padding: 10px 12px; border: 1px solid #d4cfc5; border-radius: 4px; font-size: 0.94rem; font-family: inherit; background: #fff; color: var(--text);
        }
        input:focus, textarea:focus { outline: none; border-color: var(--primary); }
        .option-card {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            background: #fff; border: 1px solid var(--border); border-radius: 4px; padding: 12px 14px;
            margin-bottom: 8px; cursor: pointer; transition: border-color 0.15s ease, background 0.15s ease;
        }
        .option-card:last-child { margin-bottom: 0; }
        .option-card:hover { border-color: #b8b2a6; }
        .option-card.active { border-color: var(--primary); border-width: 1.5px; background: #f4f8f5; }
        .option-left { display: flex; align-items: center; gap: 12px; }
        .option-left input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0; }
        .option-title { font-weight: 600; font-size: 0.93rem; color: var(--text); display: block; }
        .option-sub { font-size: 0.8rem; color: var(--muted); }
        .option-price { font-weight: 700; color: var(--text); font-size: 0.92rem; white-space: nowrap; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.94rem; color: var(--muted); }
        .summary-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; font-size: 0.92rem; color: var(--text); }
        .summary-item-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .summary-item-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border); background: #eae6de; flex-shrink: 0; }
        .summary-item-name { font-weight: 500; line-height: 1.3; }
        .summary-total { display: flex; justify-content: space-between; font-weight: 700; font-size: 1.15rem; color: var(--text); border-top: 1px solid var(--border); padding-top: 12px; margin-top: 10px; }
        .btn-pay { background: var(--primary); color: #fff; border: none; padding: 15px; font-size: 0.98rem; font-weight: 600; border-radius: 4px; cursor: pointer; width: 100%; margin-top: 16px; transition: background 0.15s; }
        .btn-pay:hover { background: var(--primary-dark); }
        .mobile-sticky-bar { display: none; }
        .alert-success { background: #f4f8f5; color: var(--primary-dark); padding: 28px; border-radius: 6px; text-align: center; border: 1px solid #c8dbc9; }
        .back-link { display: inline-block; margin-top: 18px; color: var(--muted); text-decoration: none; font-size: 0.88rem; }
        .back-link:hover { color: var(--text); text-decoration: underline; }
        .shipping-note { font-size: 0.8rem; color: var(--primary); margin-top: 8px; }
        @media (max-width: 860px) {
            body { padding: 14px 10px 92px; }
            .container { padding: 20px 16px; }
            .checkout-grid { grid-template-columns: 1fr; gap: 20px; }
            .checkout-summary-col { position: static; padding: 18px 16px; }
            .checkout-summary-col .btn-pay { display: none; }
            .mobile-sticky-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                background: #fff;
                border-top: 1px solid var(--border);
                padding: 12px 16px;
                z-index: 900;
                box-shadow: 0 -4px 16px rgba(0,0,0,0.06);
            }
            .mobile-sticky-total { display: flex; flex-direction: column; line-height: 1.15; }
            .mobile-sticky-total small { font-size: 0.72rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
            .mobile-sticky-total strong { font-size: 1.12rem; color: var(--text); }
            .mobile-sticky-bar .btn-pay { margin-top: 0; width: auto; flex: 1; max-width: 220px; padding: 13px 18px; }
        }
        @media (max-width: 540px) {
            .form-grid { grid-template-columns: 1fr; }
            .full { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($messaggio === 'success'): ?>
        <div class="alert-success">
            <h2 style="margin-top:0; font-weight:700;">Ordine confermato</h2>
            <p>Totale registrato: <strong>€<?= number_format($riepilogo_finale['totale'], 2, ',', '.') ?></strong></p>
            <p style="font-size:0.9rem; color:var(--muted);">
                Spedizione: <?= htmlspecialchars($riepilogo_finale['spedizione']) ?><br>
                Pagamento: <?= htmlspecialchars($riepilogo_finale['pagamento']) ?>
            </p>
            <p style="font-size:0.9rem;">Abbiamo inviato il riepilogo a <strong><?= htmlspecialchars($riepilogo_finale['email']) ?></strong>.</p>
            <a href="catalogo.php" style="display:inline-block; margin-top:12px; background:var(--primary); color:white; padding:11px 22px; border-radius:4px; text-decoration:none; font-weight:600; font-size:0.92rem;">Torna al catalogo</a>
        </div>
    <?php else: ?>
        <h1>Checkout</h1>

        <div class="user-badge">
            Accesso effettuato come <strong><?= htmlspecialchars($nome) ?></strong> (<?= htmlspecialchars($email) ?>)
        </div>

        <form method="POST" action="checkout.php" id="checkoutForm">
            <input type="hidden" name="conferma_ordine" value="1">

            <div class="checkout-grid">
                <div class="checkout-form-col">
                    <!-- STEP 1: DATI CLIENTE -->
                    <div class="section-box">
                        <h3 class="section-title">I tuoi dati</h3>
                        <div class="form-grid">
                            <div>
                                <label class="field-label">Nome e cognome</label>
                                <input type="text" name="cliente_nome" value="<?= htmlspecialchars($nome) ?>" required>
                            </div>
                            <div>
                                <label class="field-label">Email</label>
                                <input type="email" name="cliente_email" value="<?= htmlspecialchars($email) ?>" required>
                            </div>
                            <div class="full">
                                <label class="field-label">Telefono</label>
                                <input type="tel" name="cliente_tel" placeholder="Es. 333 1234567" required>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: SPEDIZIONE -->
                    <div class="section-box">
                        <h3 class="section-title">Spedizione</h3>

                        <label class="option-card active" onclick="selectOption(this, 'shipping')">
                            <span class="option-left">
                                <input type="radio" name="spedizione" value="ritiro" checked onchange="aggiornaSpedizione()">
                                <span>
                                    <span class="option-title">Ritiro a mano / Falesia / Palestra</span>
                                    <span class="option-sub">Ci accordiamo insieme per la consegna a mano</span>
                                </span>
                            </span>
                            <span class="option-price">Gratis</span>
                        </label>

                        <label class="option-card" onclick="selectOption(this, 'shipping')">
                            <span class="option-left">
                                <input type="radio" name="spedizione" value="standard" onchange="aggiornaSpedizione()">
                                <span>
                                    <span class="option-title">Spedizione Standard tracciata Italia (24/48h)</span>
                                    <span class="option-sub">Gratuita per ordini pari o superiori a €45,00</span>
                                </span>
                            </span>
                            <span class="option-price"><?= $costo_standard == 0 ? 'Gratis' : '€' . number_format($costo_standard, 2, ',', '.') ?></span>
                        </label>

                        <?php if ($subtotale > 0 && $subtotale < $soglia_spedizione_gratis): ?>
                            <div class="shipping-note">Aggiungi €<?= number_format($soglia_spedizione_gratis - $subtotale, 2, ',', '.') ?> per ottenere la spedizione gratuita!</div>
                        <?php endif; ?>

                        <div id="addressFields" style="display:none; margin-top:14px; padding-top:14px; border-top:1px dashed #ddd;">
                            <div class="form-grid">
                                <div class="full">
                                    <label class="field-label">Indirizzo e numero civico</label>
                                    <input type="text" name="indirizzo" id="inputIndirizzo" placeholder="Es. Via Roma 12">
                                </div>
                                <div>
                                    <label class="field-label">Città</label>
                                    <input type="text" name="citta" id="inputCitta" placeholder="Es. Firenze">
                                </div>
                                <div>
                                    <label class="field-label">CAP</label>
                                    <input type="text" name="cap" id="inputCap" placeholder="Es. 50100">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: PAGAMENTO -->
                    <div class="section-box">
                        <h3 class="section-title">Pagamento</h3>

                        <label class="option-card active" onclick="selectOption(this, 'payment')">
                            <span class="option-left">
                                <input type="radio" name="pagamento" value="carta" checked>
                                <span>
                                    <span class="option-title">Carta di Credito / Apple Pay / Google Pay</span>
                                    <span class="option-sub">Pagamento rapido e sicuro (Stripe)</span>
                                </span>
                            </span>
                        </label>

                        <div style="margin-top:12px;">
                            <label class="field-label">Note per il laboratorio (opzionale)</label>
                            <textarea name="note_ordine" rows="2" placeholder="Es. preferenze consegna, dedica regalo..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- COLONNA DESTRA: RIEPILOGO FISSO SU DESKTOP -->
                <div class="checkout-summary-col">
                    <h3 class="section-title">Riepilogo ordine</h3>
                    <?php foreach ($cart as $item): ?>
                        <div class="summary-item">
                            <div class="summary-item-left">
                                <img class="summary-item-thumb" src="<?= htmlspecialchars(getProductThumb($item['nome'])) ?>" alt="<?= htmlspecialchars($item['nome']) ?>" loading="lazy" onerror="this.style.visibility='hidden';">
                                <span class="summary-item-name"><?= htmlspecialchars($item['nome']) ?></span>
                            </div>
                            <span style="color:var(--text); font-weight:600; white-space:nowrap;">€<?= number_format($item['prezzo'], 2, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="summary-row" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border);">
                        <span>Spedizione</span>
                        <span style="color:var(--text);" id="shippingCostDisplay">Gratis</span>
                    </div>
                    <div class="summary-total">
                        <span>Totale</span>
                        <span id="totalCostDisplay">€<?= number_format($subtotale, 2, ',', '.') ?></span>
                    </div>

                    <button type="submit" class="btn-pay">Conferma ordine</button>
                    <a href="cart.php" class="back-link">&larr; Torna al carrello</a>
                </div>
            </div>

            <!-- BARRA FISSA IN BASSO SOLO SU MOBILE -->
            <div class="mobile-sticky-bar">
                <div class="mobile-sticky-total">
                    <small>Totale</small>
                    <strong id="mobileTotalCostDisplay">€<?= number_format($subtotale, 2, ',', '.') ?></strong>
                </div>
                <button type="submit" class="btn-pay">Conferma ordine</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
const subtotale = <?= json_encode((float)$subtotale) ?>;
const costoStandard = <?= json_encode((float)$costo_standard) ?>;

function formatEuro(val) {
    return '€' + val.toFixed(2).replace('.', ',');
}

function selectOption(labelEl, group) {
    const parent = labelEl.parentElement;
    parent.querySelectorAll('.option-card').forEach(c => c.classList.remove('active'));
    labelEl.classList.add('active');
}

function aggiornaSpedizione() {
    const selected = document.querySelector('input[name="spedizione"]:checked')?.value || 'ritiro';
    const addressFields = document.getElementById('addressFields');
    const shippingDisplay = document.getElementById('shippingCostDisplay');
    const totalDisplay = document.getElementById('totalCostDisplay');
    const mobileTotalDisplay = document.getElementById('mobileTotalCostDisplay');

    const reqInputs = [
        document.getElementById('inputIndirizzo'),
        document.getElementById('inputCitta'),
        document.getElementById('inputCap')
    ];

    let shippingCost = 0;
    if (selected === 'standard') {
        shippingCost = costoStandard;
        addressFields.style.display = 'block';
        reqInputs.forEach(i => { if (i) i.required = true; });
    } else {
        shippingCost = 0;
        addressFields.style.display = 'none';
        reqInputs.forEach(i => { if (i) i.required = false; });
    }

    const totalFormatted = formatEuro(subtotale + shippingCost);
    shippingDisplay.textContent = shippingCost === 0 ? 'Gratis' : formatEuro(shippingCost);
    totalDisplay.textContent = totalFormatted;
    if (mobileTotalDisplay) mobileTotalDisplay.textContent = totalFormatted;
}
</script>

</body>
</html>