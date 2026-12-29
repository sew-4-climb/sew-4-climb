<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/mail_config.php';

$inviato = false;
$errore_invio = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['azione_donazione'])) {
    $nome = trim($_POST['nome'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $tipo_tessuto = trim($_POST['tipo_tessuto'] ?? '');
    $quantita = trim($_POST['quantita'] ?? '');
    $note = trim($_POST['note'] ?? '');

    if ($nome && $email && $tipo_tessuto && $quantita) {
        $foto_url = '';
        if (isset($_FILES['foto_stoffa']) && $_FILES['foto_stoffa']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_stoffa']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $upload_dir = __DIR__ . '/img/donazioni/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $filename = 'donazione_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_stoffa']['tmp_name'], $upload_dir . $filename)) {
                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
                        . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                        . rtrim(dirname($_SERVER['PHP_SELF'] ?? ''), '/\\');
                    $foto_url = $base_url . '/img/donazioni/' . $filename;
                }
            }
        }

        $subject = 'Nuova proposta donazione stoffa — Sew 4 Climb';
        $fotoHtml = $foto_url
            ? "<p style='margin:12px 0;'><strong>Foto allegata:</strong><br><a href='" . htmlspecialchars($foto_url) . "'><img src='" . htmlspecialchars($foto_url) . "' alt='Foto stoffa' style='max-width:320px; border-radius:8px; margin-top:6px; border:1px solid #ddd;'></a></p>"
            : "<p style='margin:12px 0; color:#777;'><em>Nessuna foto allegata.</em></p>";

        $htmlBody = "
        <div style='font-family: Arial, sans-serif; background:#f4f1ea; padding:24px;'>
            <div style='max-width:560px; margin:0 auto; background:#fff; padding:24px; border-radius:12px;'>
                <h2 style='color:#2c5e3b; margin-top:0;'>Nuova proposta donazione stoffa</h2>
                <p><strong>Nome:</strong> " . htmlspecialchars($nome) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p><strong>Tessuto:</strong> " . htmlspecialchars($tipo_tessuto) . "</p>
                <p><strong>Quantità:</strong> " . htmlspecialchars($quantita) . "</p>
                <p><strong>Note:</strong> " . nl2br(htmlspecialchars($note ?: 'Nessuna nota')) . "</p>
                $fotoHtml
            </div>
        </div>";

        $is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'])
            || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');

        if ($is_localhost) {
            $inviato = true;
        } else {
            inviaEmailOrdine('sew4climb@gmail.com', 'Laboratorio Sew 4 Climb', $subject, $htmlBody);
            $inviato = true;
        }
    } else {
        $errore_invio = true;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donazioni Stoffe — Sew 4 Climb</title>
    <style>
        :root {
            --primary: #2c5e3b;
            --primary-dark: #1e4228;
            --bg-cream: #FEFDFD;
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
            max-width: 960px;
            width: 100%;
            margin: 0 auto;
            padding: 55px 24px 80px;
            flex: 1;
        }
        .hero-text { text-align: center; max-width: 680px; margin: 0 auto 44px; }
        .eyebrow { font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: var(--primary); }
        h1 { font-size: 2.5rem; font-weight: 900; margin: 8px 0 12px; }
        .hero-text p { color: var(--text-muted); font-size: 1.02rem; line-height: 1.6; }
        .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .step-card {
            background: white;
            border-radius: 18px;
            padding: 26px 20px;
            text-align: center;
            border: 1px solid rgba(0,0,0,0.06);
            box-shadow: 0 6px 20px rgba(0,0,0,0.03);
        }
        .step-num {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
        }
        .step-card h3 { margin: 0 0 8px; font-size: 1.05rem; }
        .step-card p { margin: 0; font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; }
        .form-card {
            background: white;
            border-radius: 24px;
            padding: 36px;
            border: 1px solid rgba(0,0,0,0.06);
            box-shadow: 0 8px 24px rgba(0,0,0,0.04);
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .full { grid-column: span 2; }
        label { display: block; font-size: 0.82rem; font-weight: 700; color: #555; margin-bottom: 6px; }
        input, select, textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #d5d0c5;
            font-size: 0.94rem;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); }
        .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 34px;
            border-radius: 35px;
            font-size: 0.98rem;
            font-weight: 800;
            cursor: pointer;
            margin-top: 8px;
            transition: all 0.2s;
        }
        .btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .success-box {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
            padding: 16px 20px;
            border-radius: 14px;
            font-weight: 700;
            margin-bottom: 24px;
            text-align: center;
        }
        .footer { background: #0a0a0a; color: #666; text-align: center; padding: 28px 20px; font-size: 0.85rem; }
        @media (max-width: 768px) {
            .steps, .form-grid { grid-template-columns: 1fr; }
            .full { grid-column: span 1; }
            .form-card { padding: 24px 18px; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/header.php'; ?>

<main class="container">
    <div class="hero-text">
        <div class="eyebrow">Economia Circolare</div>
        <h1>Dona le tue stoffe</h1>
        <p>Hai vecchi jeans, camicie in flanella, ritagli di velluto o tessuti vintage che non usi più? Trasformiamoli insieme in nuovi sacchetti da arrampicata e ricevi un <strong>buono sconto del 15%</strong> sul tuo prossimo ordine!</p>
    </div>

    <div class="steps">
        <div class="step-card">
            <div class="step-num">1</div>
            <h3>Seleziona i tessuti</h3>
            <p>Jeans robusti, flanella, velluto a coste, canvas e tessuti etnici in buone condizioni (min. 25x25 cm).</p>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <h3>Compila il modulo</h3>
            <p>Descrivici brevemente cosa vorresti donare: ti risponderemo con i dettagli per la consegna o spedizione.</p>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <h3>Ricevi un buono</h3>
            <p>Come ringraziamento ricevi un codice sconto del 15% per creare la tua chalk bag personalizzata.</p>
        </div>
    </div>

    <?php if ($inviato): ?>
        <div class="success-box">✓ Grazie per il tuo contributo! Abbiamo ricevuto la tua proposta di donazione e ti contatteremo al più presto.</div>
    <?php elseif ($errore_invio): ?>
        <div class="success-box" style="background:#ffebee; color:#c62828; border-color:#ef9a9a;">✕ Non è stato possibile inviare la richiesta. Controlla i dati inseriti o riprova più tardi.</div>
    <?php endif; ?>

    <div class="form-card">
        <h2 style="margin-top:0; margin-bottom:22px; font-size:1.3rem;">Proponi una donazione di stoffa</h2>
        <form method="POST" action="donazioni.php" enctype="multipart/form-data">
            <input type="hidden" name="azione_donazione" value="1">
            <div class="form-grid">
                <div>
                    <label>Nome e Cognome</label>
                    <input type="text" name="nome" required placeholder="Es. Marco Rossi">
                </div>
                <div>
                    <label>Email di contatto</label>
                    <input type="email" name="email" required placeholder="marco@email.it">
                </div>
                <div>
                    <label>Tipologia di tessuto</label>
                    <select name="tipo_tessuto" required>
                        <option value="Denim / Jeans vintage">Denim / Jeans vintage</option>
                        <option value="Flanella / Tartan">Flanella / Tartan</option>
                        <option value="Velluto a coste">Velluto a coste</option>
                        <option value="Maglia Etnica / Tappezzeria">Maglia Etnica / Tappezzeria</option>
                        <option value="Misto ritagli sartoriali">Misto ritagli sartoriali</option>
                    </select>
                </div>
                <div>
                    <label>Quantità indicativa</label>
                    <input type="text" name="quantita" required placeholder="Es. 2 paia di jeans, 1 coperta...">
                </div>
                <div class="full">
                    <label>Foto del tessuto (opzionale — JPG, PNG o WebP)</label>
                    <input type="file" name="foto_stoffa" accept="image/jpeg,image/png,image/webp" style="background:#fafafa;">
                </div>
                <div class="full">
                    <label>Note / Descrizione (colori, stato, modalità preferita di consegna)</label>
                    <textarea name="note" rows="3" placeholder="Raccontaci brevemente la storia di questi tessuti..."></textarea>
                </div>
            </div>
            <div style="margin-top: 18px;">
                <button type="submit" class="btn-submit">Invia Proposta di Donazione &rarr;</button>
            </div>
        </form>
    </div>
</main>

<div class="footer">&copy; 2026 Sew 4 Climb — Fatto a mano in Italia</div>

</body>
</html>