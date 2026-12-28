<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/google_config.php';
require_once __DIR__ . '/config/db.php';

// Se l'utente non è admin, lo reindirizziamo subito alla Home Page
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

$messaggio = '';

// Funzione Helper per ridimensionare, correggere colore/luce e salvare in WebP
function salvaImmagineWebp($tmp_path, $dest_path, $max_width = null, $qualita = 85, $applica_filtro_colore = true) {
    $info = @getimagesize($tmp_path);
    if (!$info) return false;

    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg': $img = @imagecreatefromjpeg($tmp_path); break;
        case 'image/png':  $img = @imagecreatefrompng($tmp_path); break;
        case 'image/webp': $img = @imagecreatefromwebp($tmp_path); break;
        default: return false;
    }

    if (!$img) return false;

    // Correzione orientamento EXIF (per foto scattate da smartphone)
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmp_path);
        if (!empty($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3: $img = imagerotate($img, 180, 0); break;
                case 6: $img = imagerotate($img, -90, 0); break;
                case 8: $img = imagerotate($img, 90, 0); break;
            }
        }
    }

    imagepalettetotruecolor($img);

    $orig_w = imagesx($img);
    $orig_h = imagesy($img);

    if ($max_width && $orig_w > $max_width) {
        $new_w = $max_width;
        $new_h = floor($orig_h * ($max_width / $orig_w));
        $resized = imagecreatetruecolor($new_w, $new_h);
        
        // Mantiene trasparenza PNG se presente
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);
        imagedestroy($img);
        $img = $resized;
    }

    // Filtro Bilanciamento Bianco & Fedeltà Colore
    if ($applica_filtro_colore) {
        $w = imagesx($img);
        $h = imagesy($img);
        
        $r_sum = 0; $g_sum = 0; $b_sum = 0; $count = 0;
        $step = max(1, (int)(min($w, $h) / 60));
        
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $rgb = imagecolorat($img, $x, $y);
                $r_sum += ($rgb >> 16) & 0xFF;
                $g_sum += ($rgb >> 8) & 0xFF;
                $b_sum += $rgb & 0xFF;
                $count++;
            }
        }

        if ($count > 0) {
            $r_avg = $r_sum / $count;
            $g_avg = $g_sum / $count;
            $b_avg = $b_sum / $count;
            $gray_avg = ($r_avg + $g_avg + $b_avg) / 3;

            $r_gain = ($r_avg > 10) ? 1 + (($gray_avg / $r_avg) - 1) * 0.55 : 1;
            $g_gain = ($g_avg > 10) ? 1 + (($gray_avg / $g_avg) - 1) * 0.55 : 1;
            $b_gain = ($b_avg > 10) ? 1 + (($gray_avg / $b_avg) - 1) * 0.55 : 1;

            $r_gain = max(0.80, min(1.25, $r_gain));
            $g_gain = max(0.85, min(1.20, $g_gain));
            $b_gain = max(0.80, min(1.30, $b_gain));

            $sat = 1.12;
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $rgb = imagecolorat($img, $x, $y);
                    $alpha = ($rgb >> 24) & 0x7F;
                    $r = (($rgb >> 16) & 0xFF) * $r_gain;
                    $g = (($rgb >> 8) & 0xFF) * $g_gain;
                    $b = ($rgb & 0xFF) * $b_gain;

                    $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                    $r = $lum + ($r - $lum) * $sat;
                    $g = $lum + ($g - $lum) * $sat;
                    $b = $lum + ($b - $lum) * $sat;

                    $r = max(0, min(255, (int)$r));
                    $g = max(0, min(255, (int)$g));
                    $b = max(0, min(255, (int)$b));

                    $new_col = imagecolorallocatealpha($img, $r, $g, $b, $alpha);
                    imagesetpixel($img, $x, $y, $new_col);
                }
            }
        }

        imagefilter($img, IMG_FILTER_CONTRAST, -6);
    }

    $esito = imagewebp($img, $dest_path, $qualita);
    imagedestroy($img);
    return $esito;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Aggiungi nuovo materiale
    if (isset($_POST['azione']) && $_POST['azione'] === 'aggiungi') {
        $nome = trim($_POST['nome'] ?? '');
        $descrizione = trim($_POST['descrizione'] ?? '');
        $sezioni_selezionate = $_POST['sezioni'] ?? [];
        $quantita = (int)($_POST['quantita'] ?? 1);
        $pattern_id = 'pattern_' . time();
        $applica_filtro = isset($_POST['filtro_colore']) && $_POST['filtro_colore'] === '1';

        if (empty($sezioni_selezionate)) {
            $messaggio = "<div class='alert error'>Seleziona almeno una sezione di destinazione!</div>";
        } else {
            $foto_nome = null;
            $cartella_upload = __DIR__ . '/img/fabrics/';
            if (!file_exists($cartella_upload)) {
                mkdir($cartella_upload, 0777, true);
            }

            $tmp_source = null;
            $is_temp_base64 = false;

            // Gestione foto da Mirino Fotocamera oppure da Input File classico
            if (!empty($_POST['foto_mirino_base64'])) {
                $data_uri = $_POST['foto_mirino_base64'];
                if (preg_match('/^data:image\/(\w+);base64,/', $data_uri)) {
                    $data_raw = substr($data_uri, strpos($data_uri, ',') + 1);
                    $data_decoded = base64_decode($data_raw);
                    if ($data_decoded !== false) {
                        $tmp_source = sys_get_temp_dir() . '/mirino_' . uniqid() . '.jpg';
                        file_put_contents($tmp_source, $data_decoded);
                        $is_temp_base64 = true;
                    }
                }
            } elseif (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if ($ext === 'heic') {
                    $messaggio = "<div class='alert error'>ATTENZIONE: Salva/esporta la foto in JPG o PNG per vederla nel browser!</div>";
                } else {
                    $tmp_source = $_FILES['foto']['tmp_name'];
                }
            }

            if (!$messaggio && $tmp_source) {
                $base_uniq = time() . '_' . uniqid();
                $foto_nome = $base_uniq . '.webp';
                $thumb_nome = 'thumb_' . $base_uniq . '.webp';

                $dest_hd = $cartella_upload . $foto_nome;
                $dest_thumb = $cartella_upload . $thumb_nome;

                // Salva versione High-Res ottimizzata con filtro colore
                $ok_hd = salvaImmagineWebp($tmp_source, $dest_hd, 1200, 85, $applica_filtro);
                // Salva miniatura ultra-veloce per le griglie con filtro colore
                $ok_thumb = salvaImmagineWebp($tmp_source, $dest_thumb, 200, 75, $applica_filtro);

                if ($is_temp_base64 && file_exists($tmp_source)) {
                    @unlink($tmp_source);
                }

                if (!$ok_hd) {
                    $foto_nome = null;
                    $messaggio = "<div class='alert error'>Errore durante la conversione/ottimizzazione dell'immagine!</div>";
                }
            } elseif (!$messaggio) {
                $messaggio = "<div class='alert error'>Scatta una foto con il mirino oppure seleziona un file immagine!</div>";
            }

            if (!$messaggio && isset($pdo) && $pdo !== null) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO stoffe (sezione, nome, descrizione, quantita, pattern_id, foto) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($sezioni_selezionate as $sezione) {
                        $stmt->execute([$sezione, $nome, $descrizione, $quantita, $pattern_id, $foto_nome]);
                    }
                    $messaggio = "<div class='alert success'>✓ Elemento aggiunto con successo in formato ottimizzato WebP!</div>";
                } catch (PDOException $e) {
                    $messaggio = "<div class='alert error'>Errore inserimento: " . $e->getMessage() . "</div>";
                }
            }
        }
    }

    // 2. Modifica quantità veloce (+ / -)
    if (isset($_POST['azione']) && $_POST['azione'] === 'aggiorna_quantita' && isset($pdo) && $pdo !== null) {
        $id_mat = (int)($_POST['id_mat'] ?? 0);
        $delta = (int)($_POST['delta'] ?? 0);

        if ($id_mat > 0 && $delta !== 0) {
            try {
                $stmt_get = $pdo->prepare("SELECT id, quantita FROM stoffe WHERE id = ?");
                $stmt_get->execute([$id_mat]);
                $rec = $stmt_get->fetch(PDO::FETCH_ASSOC);

                if ($rec) {
                    $nuova_qta = $rec['quantita'] + $delta;
                    $stmt_upd = $pdo->prepare("UPDATE stoffe SET quantita = ? WHERE id = ?");
                    $stmt_upd->execute([max(0, $nuova_qta), $id_mat]);
                }
            } catch (PDOException $e) {
                $messaggio = "<div class='alert error'>Errore aggiornamento quantità: " . $e->getMessage() . "</div>";
            }
        }
    }

    // 3. Elimina totale materiale
    if (isset($_POST['azione']) && $_POST['azione'] === 'elimina' && isset($pdo) && $pdo !== null) {
        $id_elimina = (int)($_POST['id_elimina'] ?? 0);
        if ($id_elimina > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM stoffe WHERE id = ?");
                $stmt->execute([$id_elimina]);
                $messaggio = "<div class='alert success'>✓ Materiale rimosso dal magazzino.</div>";
            } catch (PDOException $e) {
                $messaggio = "<div class='alert error'>Errore eliminazione: " . $e->getMessage() . "</div>";
            }
        }
    }

    // 4. Elimina recensione
    if (isset($_POST['azione']) && $_POST['azione'] === 'elimina_recensione' && isset($pdo) && $pdo !== null) {
        $id_rec = (int)($_POST['id_rec'] ?? 0);
        if ($id_rec > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM recensioni WHERE id = ?");
                $stmt->execute([$id_rec]);
                $messaggio = "<div class='alert success'>✓ Recensione eliminata definitivamente.</div>";
            } catch (PDOException $e) {
                $messaggio = "<div class='alert error'>Errore eliminazione recensione: " . $e->getMessage() . "</div>";
            }
        }
    }

    // 5. Segnala/Nascondi o Ripristina recensione (usata: 1 = visibile, 2 = segnalata/nascosta)
    if (isset($_POST['azione']) && $_POST['azione'] === 'toggle_segnala_recensione' && isset($pdo) && $pdo !== null) {
        $id_rec = (int)($_POST['id_rec'] ?? 0);
        $nuovo_stato = (int)($_POST['nuovo_stato'] ?? 2);
        if ($id_rec > 0 && in_array($nuovo_stato, [1, 2], true)) {
            try {
                $stmt = $pdo->prepare("UPDATE recensioni SET usata = ? WHERE id = ?");
                $stmt->execute([$nuovo_stato, $id_rec]);
                $messaggio = $nuovo_stato === 2
                    ? "<div class='alert success'>⚠ Recensione segnalata e nascosta dal catalogo.</div>"
                    : "<div class='alert success'>✓ Recensione ripristinata e resa visibile nel catalogo.</div>";
            } catch (PDOException $e) {
                $messaggio = "<div class='alert error'>Errore aggiornamento recensione: " . $e->getMessage() . "</div>";
            }
        }
    }
}

$recensioni_admin = [];
if (isset($pdo) && $pdo !== null) {
    try {
        $recensioni_admin = $pdo->query("SELECT id, prodotto_id, autore, punteggio, testo, usata, data_creazione FROM recensioni WHERE usata IN (1, 2) ORDER BY data_creazione DESC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $recensioni_admin = [];
    }
}
$prodotti_labels = [
    'sacchetto-piccolo' => 'Sacchettino Piccolo',
    'sacchetto-grande'  => 'Sacchettino Grande',
    'portatabacco'      => 'Portatabacco'
];

$stoffe = [];
if (isset($pdo) && $pdo !== null) {
    try {
        $sql = "SELECT id, nome, sezione, quantita, foto FROM stoffe ORDER BY id DESC";
        $stoffe = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $messaggio = "<div class='alert error'>Errore lettura database: " . $e->getMessage() . "</div>";
    }
}

$gruppi = ['principali' => [], 'cerniere' => [], 'accessori' => [], 'bottoni' => []];
foreach ($stoffe as $st) {
    $sec = $st['sezione'];
    if (in_array($sec, ['pannello_frontale', 'pannello_laterale', 'base', 'sacchetto'])) {
        $gruppi['principali'][] = $st;
    } elseif ($sec === 'cerniera') {
        $gruppi['cerniere'][] = $st;
    } elseif ($sec === 'acc_bottone') {
        $gruppi['bottoni'][] = $st;
    } else {
        $gruppi['accessori'][] = $st;
    }
}

function renderTabellaStoffe($lista) {
    if (empty($lista)) {
        echo "<p style='color:#888; margin: 15px 0;'>Nessun elemento presente in questo settore.</p>";
        return;
    }
    ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Anteprima</th>
                    <th>Nome</th>
                    <th>Destinazione Specifica</th>
                    <th>Quantità Disponibile</th>
                    <th>Azione</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista as $st): 
                    $foto_src = $st['foto'];
                    $thumb_src = !empty($foto_src) && strpos($foto_src, 'thumb_') === false 
                        ? 'thumb_' . $foto_src 
                        : $foto_src;
                ?>
                    <tr>
                        <td>
                            <?php if (!empty($foto_src) && file_exists(__DIR__ . '/img/fabrics/' . $thumb_src)): ?>
                                <img src="img/fabrics/<?= htmlspecialchars($thumb_src) ?>" loading="lazy" class="img-preview" alt="Stoffa">
                            <?php elseif (!empty($foto_src) && file_exists(__DIR__ . '/img/fabrics/' . $foto_src)): ?>
                                <img src="img/fabrics/<?= htmlspecialchars($foto_src) ?>" loading="lazy" class="img-preview" alt="Stoffa">
                            <?php else: ?>
                                <span style="color:#aaa;">No Foto</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($st['nome']) ?></strong></td>
                        <td>
                            <?php 
                                $sec = $st['sezione'];
                                if ($sec === 'cerniera') echo '<span class="badge badge-cerniera">Cerniera Zip</span>';
                                elseif ($sec === 'pannello_frontale') echo '<span class="badge badge-sacchetto">Pannello Frontale</span>';
                                elseif ($sec === 'pannello_laterale') echo '<span class="badge badge-sacchetto">Pannello Laterale</span>';
                                elseif ($sec === 'base') echo '<span class="badge badge-sacchetto">Base / Fondo</span>';
                                elseif ($sec === 'acc_bottone') echo '<span class="badge badge-acc">Bottone</span>';
                                elseif (strpos($sec, 'acc_') === 0) echo '<span class="badge badge-acc">Accessorio</span>';
                                else echo '<span class="badge badge-sacchetto">'.htmlspecialchars($sec).'</span>';
                            ?>
                        </td>
                        <td>
                            <div class="qty-controls">
                                <form action="admin.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="azione" value="aggiorna_quantita">
                                    <input type="hidden" name="id_mat" value="<?= $st['id'] ?>">
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit" class="btn-qty">-</button>
                                </form>
                                <span class="qty-number"><?= $st['quantita'] ?> pz</span>
                                <form action="admin.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="azione" value="aggiorna_quantita">
                                    <input type="hidden" name="id_mat" value="<?= $st['id'] ?>">
                                    <input type="hidden" name="delta" value="1">
                                    <button type="submit" class="btn-qty">+</button>
                                </form>
                            </div>
                        </td>
                        <td>
                            <form action="admin.php" method="POST" onsubmit="return confirm('Sicuro di voler eliminare questo elemento?');">
                                <input type="hidden" name="azione" value="elimina">
                                <input type="hidden" name="id_elimina" value="<?= $st['id'] ?>">
                                <button type="submit" class="btn-delete">Elimina</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pannello Magazzino — Upcycled Lab</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f1ea; margin: 0; padding: 20px; color: #333; }
        .header-admin { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .header-nav { display: flex; align-items: center; gap: 15px; }
        .container { max-width: 1100px; margin: 0 auto; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 25px; }
        h1, h2, h3 { margin-top: 0; color: #1a1a1a; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .full-width { grid-column: span 2; }
        label { font-size: 0.85rem; font-weight: bold; display: block; margin-bottom: 5px; color: #555; }
        input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 0.95rem; }
        
        .checkbox-group { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px; background: #fafafa; padding: 12px; border: 1px solid #ddd; border-radius: 6px; }
        .checkbox-label { display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer; color: #333; margin-bottom: 0; }

        button.btn { background: #2c5e3b; color: white; border: none; padding: 14px 20px; font-size: 1rem; font-weight: bold; border-radius: 6px; cursor: pointer; width: 100%; }
        button.btn:hover { background: #21472c; }
        .btn-logout { background: #d32f2f; text-decoration: none; color: white; padding: 10px 16px; border-radius: 6px; font-size: 0.85rem; font-weight: bold; display: inline-block; }
        .btn-delete { background: #e53935; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 0.85rem; }
        
        .table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; min-width: 600px; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background: #f8f9fa; font-size: 0.85rem; text-transform: uppercase; color: #666; }
        .img-preview { width: 65px; height: 65px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; display: block; }

        .alert { padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
        .alert.success { background: #e8f5e9; color: #2e7d32; }
        .alert.error { background: #ffebee; color: #c62828; }
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; white-space: nowrap; }
        .badge-sacchetto { background: #e0f2f1; color: #00695c; }
        .badge-acc { background: #fff3e0; color: #e65100; }
        .badge-cerniera { background: #f3e5f5; color: #6a1b9a; }

        .section-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #2c5e3b; padding-bottom: 8px; margin-bottom: 15px; margin-top: 10px; }
        .section-header h3 { margin: 0; color: #2c5e3b; font-size: 1.2rem; }

        .qty-controls { display: inline-flex; align-items: center; gap: 10px; background: #f0f0f0; padding: 6px 12px; border-radius: 25px; border: 1px solid #ddd; }
        .btn-qty { background: white; border: 1px solid #ccc; color: #333; width: 36px; height: 36px; border-radius: 50%; font-size: 1.2rem; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center; line-height: 1; padding: 0; }
        .btn-qty:hover { background: #2c5e3b; color: white; border-color: #2c5e3b; }
        .qty-number { font-weight: 800; font-size: 1rem; min-width: 40px; text-align: center; }

        /* --- STILI FOTOCAMERA CON MIRINO QUADRATO --- */
        .photo-upload-box { border: 2px dashed #ccc; border-radius: 8px; padding: 15px; background: #fafafa; }
        .camera-trigger-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
        .btn-camera { background: #1a1a1a; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-weight: bold; font-size: 0.9rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        .btn-camera:hover { background: #333; }

        .camera-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.92); z-index: 9999; flex-direction: column; align-items: center; justify-content: center; padding: 15px; }
        .camera-modal.active { display: flex; }

        .camera-viewport { position: relative; width: 100%; max-width: 420px; aspect-ratio: 3 / 4; background: #000; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .camera-viewport video { width: 100%; height: 100%; object-fit: cover; }

        .viewfinder-overlay { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
        .viewfinder-box { width: 72%; aspect-ratio: 1 / 1; border: 3px solid #4caf50; border-radius: 12px; box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.55); position: relative; }
        .viewfinder-box::after { content: "INQUADRA LA STOFFA QUI"; position: absolute; bottom: -26px; left: 50%; transform: translateX(-50%); background: #4caf50; color: #fff; font-size: 0.7rem; font-weight: 800; padding: 3px 10px; border-radius: 10px; white-space: nowrap; letter-spacing: 0.5px; }

        .camera-controls { display: flex; gap: 15px; margin-top: 20px; }
        .btn-snap { background: #2c5e3b; color: white; border: 3px solid white; padding: 14px 28px; border-radius: 30px; font-size: 1rem; font-weight: 800; cursor: pointer; }
        .btn-close-cam { background: #444; color: white; border: none; padding: 14px 20px; border-radius: 30px; font-weight: bold; cursor: pointer; }

        #mirinoPreviewContainer { display: none; margin-top: 10px; align-items: center; gap: 12px; background: #e8f5e9; padding: 10px; border-radius: 6px; border: 1px solid #a5d6a7; }
        #mirinoPreviewImg { width: 70px; height: 70px; object-fit: cover; border-radius: 6px; border: 2px solid #2c5e3b; }

        /* --- OTTIMIZZAZIONE MOBILE MAGAZZINO --- */
        @media (max-width: 768px) {
            body { padding: 10px; }
            .header-admin {
                flex-direction: column;
                align-items: flex-start;
                padding: 15px 16px;
                gap: 12px;
                margin-bottom: 16px;
            }
            .header-nav {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 10px;
                padding-top: 10px;
                border-top: 1px solid #eee;
            }
            .card { padding: 16px; margin-bottom: 16px; border-radius: 12px; }
            .form-grid { grid-template-columns: 1fr; gap: 12px; }
            .full-width { grid-column: span 1; }
            .checkbox-group { grid-template-columns: 1fr 1fr; gap: 10px 8px; padding: 10px; }
            .checkbox-label { font-size: 0.82rem; }
            .camera-trigger-row { flex-direction: column; align-items: stretch; gap: 8px; }
            .btn-camera { width: 100%; justify-content: center; padding: 14px; font-size: 0.98rem; }
            button.btn { padding: 16px; font-size: 1.02rem; border-radius: 10px; }
            #mirinoPreviewContainer { flex-wrap: wrap; }
            .camera-controls { width: 100%; max-width: 420px; justify-content: space-between; }
            .btn-snap, .btn-close-cam { flex: 1; text-align: center; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header-admin">
        <div>
            <h1 style="margin:0; font-size:1.3rem;">
                <a href="index.php" style="text-decoration:none; color:inherit;">SEW 4 CLIMB — Magazzino</a>
            </h1>
            <small style="color:#666;">Autenticato come Admin: <strong><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></strong></small>
        </div>
        <div class="header-nav">
            <a href="index.php" style="color: #2c5e3b; font-weight: bold; text-decoration: none; font-size:0.9rem;">&larr; Home</a>
            <a href="catalogo.php" style="color: #2c5e3b; font-weight: bold; text-decoration: none; font-size:0.9rem;">Catalogo &rarr;</a>
            <a href="reset.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <?= $messaggio ?>

    <div class="card">
        <h3>+ Aggiungi Materiale / Accessorio al Magazzino</h3>
        <form action="admin.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="azione" value="aggiungi">
            <input type="hidden" name="foto_mirino_base64" id="fotoMirinoBase64">
            
            <div class="form-grid">
                <div>
                    <label>Nome Materiale / Accessorio:</label>
                    <input type="text" name="nome" placeholder="es. Denim Vintage, Passante Spazzola Rosso, Etichetta Leather" required>
                </div>

                <div>
                    <label>Quantità Disponibili:</label>
                    <input type="number" name="quantita" min="1" value="1" required>
                </div>

                <div class="full-width">
                    <label>Sezioni di Destinazione:</label>
                    <div class="checkbox-group">
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="pannello_frontale" checked> 1. Pannelli Frontali</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="pannello_laterale"> 2. Pannelli Laterali</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="base"> 3. Base / Fondo</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="acc_pocket"> 4. Taschina Frontale</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="acc_brush"> 5. Porta Spazzolina</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="acc_tag"> 6. Etichetta Pelle</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="cerniera"> 7. Cerniera Zip</label>
                        <label class="checkbox-label"><input type="checkbox" name="sezioni[]" value="acc_bottone"> 8. Bottone a Pressione</label>
                    </div>
                </div>

                <div class="full-width">
                    <label>Foto / Campione (JPG / PNG):</label>
                    <div class="photo-upload-box">
                        <div class="camera-trigger-row">
                            <button type="button" class="btn-camera" onclick="apriFotocameraMirino()">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                Scatta con Mirino Quadrato
                            </button>
                            <span style="font-size:0.85rem; color:#666;">oppure carica file dal dispositivo:</span>
                        </div>

                        <input type="file" name="foto" id="inputFileClassico" accept="image/jpeg,image/png,image/webp" onchange="resetMirinoSeFileScelto()">

                        <div id="mirinoPreviewContainer">
                            <img id="mirinoPreviewImg" src="" alt="Anteprima Mirino">
                            <div style="flex:1;">
                                <strong style="color:#2e7d32; font-size:0.9rem; display:block;">✓ Foto ritagliata dal mirino pronta!</strong>
                                <small style="color:#555;">Verrà applicato automaticamente il filtro di bilanciamento colore.</small>
                            </div>
                            <button type="button" onclick="annullaScattoMirino()" style="background:#e53935; color:white; border:none; padding:6px 10px; border-radius:4px; cursor:pointer; font-size:0.8rem;">Rimuovi</button>
                        </div>

                        <div style="margin-top:12px; padding-top:10px; border-top:1px solid #e0e0e0;">
                            <label class="checkbox-label" style="font-weight:bold; color:#2c5e3b;">
                                <input type="checkbox" name="filtro_colore" value="1" checked>
                                Applica filtro automatico Bilanciamento Luce & Fedeltà Colore
                            </label>
                        </div>
                    </div>
                </div>

                <div class="full-width">
                    <label>Breve Descrizione:</label>
                    <textarea name="descrizione" rows="2" placeholder="Note su materiale o colore..."></textarea>
                </div>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn">Carica a Magazzino (WebP Ottimizzato)</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Inventario Attuale per Settore (<?= count($stoffe) ?> elementi)</h2>
        
        <div class="section-header">
            <h3>🧵 Settore Pannelli Principali & Basi (<?= count($gruppi['principali']) ?>)</h3>
        </div>
        <?php renderTabellaStoffe($gruppi['principali']); ?>

        <div class="section-header" style="margin-top: 35px;">
            <h3>🤐 Settore Cerniere Zip (<?= count($gruppi['cerniere']) ?>)</h3>
        </div>
        <?php renderTabellaStoffe($gruppi['cerniere']); ?>

        <div class="section-header" style="margin-top: 35px;">
            <h3>✂️ Settore Accessori (<?= count($gruppi['accessori']) ?>)</h3>
        </div>
        <?php renderTabellaStoffe($gruppi['accessori']); ?>

        <div class="section-header" style="margin-top: 35px;">
            <h3>🔘 Settore Bottoni a Pressione (<?= count($gruppi['bottoni']) ?>)</h3>
        </div>
        <?php renderTabellaStoffe($gruppi['bottoni']); ?>
    </div>

    <div class="card">
        <div class="section-header" style="border-bottom-color: #2c5e3b; flex-wrap: wrap; gap: 10px;">
            <h3>⭐ Gestione Recensioni Clienti (<?= count($recensioni_admin) ?>)</h3>
            <a href="recensione.php" class="btn-camera" style="background:#2c5e3b; text-decoration:none; font-size:0.85rem; padding:8px 14px;">+ Nuova Recensione (Modalità Admin)</a>
        </div>
        <?php if (empty($recensioni_admin)): ?>
            <p style="color:#888; margin:15px 0;">Nessuna recensione inviata ancora.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Prodotto</th>
                            <th>Autore</th>
                            <th>Voto</th>
                            <th>Testo</th>
                            <th>Stato</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recensioni_admin as $rec): ?>
                            <?php $is_flagged = ((int)$rec['usata'] === 2); ?>
                            <tr style="<?= $is_flagged ? 'opacity:0.65; background:#fff8f8;' : '' ?>">
                                <td><strong><?= htmlspecialchars($prodotti_labels[$rec['prodotto_id']] ?? $rec['prodotto_id']) ?></strong></td>
                                <td><?= htmlspecialchars($rec['autore'] ?? '') ?></td>
                                <td style="white-space:nowrap;"><?= (int)$rec['punteggio'] ?> / 5</td>
                                <td style="max-width:280px; font-size:0.88rem;"><?= htmlspecialchars($rec['testo'] ?? '') ?></td>
                                <td>
                                    <?php if ($is_flagged): ?>
                                        <span class="badge" style="background:#ffebee; color:#c62828;">Segnalata</span>
                                    <?php else: ?>
                                        <span class="badge badge-sacchetto">Visibile</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <form action="admin.php" method="POST" style="display:inline-block; margin-right:6px;">
                                        <input type="hidden" name="azione" value="toggle_segnala_recensione">
                                        <input type="hidden" name="id_rec" value="<?= (int)$rec['id'] ?>">
                                        <input type="hidden" name="nuovo_stato" value="<?= $is_flagged ? 1 : 2 ?>">
                                        <button type="submit" class="btn-qty" style="width:auto; height:auto; border-radius:6px; padding:6px 10px; font-size:0.8rem; background:<?= $is_flagged ? '#e8f5e9' : '#fff3e0' ?>; color:<?= $is_flagged ? '#2e7d32' : '#e65100' ?>; border-color:transparent;">
                                            <?= $is_flagged ? 'Ripristina' : 'Segnala' ?>
                                        </button>
                                    </form>
                                    <form action="admin.php" method="POST" style="display:inline-block;" onsubmit="return confirm('Eliminare definitivamente questa recensione?');">
                                        <input type="hidden" name="azione" value="elimina_recensione">
                                        <input type="hidden" name="id_rec" value="<?= (int)$rec['id'] ?>">
                                        <button type="submit" class="btn-delete" style="padding:6px 10px; font-size:0.8rem;">Elimina</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- ... existing code ...