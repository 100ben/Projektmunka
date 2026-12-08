<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$error = '';
$nev = '';
$szulDatum = '';
$hely = '';
$tipus = 'v';

if (!empty($_SESSION['user']['user_id'])) {
    header('Location: ' . kamrappRoleDestination((string)$_SESSION['user']['felhasznalo_tipus']));
    exit;
}

// CSRF token a regisztrációs űrlaphoz.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nev = trim((string)($_POST['nev'] ?? ''));
    $szulDatum = trim((string)($_POST['szuletesi_datum'] ?? ''));
    $hely = trim((string)($_POST['kiszallitasi_hely'] ?? ''));
    $tipus = (string)($_POST['felhasznalo_tipus'] ?? '');
    $jelszo = (string)($_POST['jelszo'] ?? '');
    $jelszoUjra = (string)($_POST['jelszo_ujra'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        $error = 'Lejárt vagy érvénytelen űrlap. Frissítsd az oldalt, majd próbáld újra.';
    } elseif ($nev === '' || $szulDatum === '' || $hely === '' || $jelszo === '' ||
              !in_array($tipus, ['v', 'f'], true)) {
        $error = 'Kérjük, tölts ki minden mezőt.';
    } elseif (strlen($nev) > 100 || strlen($hely) > 255) {
        $error = 'A név legfeljebb 100, a kiszállítási hely legfeljebb 255 karakter lehet.';
    } elseif (strlen($jelszo) < 8) {
        $error = 'A jelszónak legalább 8 karakter hosszúnak kell lennie.';
    } elseif ($jelszo !== $jelszoUjra) {
        $error = 'A két jelszó nem egyezik.';
    } else {
        $date = DateTime::createFromFormat('!Y-m-d', $szulDatum);
        $dateErrors = DateTime::getLastErrors();
        $validDate = $date !== false &&
            $date->format('Y-m-d') === $szulDatum &&
            ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));

        if (!$validDate || $date > new DateTime('today')) {
            $error = 'Adj meg egy érvényes, nem jövőbeli születési dátumot.';
        } else {
            $pdo = null;
            $lockAcquired = false;

            try {
                $pdo = kamrappDb();

                // Az Adatbázisok.txt szerinti user_id nem AUTO_INCREMENT.
                // A MySQL név szerinti zárolása miatt két egyidejű regisztráció
                // sem kaphat ugyanazt a következő azonosítót.
                $lockResult = $pdo->query("SELECT GET_LOCK('kamrapp_user_id_lock', 10)")->fetchColumn();
                $lockAcquired = ((string)$lockResult === '1');

                if (!$lockAcquired) {
                    throw new RuntimeException('Nem sikerült zárolni az új felhasználó azonosítóját.');
                }

                $pdo->beginTransaction();

                $duplicate = $pdo->prepare(
                    'SELECT user_id FROM felhasznalok
                     WHERE nev = :nev AND felhasznalo_tipus = :tipus
                     LIMIT 1'
                );
                $duplicate->execute([
                    ':nev' => $nev,
                    ':tipus' => $tipus,
                ]);

                if ($duplicate->fetch()) {
                    $pdo->rollBack();
                    $error = 'Ezzel a névvel és felhasználói típussal már létezik fiók.';
                } else {
                    $nextId = (int)$pdo->query(
                        'SELECT COALESCE(MAX(user_id), 0) + 1 FROM felhasznalok'
                    )->fetchColumn();

                    $insert = $pdo->prepare(
                        'INSERT INTO felhasznalok
                            (user_id, felhasznalo_tipus, nev, szuletesi_datum, kiszallitasi_hely, jelszo)
                         VALUES
                            (:id, :tipus, :nev, :szul_datum, :hely, :jelszo)'
                    );

                    $insert->execute([
                        ':id' => $nextId,
                        ':tipus' => $tipus,
                        ':nev' => $nev,
                        ':szul_datum' => $szulDatum,
                        ':hely' => $hely,
                        ':jelszo' => password_hash($jelszo, PASSWORD_DEFAULT),
                    ]);

                    $pdo->commit();

                    // Új token a sikeres beküldés után.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: login.php?registered=1');
                    exit;
                }
            } catch (Throwable $exception) {
                if ($pdo instanceof PDO && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Kamrapp registration error: ' . $exception->getMessage());
                if ($error === '') {
                    $error = 'A regisztráció nem sikerült. Ellenőrizd az adatbázis-kapcsolatot, majd próbáld újra.';
                }
            } finally {
                if ($lockAcquired && $pdo instanceof PDO) {
                    try {
                        $pdo->query("SELECT RELEASE_LOCK('kamrapp_user_id_lock')");
                    } catch (Throwable $ignored) {
                        // A kapcsolat lezárásakor a MySQL automatikusan feloldja.
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#10231d">
  <title>Kamrapp – Regisztráció</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap');
    :root{--text:#f3f7ef;--muted:#a7b8aa;--green:#b7e27b;--field:rgba(5,17,13,.52)}
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:28px 16px;color:var(--text);font-family:'DM Sans',sans-serif;background:radial-gradient(ellipse at 18% 18%,rgba(111,157,83,.2),transparent 34%),radial-gradient(ellipse at 86% 82%,rgba(44,111,83,.22),transparent 38%),linear-gradient(135deg,#0a1713,#14271f 52%,#0c1b16)}
    .card{width:min(100%,560px);padding:clamp(26px,5vw,48px);border:1px solid rgba(220,244,224,.13);border-radius:25px;background:rgba(14,31,24,.88);box-shadow:0 30px 90px #0006;backdrop-filter:blur(16px)}
    .brand{font:800 22px 'Manrope',sans-serif;display:flex;align-items:center;gap:11px;margin-bottom:34px}
    .mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:var(--green);color:#172719;font-size:22px}
    .mini{color:var(--green);font-size:11px;letter-spacing:1.6px;font-weight:700;text-transform:uppercase;margin-bottom:11px}
    h1{font:800 31px 'Manrope',sans-serif;letter-spacing:-1px;margin-bottom:8px}
    .sub{color:var(--muted);font-size:13px;line-height:1.6;margin-bottom:27px}
    .notice{padding:11px 13px;border-radius:10px;font-size:12px;line-height:1.5;margin-bottom:18px;color:#ffd4ce;background:rgba(190,66,54,.16);border:1px solid rgba(255,130,115,.25)}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}
    .group{margin-bottom:17px}.group.full{grid-column:1/-1}
    label,legend{display:block;color:#dce8dc;font-size:12px;font-weight:700;margin-bottom:8px}
    input:not([type=radio]){width:100%;height:49px;padding:0 13px;color:var(--text);background:var(--field);border:1px solid rgba(207,230,209,.14);border-radius:11px;font:13px 'DM Sans',sans-serif;outline:none;transition:.2s}
    input:focus{border-color:#8fc45c;box-shadow:0 0 0 4px rgba(183,226,123,.1)}
    input::placeholder{color:#718477}
    fieldset{border:0;margin:3px 0 22px}
    .options{display:grid;grid-template-columns:1fr 1fr;gap:9px}
    .option{height:48px;display:flex;align-items:center;gap:9px;padding:0 12px;border:1px solid rgba(207,230,209,.14);border-radius:11px;background:rgba(5,17,13,.34);color:#c3d1c4;cursor:pointer}
    .option:has(input:checked){color:var(--green);border-color:rgba(183,226,123,.65);background:rgba(183,226,123,.09)}
    .option input{accent-color:#8fc45c}
    button{height:52px;width:100%;border:0;border-radius:11px;background:var(--green);color:#172719;font:800 14px 'Manrope',sans-serif;cursor:pointer;transition:.2s}
    button:hover{background:#c8ef91;transform:translateY(-2px)}
    .login{text-align:center;color:#91a495;font-size:12px;margin-top:22px}
    a{color:var(--green);font-weight:700;text-decoration:none;margin-left:4px}a:hover{text-decoration:underline}
    .hint{color:#8fa393;font-size:11px;line-height:1.55;margin-top:7px}
    @media(max-width:500px){.grid{grid-template-columns:1fr}.group.full{grid-column:auto}.card{padding:27px 22px}}
  </style>
</head>
<body>
<main class="card">
  <div class="brand"><span class="mark">⌂</span> kamrapp</div>
  <div class="mini">Csatlakozz hozzánk</div>
  <h1>Fiók létrehozása</h1>
  <p class="sub">Add meg az adataidat, és válaszd ki, hogy vevőként vagy futárként használod a Kamrappot.</p>

  <?php if ($error !== ''): ?>
    <div class="notice"><?= h($error) ?></div>
  <?php endif; ?>

  <form action="register.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= h((string)$_SESSION['csrf_token']) ?>">

    <div class="grid">
      <div class="group full">
        <label for="nev">Teljes név / belépési név</label>
        <input type="text" id="nev" name="nev" maxlength="100" value="<?= h($nev) ?>" placeholder="Pl. Kovács Anna" autocomplete="name" required>
        <div class="hint">A jelenlegi adatbázisban a „nev” mező azonosítja a felhasználót a belépéskor.</div>
      </div>

      <div class="group">
        <label for="szuletesi_datum">Születési dátum</label>
        <input type="date" id="szuletesi_datum" name="szuletesi_datum" max="<?= date('Y-m-d') ?>" value="<?= h($szulDatum) ?>" required>
      </div>

      <div class="group">
        <label for="kiszallitasi_hely">Kiszállítási hely</label>
        <input type="text" id="kiszallitasi_hely" name="kiszallitasi_hely" maxlength="255" value="<?= h($hely) ?>" placeholder="Irányítószám, város, cím" autocomplete="street-address" required>
      </div>

      <div class="group">
        <label for="jelszo">Jelszó</label>
        <input type="password" id="jelszo" name="jelszo" minlength="8" autocomplete="new-password" placeholder="Legalább 8 karakter" required>
      </div>

      <div class="group">
        <label for="jelszo_ujra">Jelszó újra</label>
        <input type="password" id="jelszo_ujra" name="jelszo_ujra" minlength="8" autocomplete="new-password" placeholder="Írd be újra" required>
      </div>
    </div>

    <fieldset>
      <legend>Felhasználó típusa</legend>
      <div class="options">
        <label class="option" for="vevo"><input type="radio" id="vevo" name="felhasznalo_tipus" value="v" <?= $tipus === 'v' ? 'checked' : '' ?> required> Vevő</label>
        <label class="option" for="futar"><input type="radio" id="futar" name="felhasznalo_tipus" value="f" <?= $tipus === 'f' ? 'checked' : '' ?> required> Futár</label>
      </div>
    </fieldset>

    <button type="submit">Regisztráció befejezése&nbsp; →</button>
  </form>

  <div class="login">Van már fiókod? <a href="login.php">Bejelentkezés</a></div>
</main>
</body>
</html>
