<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$error = '';
$success = '';

if (!empty($_SESSION['user']['user_id'])) {
    header('Location: ' . kamrappRoleDestination((string)$_SESSION['user']['felhasznalo_tipus']));
    exit;
}

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Sikeres regisztráció! Most már bejelentkezhetsz.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nev = trim((string)($_POST['nev'] ?? ''));
    $jelszo = (string)($_POST['jelszo'] ?? '');
    $tipus = (string)($_POST['felhasznalo_tipus'] ?? '');

    if ($nev === '' || $jelszo === '' || !in_array($tipus, ['v', 'f'], true)) {
        $error = 'Tölts ki minden mezőt, és válaszd ki a felhasználó típusát.';
    } else {
        try {
            $pdo = kamrappDb();

            $stmt = $pdo->prepare(
                'SELECT user_id, felhasznalo_tipus, nev, szuletesi_datum,
                        kiszallitasi_hely, jelszo
                 FROM felhasznalok
                 WHERE nev = :nev AND felhasznalo_tipus = :tipus
                 LIMIT 1'
            );
            $stmt->execute([
                ':nev' => $nev,
                ':tipus' => $tipus,
            ]);

            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Hibás felhasználónév, jelszó vagy felhasználói típus.';
            } else {
                $storedPassword = (string)$user['jelszo'];

                // A feltöltött adatbázis mintarekordjai sima szöveges jelszavakat
                // tartalmaznak. Ezeket még elfogadjuk, majd sikeres belépéskor
                // automatikusan biztonságos hash-re cseréljük.
                $isPasswordHash =
                    strpos($storedPassword, '$2y$') === 0 ||
                    strpos($storedPassword, '$2a$') === 0 ||
                    strpos($storedPassword, '$argon2') === 0;

                $passwordIsValid = $isPasswordHash
                    ? password_verify($jelszo, $storedPassword)
                    : hash_equals($storedPassword, $jelszo);

                if (!$passwordIsValid) {
                    $error = 'Hibás felhasználónév, jelszó vagy felhasználói típus.';
                } else {
                    if (!$isPasswordHash) {
                        $newHash = password_hash($jelszo, PASSWORD_DEFAULT);
                        $update = $pdo->prepare(
                            'UPDATE felhasznalok SET jelszo = :jelszo WHERE user_id = :id'
                        );
                        $update->execute([
                            ':jelszo' => $newHash,
                            ':id' => $user['user_id'],
                        ]);
                    }

                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'user_id' => (int)$user['user_id'],
                        'felhasznalo_tipus' => (string)$user['felhasznalo_tipus'],
                        'nev' => (string)$user['nev'],
                        'szuletesi_datum' => (string)$user['szuletesi_datum'],
                        'kiszallitasi_hely' => (string)$user['kiszallitasi_hely'],
                    ];

                    header('Location: ' . kamrappRoleDestination((string)$user['felhasznalo_tipus']));
                    exit;
                }
            }
        } catch (Throwable $exception) {
            error_log('Kamrapp login error: ' . $exception->getMessage());
            $error = 'Most nem sikerült csatlakozni az adatbázishoz. Ellenőrizd a beállításokat.';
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
  <title>Kamrapp – Bejelentkezés</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap');
    :root{--bg:#0d1b17;--text:#f3f7ef;--muted:#a7b8aa;--green:#b7e27b;--field:rgba(5,17,13,.52)}
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:28px 16px;color:var(--text);font-family:'DM Sans',sans-serif;background:radial-gradient(ellipse at 18% 18%,rgba(111,157,83,.2),transparent 34%),radial-gradient(ellipse at 86% 82%,rgba(44,111,83,.22),transparent 38%),linear-gradient(135deg,#0a1713,#14271f 52%,#0c1b16)}
    .layout{width:min(100%,920px);display:grid;grid-template-columns:1fr 1fr;overflow:hidden;border:1px solid rgba(220,244,224,.12);border-radius:26px;background:rgba(14,31,24,.82);box-shadow:0 30px 90px #0006;backdrop-filter:blur(16px)}
    .intro{padding:48px;display:flex;flex-direction:column;justify-content:space-between;background:linear-gradient(145deg,rgba(183,226,123,.13),transparent 55%),linear-gradient(160deg,#1c3a2d,#12271f 72%);border-right:1px solid rgba(220,244,224,.12)}
    .brand{font:800 23px 'Manrope',sans-serif;letter-spacing:-.8px;display:flex;align-items:center;gap:12px}
    .mark{width:42px;height:42px;border-radius:14px;background:var(--green);color:#172719;display:grid;place-items:center;font-size:23px}
    .copy{margin:70px 0 55px}.eyebrow,.mini{color:var(--green);font-size:11px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;margin-bottom:16px}
    h2{font:800 clamp(34px,4vw,47px)/1.12 'Manrope',sans-serif;letter-spacing:-2px;margin-bottom:18px}
    h2 span{color:var(--green)}.copy p{color:#b6c8b9;line-height:1.8;font-size:14px;max-width:330px}
    .features{display:grid;gap:14px;color:#d7e3d6;font-size:13px}.features span{color:var(--green);margin-right:9px}
    .foot{font-size:10px;letter-spacing:1px;color:#789080;margin-top:35px}
    .form-side{padding:56px clamp(28px,5vw,62px);display:flex;flex-direction:column;justify-content:center}
    .mini{margin-bottom:11px}h1{font:800 30px 'Manrope',sans-serif;letter-spacing:-1px;margin-bottom:8px}
    .sub{color:var(--muted);font-size:13px;line-height:1.6;margin-bottom:30px}
    .notice{padding:11px 13px;border-radius:10px;font-size:12px;line-height:1.5;margin:-12px 0 18px}
    .error{color:#ffd4ce;background:rgba(190,66,54,.16);border:1px solid rgba(255,130,115,.25)}
    .success{color:#d9f5b5;background:rgba(143,196,92,.13);border:1px solid rgba(183,226,123,.25)}
    .group{margin-bottom:19px}.group label,legend{display:block;color:#dce8dc;font-size:12px;font-weight:700;margin-bottom:9px}
    .input{width:100%;height:51px;padding:0 15px;color:var(--text);background:var(--field);border:1px solid rgba(207,230,209,.14);border-radius:11px;font:14px 'DM Sans',sans-serif;outline:none;transition:.2s}
    .input:focus{border-color:#8fc45c;box-shadow:0 0 0 4px rgba(183,226,123,.1)}
    .roles{border:0;margin:25px 0}.options{display:grid;grid-template-columns:1fr 1fr;gap:9px}
    .option{min-height:49px;display:flex;align-items:center;gap:9px;padding:0 12px;border:1px solid rgba(207,230,209,.14);border-radius:11px;background:rgba(5,17,13,.34);color:#c3d1c4;font-size:12px;cursor:pointer}
    .option:has(input:checked){color:var(--green);border-color:rgba(183,226,123,.65);background:rgba(183,226,123,.09)}
    .option input{accent-color:#8fc45c}
    button{height:52px;width:100%;border:0;border-radius:11px;background:var(--green);color:#172719;font:800 14px 'Manrope',sans-serif;cursor:pointer;transition:.2s}
    button:hover{background:#c8ef91;transform:translateY(-2px)}
    .register{text-align:center;color:#91a495;font-size:12px;margin-top:22px}
    a{color:var(--green);font-weight:700;text-decoration:none;margin-left:4px}a:hover{text-decoration:underline}
    @media(max-width:720px){.layout{max-width:470px;grid-template-columns:1fr}.intro{padding:28px 30px;border-right:0;border-bottom:1px solid rgba(220,244,224,.12)}.copy{margin:35px 0 28px}h2{font-size:35px}.foot{margin-top:24px}.form-side{padding:38px 30px 42px}}
    @media(max-width:390px){.options{grid-template-columns:1fr}.intro,.form-side{padding-left:22px;padding-right:22px}}
  </style>
</head>
<body>
<main class="layout">
  <section class="intro">
    <div class="brand"><span class="mark">⌂</span> kamrapp</div>
    <div class="copy">
      <div class="eyebrow">Okosabb háztartás</div>
      <h2>A kamrád, <span>kézben tartva.</span></h2>
      <p>Kövesd a készleteidet, figyeld a lejárati dátumokat, és tudd mindig, mi hiányzik otthonról.</p>
    </div>
    <div>
      <div class="features">
        <div><span>✓</span> Átlátható otthoni készlet</div>
        <div><span>◷</span> Figyelmeztetés a lejáró termékekre</div>
        <div><span>⌂</span> Egyszerűbb bevásárlás és kiszállítás</div>
      </div>
      <div class="foot">KEVESEBB PAZARLÁS. TÖBB TUDATOSSÁG.</div>
    </div>
  </section>
  <section class="form-side">
    <div class="mini">Üdv újra itt!</div>
    <h1>Bejelentkezés</h1>
    <p class="sub">Lépj be a Kamrapp-fiókodba a folytatáshoz.</p>

    <?php if ($error !== ''): ?>
      <div class="notice error"><?= h($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
      <div class="notice success"><?= h($success) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <div class="group">
        <label for="nev">Felhasználónév</label>
        <input class="input" type="text" id="nev" name="nev" placeholder="Add meg a neved" autocomplete="username" required>
      </div>
      <div class="group">
        <label for="jelszo">Jelszó</label>
        <input class="input" type="password" id="jelszo" name="jelszo" placeholder="Add meg a jelszavad" autocomplete="current-password" required>
      </div>
      <fieldset class="roles">
        <legend>Felhasználó típusa</legend>
        <div class="options">
          <label class="option" for="vevo"><input type="radio" id="vevo" name="felhasznalo_tipus" value="v" required> Vevő</label>
          <label class="option" for="futar"><input type="radio" id="futar" name="felhasznalo_tipus" value="f" required> Futár</label>
        </div>
      </fieldset>
      <button type="submit">Belépés a fiókomba&nbsp; →</button>
    </form>
    <div class="register">Még nincs fiókod? <a href="register.php">Regisztráció</a></div>
  </section>
</main>
</body>
</html>
