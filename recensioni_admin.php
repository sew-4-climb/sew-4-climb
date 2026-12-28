<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';

// Solo admin autenticato
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

$avviso = '';
$tipo_avviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($pdo) && $pdo !== null) {
    $azione = $_POST['azione'] ?? '';
    $id_rec = (int)($_POST['id_rec'] ?? 0);

    if ($id_rec > 0) {
        try {
            if ($azione === 'elimina_recensione') {
                $stmt = $pdo->prepare("DELETE FROM recensioni WHERE id = ?");
                $stmt->execute([$id_rec]);
                $avviso = 'Recensione eliminata.';
                $tipo_avviso = 'ok';
            } elseif ($azione === 'cambia_stato') {
                $nuovo_stato = (int)($_POST['nuovo_stato'] ?? 2);
                if (in_array($nuovo_stato, [1, 2], true)) {
                    $stmt = $pdo->prepare("UPDATE recensioni SET usata = ? WHERE id = ?");
                    $stmt->execute([$nuovo_stato, $id_rec]);
                    $avviso = ($nuovo_stato === 2)
                        ? 'Recensione segnalata e nascosta dal catalogo.'
                        : 'Recensione ripristinata e visibile nel catalogo.';
                    $tipo_avviso = 'ok';
                }
            }
        } catch (PDOException $e) {
            $avviso = 'Errore durante l\'operazione sul database.';
            $tipo_avviso = 'err';
        }
    }
}

$filtro = $_GET['stato'] ?? 'tutte';
$recensioni = [];
$conteggi = ['tutte' => 0, 'visibili' => 0, 'segnalate' => 0];

if (isset($pdo) && $pdo !== null) {
    try {
        $tutte = $pdo->query("SELECT id, prodotto_id, autore, punteggio, testo, usata, data_creazione FROM recensioni WHERE usata IN (1, 2) ORDER BY data_creazione DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tutte as $r) {
            $conteggi['tutte']++;
            if ((int)$r['usata'] === 1) {
                $conteggi['visibili']++;
            } else {
                $conteggi['segnalate']++;
            }
        }

        if ($filtro === 'visibili') {
            $recensioni = array_filter($tutte, fn($r) => (int)$r['usata'] === 1);
        } elseif ($filtro === 'segnalate') {
            $recensioni = array_filter($tutte, fn($r) => (int)$r['usata'] === 2);
        } else {
            $recensioni = $tutte;
        }
    } catch (PDOException $e) {
        $avviso = 'Impossibile leggere le recensioni dal database.';
        $tipo_avviso = 'err';
    }
}

$prodotti_labels = [
    'sacchetto-piccolo' => 'Sacchettino Piccolo',
    'sacchetto-grande'  => 'Sacchettino Grande',
    'portatabacco'      => 'Portatabacco'
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recensioni — Admin Sew 4 Climb</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Georgia, "Times New Roman", serif;
            background: #f6f4ef;
            color: #222;
            margin: 0;
            padding: 28px 18px 60px;
            line-height: 1.5;
        }
        .wrap {
            max-width: 980px;
            margin: 0 auto;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 14px;
            padding-bottom: 16px;
            border-bottom: 1px solid #d8d3c8;
            margin-bottom: 24px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .topbar h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: #1c1b19;
        }
        .topbar nav {
            display: flex;
            gap: 18px;
            align-items: center;
            font-size: 0.9rem;
        }
        .topbar nav a {
            color: #2c5e3b;
            text-decoration: none;
            font-weight: 600;
        }
        .topbar nav a:hover { text-decoration: underline; }
        .topbar nav a.out { color: #8c2f2f; }

        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .tabs {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .tabs a {
            text-decoration: none;
            font-size: 0.85rem;
            color: #4a4740;
            padding: 6px 12px;
            border: 1px solid #d5cfc3;
            background: #fff;
        }
        .tabs a.active {
            background: #222;
            color: #fff;
            border-color: #222;
        }
        .btn-new {
            display: inline-block;
            background: #2c5e3b;
            color: #fff;
            text-decoration: none;
            font-size: 0.86rem;
            font-weight: 600;
            padding: 8px 14px;
            border: 1px solid #2c5e3b;
        }
        .btn-new:hover { background: #21472c; }

        .notice {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 0.9rem;
            padding: 10px 14px;
            margin-bottom: 18px;
            border-left: 3px solid #2c5e3b;
            background: #fff;
            color: #1f4029;
        }
        .notice.err {
            border-left-color: #a82020;
            color: #8c1d1d;
        }

        .empty {
            background: #fff;
            border: 1px solid #ddd7cb;
            padding: 36px 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }

        .rev-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .rev-row {
            background: #fff;
            border: 1px solid #ddd7cb;
            padding: 18px 20px;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 16px;
            align-items: start;
        }
        .rev-row.flagged {
            background: #fbf7f6;
            border-color: #e2c9c6;
        }
        .rev-meta {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 0.82rem;
            color: #666;
            margin-bottom: 6px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .rev-meta strong { color: #1c1b19; font-size: 0.92rem; }
        .rev-tag {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #9e2a2b;
            font-weight: 700;
        }
        .rev-text {
            margin: 0;
            font-size: 0.98rem;
            color: #2b2926;
            white-space: pre-wrap;
        }
        .rev-actions {
            display: flex;
            gap: 8px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .rev-actions button {
            background: #fff;
            border: 1px solid #ccc6b9;
            color: #333;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 6px 11px;
            cursor: pointer;
        }
        .rev-actions button:hover {
            border-color: #222;
        }
        .rev-actions button.flag { color: #8a4b00; border-color: #dec8a8; }
        .rev-actions button.restore { color: #2c5e3b; border-color: #bdd1c3; }
        .rev-actions button.del { color: #9e2a2b; border-color: #e0bebe; }

        @media (max-width: 680px) {
            body { padding: 18px 12px 40px; }
            .rev-row { grid-template-columns: 1fr; }
            .rev-actions { justify-content: flex-start; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <h1>Gestione recensioni</h1>
        <nav>
            <a href="admin.php">&larr; Magazzino</a>
            <a href="catalogo.php">Catalogo</a>
            <a href="reset.php" class="out">Logout</a>
        </nav>
    </div>

    <?php if ($avviso): ?>
        <div class="notice <?= $tipo_avviso === 'err' ? 'err' : '' ?>"><?= htmlspecialchars($avviso) ?></div>
    <?php endif; ?>

    <div class="controls">
        <div class="tabs">
            <a href="recensioni_admin.php?stato=tutte" class="<?= $filtro === 'tutte' ? 'active' : '' ?>">Tutte (<?= $conteggi['tutte'] ?>)</a>
            <a href="recensioni_admin.php?stato=visibili" class="<?= $filtro === 'visibili' ? 'active' : '' ?>">Visibili (<?= $conteggi['visibili'] ?>)</a>
            <a href="recensioni_admin.php?stato=segnalate" class="<?= $filtro === 'segnalate' ? 'active' : '' ?>">Segnalate (<?= $conteggi['segnalate'] ?>)</a>
        </div>
        <a href="recensione.php" class="btn-new">Scrivi una recensione</a>
    </div>

    <?php if (empty($recensioni)): ?>
        <div class="empty">Nessuna recensione in questa vista.</div>
    <?php else: ?>
        <div class="rev-list">
            <?php foreach ($recensioni as $r):
                $is_flagged = ((int)$r['usata'] === 2);
                $data_fmt = !empty($r['data_creazione']) ? date('d/m/Y', strtotime($r['data_creazione'])) : '';
            ?>
                <div class="rev-row <?= $is_flagged ? 'flagged' : '' ?>">
                    <div>
                        <div class="rev-meta">
                            <strong><?= htmlspecialchars($r['autore'] ?: 'Anonimo') ?></strong>
                            <span>&middot;</span>
                            <span><?= htmlspecialchars($prodotti_labels[$r['prodotto_id']] ?? $r['prodotto_id']) ?></span>
                            <span>&middot;</span>
                            <span><?= (int)$r['punteggio'] ?> su 5</span>
                            <?php if ($data_fmt): ?>
                                <span>&middot;</span>
                                <span><?= $data_fmt ?></span>
                            <?php endif; ?>
                            <?php if ($is_flagged): ?>
                                <span class="rev-tag">Segnalata / nascosta</span>
                            <?php endif; ?>
                        </div>
                        <p class="rev-text"><?= htmlspecialchars($r['testo'] ?? '') ?></p>
                    </div>
                    <div class="rev-actions">
                        <form method="POST" action="recensioni_admin.php?stato=<?= urlencode($filtro) ?>" style="margin:0;">
                            <input type="hidden" name="azione" value="cambia_stato">
                            <input type="hidden" name="id_rec" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="nuovo_stato" value="<?= $is_flagged ? 1 : 2 ?>">
                            <button type="submit" class="<?= $is_flagged ? 'restore' : 'flag' ?>">
                                <?= $is_flagged ? 'Ripristina' : 'Segnala' ?>
                            </button>
                        </form>
                        <form method="POST" action="recensioni_admin.php?stato=<?= urlencode($filtro) ?>" style="margin:0;" onsubmit="return confirm('Eliminare definitivamente questa recensione?');">
                            <input type="hidden" name="azione" value="elimina_recensione">
                            <input type="hidden" name="id_rec" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="del">Elimina</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>