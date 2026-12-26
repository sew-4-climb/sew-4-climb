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
$soglia_spedizione_gratis = 60.00;
$costo_standard = ($subtotale >= $soglia_spedizione_gratis) ? 0.00 : 6.90;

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
            'carta' => 'Carta di Credito / Apple Pay / Google Pay',
            'paypal' => 'PayPal',
            'bonifico' => 'Bonifico Bancario / Contanti alla consegna'
        ];
        $label_pagamento = $label_pagamento_map[$pagamento_scelto] ?? 'Bonifico Bancario / Contanti alla consegna';

        $totaleOrdine = $subtotale + $costo_spedizione;

        // 1. SCALAMENTO QUANTITÀ DAL DATABASE MYSQL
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
            inviaEmailOrdine($cliente_email, $cliente_nome, $subject, $htmlBody);
        }

        $riepilogo_finale = [
            'email' => $cliente_email,
            'spedizione' => $label_spedizione,
            'pagamento' => $label_pagamento,
            'totale' => $totaleOrdine
        ];

        unset($_SESSION['cart']);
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
            --bg-cream: #f4f1ea;
        }
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--bg-cream); margin: 0; padding: 36px 16px; color: #333; }
        .container { max-width: 720px; margin: 0 auto; background: white; padding: 34px; border-radius: 20px; box-shadow: 0 4px 25px rgba(0,0,0,0.06); }
        h1 { color: #1a1a1a; margin-top: 0; font-size: 1.85rem; }
        .user-badge { background: rgba(44, 94, 59, 0.08); border: 1px solid rgba(44, 94, 59, 0.25); padding: 14px 18px; border-radius: 12px; color: var(--primary); font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; font-size: 0.94rem; }
        .section-box { background: #fafafa; border: 1px solid #eee; padding: 20px; border-radius: 14px; margin-bottom: 20px; }
        .section-title { margin: 0 0 14px; font-size: 1.05rem; font-weight: 800; color: #1a1a1a; display: flex; align-items: center; gap: 8px; }
        .step-badge { background: var(--primary); color: white; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.78rem; font-weight: 800; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .full { grid-column: span 2; }
        label.field-label { display: block; font-size: 0.82rem; font-weight: 700; color: #555; margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="tel"], textarea {
            width: 100%; padding: 11px 13px; border: 1px solid #d5d0c5; border-radius: 10px; font-size: 0.94rem; font-family: inherit; background: white;
        }
        input:focus, textarea:focus { outline: none; border-color: var(--primary); }
        .option-card {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            background: white; border: 1.5px solid #e2ddd3; border-radius: 12px; padding: 14px 16px;
            margin-bottom: 10px; cursor: pointer; transition: all 0.2s ease;
        }
        .option-card:last-child { margin-bottom: 0; }
        .option-card:hover { border-color: var(--primary); }
        .option-card.active { border-color: var(--primary); background: rgba(44, 94, 59, 0.05); }
        .option-left { display: flex; align-items: center; gap: 12px; }
        .option-left input[type="radio"] { accent-color: var(--primary); width: 18px; height: 18px; margin: 0; }
        .option-title { font-weight: 700; font-size: 0.95rem; color: #1a1a1a; display: block; }
        .option-sub { font-size: 0.8rem; color: #666; }
        .option-price { font-weight: 800; color: var(--primary); font-size: 0.95rem; white-space: nowrap; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.98rem; color: #444; }
        .summary-total { display: flex; justify-content: space-between; font-weight: 900; font-size: 1.25rem; color: #1a1a1a; border-top: 1px solid #e5e5e5; padding-top: 12px; margin-top: 10px; }
        .btn-pay { background: var(--primary); color: white; border: none; padding: 18px; font-size: 1.08rem; font-weight: 800; border-radius: 35px; cursor: pointer; width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px; transition: background 0.2s; }
        .btn-pay:hover { background: var(--primary-dark); }
        .alert-success { background: #e8f5e9; color: #2e7d32; padding: 30px; border-radius: 16px; text-align: center; border: 1px solid #2e7d32; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #666; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .shipping-note { font-size: 0.8rem; color: #2c5e3b; font-weight: 700; margin-top: 8px; }
        @media (max-width: 640px) {
            body { padding: 16px 12px; }
            .container { padding: 22px 18px; }
            .form-grid { grid-template-columns: 1fr; }
            .full { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($messaggio === 'success'): ?>
        <div class="alert-success">
            <h2 style="margin-top:0;">✓ Ordine Confermato con Successo!</h2>
            <p>Abbiamo registrato il tuo ordine per <strong>€<?= number_format($riepilogo_finale['totale'], 2, ',', '.') ?></strong>.</p>
            <p style="font-size:0.92rem; color:#256029;">
                <strong>Spedizione:</strong> <?= htmlspecialchars($riepilogo_finale['spedizione']) ?><br>
                <strong>Pagamento:</strong> <?= htmlspecialchars($riepilogo_finale['pagamento']) ?>
            </p>
            <p>Abbiamo inviato l'email di conferma all'indirizzo <strong><?= htmlspecialchars($riepilogo_finale['email']) ?></strong> e la scheda tecnica al nostro laboratorio sartoriale.</p>
            <a href="catalogo.php" style="display:inline-block; margin-top:15px; background:var(--primary); color:white; padding:14px 28px; border-radius:30px; text-decoration:none; font-weight:bold;">Torna al Catalogo &rarr;</a>
        </div>
    <?php else: ?>
        <h1>Riepilogo Ordine & Checkout</h1>

        <div class="user-badge">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Cliente Autenticato: <?= htmlspecialchars($nome) ?> (<?= htmlspecialchars($email) ?>)</span>
        </div>

        <form method="POST" action="checkout.php" id="checkoutForm">
            <input type="hidden" name="conferma_ordine" value="1">

            <!-- STEP 1: DATI CLIENTE -->
            <div class="section-box">
                <h3 class="section-title"><span class="step-badge">1</span> I tuoi dati</h3>
                <div class="form-grid">
                    <div>
                        <label class="field-label">Nome e Cognome</label>
                        <input type="text" name="cliente_nome" value="<?= htmlspecialchars($nome) ?>" required>
                    </div>
                    <div>
                        <label class="field-label">Email di conferma</label>
                        <input type="email" name="cliente_email" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="full">
                        <label class="field-label">Telefono (per corriere o accordi ritiro)</label>
                        <input type="tel" name="cliente_tel" placeholder="Es. 333 1234567" required>
                    </div>
                </div>
            </div>

            <!-- STEP 2: SPEDIZIONE -->
            <div class="section-box">
                <h3 class="section-title"><span class="step-badge">2</span> Metodo di spedizione</h3>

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
                            <span class="option-sub">Gratuita per ordini pari o superiori a €60,00</span>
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
                <h3 class="section-title"><span class="step-badge">3</span> Metodo di pagamento</h3>

                <label class="option-card active" onclick="selectOption(this, 'payment')">
                    <span class="option-left">
                        <input type="radio" name="pagamento" value="carta" checked>
                        <span>
                            <span class="option-title">Carta di Credito / Apple Pay / Google Pay</span>
                            <span class="option-sub">Pagamento rapido e sicuro (Stripe)</span>
                        </span>
                    </span>
                </label>

                <label class="option-card" onclick="selectOption(this, 'payment')">
                    <span class="option-left">
                        <input type="radio" name="pagamento" value="paypal">
                        <span>
                            <span class="option-title">PayPal</span>
                            <span class="option-sub">Paga con il tuo account PayPal</span>
                        </span>
                    </span>
                </label>

                <label class="option-card" onclick="selectOption(this, 'payment')">
                    <span class="option-left">
                        <input type="radio" name="pagamento" value="bonifico">
                        <span>
                            <span class="option-title">Bonifico Bancario / Contanti alla consegna</span>
                            <span class="option-sub">Ideale per ritiro a mano o primi ordini</span>
                        </span>
                    </span>
                </label>

                <div style="margin-top:12px;">
                    <label class="field-label">Note per il laboratorio (opzionale)</label>
                    <textarea name="note_ordine" rows="2" placeholder="Es. preferenze consegna, dedica regalo..."></textarea>
                </div>
            </div>

            <!-- RIEPILOGO TOTALE -->
            <div class="section-box">
                <h3 style="margin-top:0; font-size:1.05rem;">Riepilogo ordine</h3>
                <?php foreach ($cart as $item): ?>
                    <div class="summary-row">
                        <span><?= htmlspecialchars($item['nome']) ?></span>
                        <strong>€<?= number_format($item['prezzo'], 2, ',', '.') ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="summary-row">
                    <span>Spedizione</span>
                    <strong id="shippingCostDisplay">Gratis</strong>
                </div>
                <div class="summary-total">
                    <span>Totale Da Pagare:</span>
                    <span style="color:var(--primary);" id="totalCostDisplay">€<?= number_format($subtotale, 2, ',', '.') ?></span>
                </div>
            </div>

            <button type="submit" class="btn-pay">Conferma l'Ordine &rarr;</button>
        </form>

        <a href="cart.php" class="back-link">&larr; Torna al carrello</a>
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

    shippingDisplay.textContent = shippingCost === 0 ? 'Gratis' : formatEuro(shippingCost);
    totalDisplay.textContent = formatEuro(subtotale + shippingCost);
}
</script>

</body>
</html>