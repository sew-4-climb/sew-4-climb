<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';

$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$errore = '';
$successo = false;
$recensione_record = null;

$prodotti_nomi = [
    'sacchetto-piccolo' => 'Sacchettino Piccolo (Falesia)',
    'sacchetto-grande'  => 'Sacchettino Grande (Boulder)',
    'portatabacco'      => 'Portatabacco Sartoriale'
];

if ($is_admin && empty($token)) {
    // Modalità Admin: può inserire recensioni sempre senza token
    $prodotto_admin = $_POST['prodotto_id'] ?? $_GET['prodotto'] ?? 'sacchetto-grande';
    if (!isset($prodotti_nomi[$prodotto_admin])) {
        $prodotto_admin = 'sacchetto-grande';
    }
    $recensione_record = [
        'id' => 0,
        'prodotto_id' => $prodotto_admin,
        'usata' => 0
    ];
} elseif (empty($token)) {
    $errore = 'Link di recensione non valido o mancante.';
} elseif (isset($pdo) && $pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM recensioni WHERE token = ? LIMIT 1");
        $stmt->execute([$token]);
        $recensione_record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$recensione_record) {
            $errore = 'Questo link di recensione non esiste oppure è scaduto.';
        } elseif ((int)$recensione_record['usata'] === 1 && !$is_admin) {
            $errore = 'Hai già inviato la tua recensione con questo link. Grazie!';
        }
    } catch (Exception $e) {
        $errore = 'Errore di connessione al database. Riprova più tardi.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errore && $recensione_record) {
    $autore = trim($_POST['autore'] ?? '');
    $punteggio = (int)($_POST['punteggio'] ?? 0);
    $testo = trim($_POST['testo'] ?? '');

    if ($autore === '' || $punteggio < 1 || $punteggio > 5 || $testo === '') {
        $errore = 'Compila tutti i campi e seleziona da 1 a 5 moschettoni.';
    } else {
        $foto_nome = null;
        if (isset($_FILES['foto_recensione']) && $_FILES['foto_recensione']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_recensione']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $upload_dir = __DIR__ . '/img/recensioni/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $filename = 'rev_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_recensione']['tmp_name'], $upload_dir . $filename)) {
                    $foto_nome = $filename;
                }
            }
        }

        try {
            if ($is_admin && (empty($token) || (int)$recensione_record['usata'] === 1)) {
                $prodotto_scelto = $_POST['prodotto_id'] ?? $recensione_record['prodotto_id'];
                if (!isset($prodotti_nomi[$prodotto_scelto])) {
                    $prodotto_scelto = 'sacchetto-grande';
                }
                $new_token = 'admin_' . bin2hex(random_bytes(12));
                $ins = $pdo->prepare("INSERT INTO recensioni (prodotto_id, autore, punteggio, testo, foto, token, usata, data_creazione) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
                $ins->execute([$prodotto_scelto, $autore, $punteggio, $testo, $foto_nome, $new_token]);
            } else {
                $upd = $pdo->prepare("UPDATE recensioni SET autore = ?, punteggio = ?, testo = ?, foto = ?, usata = 1, data_creazione = NOW() WHERE id = ? AND usata = 0");
                $upd->execute([$autore, $punteggio, $testo, $foto_nome, $recensione_record['id']]);
            }
            $successo = true;
        } catch (Exception $e) {
            $errore = 'Non è stato possibile salvare la recensione. Riprova.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lascia una recensione — Sew 4 Climb</title>
    <style>
        :root {
            --primary: #2c5e3b;
            --primary-dark: #21472c;
            --bg: #f6f4ef;
            --border: #d8d3c8;
            --text: #22201d;
            --muted: #66635c;
        }
        * { box-sizing: border-box; }
        body {
            font-family: Georgia, "Times New Roman", serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 40px 18px;
            min-height: 100vh;
        }
        .card {
            width: 100%;
            max-width: 460px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--border);
            padding: 34px 28px;
        }
        .brand {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid #ece8e0;
        }
        h1 { margin: 0 0 8px; font-size: 1.5rem; font-weight: normal; color: #1a1a1a; }
        .sub { margin: 0 0 20px; color: var(--muted); font-size: 0.94rem; line-height: 1.5; }
        .prod-pill {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: inline-block;
            color: var(--primary-dark);
            font-size: 0.85rem;
            font-weight: 600;
            border-bottom: 1px solid var(--primary);
            padding-bottom: 2px;
            margin-bottom: 22px;
        }
        label {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: #444;
            margin-bottom: 6px;
        }
        input[type="text"], textarea, select {
            width: 100%;
            padding: 10px 11px;
            border: 1px solid #cfc9bc;
            background: #fff;
            font-size: 0.96rem;
            font-family: inherit;
            color: var(--text);
            margin-bottom: 18px;
        }
        input:focus, textarea:focus, select:focus { outline: none; border-color: var(--primary); }
        .carabiner-picker {
            display: flex;
            gap: 6px;
            margin-bottom: 20px;
        }
        .carabiner-btn {
            background: #faf9f6;
            border: 1px solid #d5cfc3;
            padding: 9px;
            cursor: pointer;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .carabiner-btn.active {
            border-color: var(--primary);
            background: #f2f6f3;
        }
        .carabiner-btn svg { width: 22px; height: 22px; }
        .btn-submit {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            width: 100%;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 13px;
            font-size: 0.94rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-submit:hover { background: var(--primary-dark); }
        .alert {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 12px 14px;
            font-size: 0.9rem;
            line-height: 1.45;
            margin-bottom: 16px;
            border-left: 3px solid #a82020;
            background: #fdf6f6;
            color: #8c1d1d;
        }
        .alert.success {
            border-left-color: var(--primary);
            background: #f4f7f5;
            color: var(--primary-dark);
            text-align: center;
        }
        .back-link {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: inline-block;
            margin-top: 16px;
            color: var(--muted);
            font-size: 0.85rem;
            text-decoration: none;
        }
        .back-link:hover { text-decoration: underline; color: var(--text); }
    </style>
</head>
<body>
<div class="card">
    <div class="brand">Sew 4 Climb</div>

    <?php if ($successo): ?>
        <div class="alert success">
            <h2 style="margin:0 0 8px; font-size:1.25rem;">Grazie per la tua recensione!</h2>
            <p style="margin:0;">Il tuo feedback ci aiuta tantissimo a migliorare il nostro laboratorio.</p>
        </div>
        <div style="text-align:center;">
            <a href="catalogo.php" class="btn-submit" style="display:inline-block; text-decoration:none;">Torna al catalogo</a>
        </div>
    <?php elseif ($errore && !$recensione_record || ($errore && (int)($recensione_record['usata'] ?? 0) === 1)): ?>
        <h1>Recensione</h1>
        <div class="alert error"><?= htmlspecialchars($errore) ?></div>
        <a href="catalogo.php" class="back-link">&larr; Torna al catalogo</a>
    <?php else: ?>
        <h1>Come ti trovi?</h1>
        <p class="sub">Racconta in due righe la tua esperienza con il tuo nuovo pezzo artigianale.</p>
        <div class="prod-pill">
            <?= htmlspecialchars($prodotti_nomi[$recensione_record['prodotto_id']] ?? $recensione_record['prodotto_id']) ?>
        </div>

        <?php if ($errore): ?>
            <div class="alert error"><?= htmlspecialchars($errore) ?></div>
        <?php endif; ?>

        <form method="POST" action="recensione.php" enctype="multipart/form-data">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <input type="hidden" name="punteggio" id="punteggioInput" value="5">

            <?php if ($is_admin && (empty($token) || (int)($recensione_record['usata'] ?? 0) === 1)): ?>
                <label for="prodotto_id">Prodotto</label>
                <select id="prodotto_id" name="prodotto_id">
                    <?php foreach ($prodotti_nomi as $pid => $plabel): ?>
                        <option value="<?= htmlspecialchars($pid) ?>" <?= ($recensione_record['prodotto_id'] === $pid) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($plabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label>Voto (da 1 a 5 moschettoni)</label>
            <div class="carabiner-picker" id="carabinerPicker">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <button type="button" class="carabiner-btn active" data-score="<?= $i ?>" onclick="setScore(<?= $i ?>)" aria-label="<?= $i ?> moschettoni">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#2c5e3b" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3c-3.5 0-5.5 2.3-5.5 6.2 0 4.8 1.5 11.8 5.5 11.8 3.2 0 5.5-2.6 5.5-6.2 0-1.6-.4-3.1-1-4.3"/>
                            <line x1="16.2" y1="6.2" x2="14.2" y2="10.8" stroke-width="2.3"/>
                        </svg>
                    </button>
                <?php endfor; ?>
            </div>

            <label for="autore">Il tuo nome (es. Marco R.)</label>
            <input type="text" id="autore" name="autore" placeholder="Marco R." maxlength="60" required value="<?= htmlspecialchars($_POST['autore'] ?? '') ?>">

            <label for="testo">La tua recensione</label>
            <textarea id="testo" name="testo" rows="4" placeholder="Qualità delle cuciture, materiali, comodità..." maxlength="500" required><?= htmlspecialchars($_POST['testo'] ?? '') ?></textarea>

            <label for="foto_recensione">Foto del tuo pezzo (opzionale — JPG, PNG o WebP)</label>
            <input type="file" id="foto_recensione" name="foto_recensione" accept="image/jpeg,image/png,image/webp" style="width:100%; padding:8px; border:1px solid #cfc9bc; background:#faf9f6; margin-bottom:18px; font-size:0.88rem;">

            <button type="submit" class="btn-submit">Invia recensione</button>
        </form>
    <?php endif; ?>
</div>

<script>
function setScore(score) {
    document.getElementById('punteggioInput').value = score;
    document.querySelectorAll('#carabinerPicker .carabiner-btn').forEach(btn => {
        const val = parseInt(btn.dataset.score, 10);
        const active = val <= score;
        btn.classList.toggle('active', active);
        const svg = btn.querySelector('svg');
        if (svg) svg.setAttribute('stroke', active ? '#2c5e3b' : '#c9c2b5');
    });
}
</script>
</body>
</html>