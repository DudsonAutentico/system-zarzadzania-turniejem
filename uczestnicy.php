<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function ($e) {
    http_response_code(200);
    echo "<pre style='color:#ff0087;background:#001428;padding:15px;'>EXCEPTION: "
        . htmlspecialchars($e->getMessage()) . " w "
        . htmlspecialchars($e->getFile()) . ":" . (int)$e->getLine() . "</pre>";
    exit;
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        http_response_code(200);
        echo "<pre style='color:#ff0087;background:#001428;padding:15px;'>SHUTDOWN: "
            . htmlspecialchars($err['message']) . " w "
            . htmlspecialchars($err['file']) . ":" . (int)$err['line'] . "</pre>";
    }
});

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db.php';

// Sprawdzamy czy aktualnie zalogowany użytkownik to główny admin (id = 1 w tabeli administratorzy)
$czy_glowny_admin = false;
if (isset($_SESSION['zalogowany_admin']) && trim((string)$_SESSION['zalogowany_admin']) !== '') {
    $login_admina = trim((string)$_SESSION['zalogowany_admin']);
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt_admin = $pdo->prepare("SELECT id FROM administratorzy WHERE login = ? LIMIT 1");
        $stmt_admin->execute([$login_admina]);
        $admin_id = $stmt_admin->fetchColumn();
        $czy_glowny_admin = ($admin_id !== false && (int)$admin_id === 1);
    } elseif (isset($link) && $link instanceof mysqli) {
        $stmt_admin = $link->prepare("SELECT id FROM administratorzy WHERE login = ? LIMIT 1");
        if ($stmt_admin) {
            $stmt_admin->bind_param('s', $login_admina);
            $stmt_admin->execute();
            $stmt_admin->bind_result($admin_id);
            if ($stmt_admin->fetch()) {
                $czy_glowny_admin = ((int)$admin_id === 1);
            }
            $stmt_admin->close();
        }
    }
}

$biezaca_strona = basename($_SERVER['PHP_SELF']);
$edytowany_uczestnik = null;

if ($czy_glowny_admin && isset($_GET['akcja']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $akcja = $_GET['akcja'];

    if ($akcja === 'przywroc') {
        $stmt = $pdo->prepare("UPDATE uczestnicy SET czy_bierze_udzial = 1 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: " . $biezaca_strona);
        exit;
    } elseif ($akcja === 'edytuj_i_przywroc') {
        $stmt = $pdo->prepare("UPDATE uczestnicy SET czy_bierze_udzial = 1 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: " . $biezaca_strona . "?akcja=edytuj&id=" . $id);
        exit;
    } elseif ($akcja === 'edytuj') {
        $stmt = $pdo->prepare("SELECT DISTINCT * FROM uczestnicy WHERE id = ?");
        $stmt->execute([$id]);
        $edytowany_uczestnik = $stmt->fetch();
    } elseif ($akcja === 'wycofaj') {
        $stmt = $pdo->prepare("UPDATE uczestnicy SET czy_bierze_udzial = 0 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: " . $biezaca_strona);
        exit;
    }
}

if ($czy_glowny_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zapisz_edycje'])) {
    $id = (int)$_POST['id'];
    $imie = trim($_POST['imie']);
    $nazwisko = trim($_POST['nazwisko']);
    $klasa = trim($_POST['klasa']);
    $gra = trim($_POST['gra']);
    $nazwa_druzyny = trim($_POST['nazwa_druzyny']);
    $czy_pomaga = isset($_POST['czy_pomaga']) ? 1 : 0;

    $stmt = $pdo->prepare("UPDATE uczestnicy SET imie = ?, nazwisko = ?, klasa = ?, gra = ?, nazwa_druzyny = ?, czy_pomaga = ? WHERE id = ?");
    $stmt->execute([$imie, $nazwisko, $klasa, $gra, $nazwa_druzyny, $czy_pomaga, $id]);

    header("Location: " . $biezaca_strona);
    exit;
}

if (!function_exists('formatujKlase')) {
    function formatujKlase($klasa) {
        return preg_replace_callback('/^(\d+)([a-zA-Z])([a-zA-Z]?)$/', function($matches) {
            $cyfra = $matches[1]; $litera1 = $matches[2]; $litera2 = $matches[3];
            if ($litera2 === '') return $cyfra . strtolower($litera1);
            return $cyfra . strtoupper($litera1) . strtolower($litera2);
        }, trim((string)$klasa));
    }
}

$dostepne_gry = $pdo->query("SELECT nazwa_gry FROM gry WHERE czy_aktywna = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);

$wszystkie_gry_status = [];
$res_gry = $pdo->query("SELECT nazwa_gry, czy_aktywna FROM gry")->fetchAll();
foreach ($res_gry as $rg) {
    $wszystkie_gry_status[$rg['nazwa_gry']] = (int)$rg['czy_aktywna'];
}

$aktywni = $pdo->query("
    SELECT DISTINCT u.*, g.czy_aktywna
    FROM uczestnicy u
    LEFT JOIN gry g ON u.gra = g.nazwa_gry
    WHERE u.czy_bierze_udzial = 1
      AND u.czy_pomaga = 0
      AND (g.czy_aktywna = 1 OR g.czy_aktywna IS NULL)
    ORDER BY u.id DESC
")->fetchAll();

$wycofani = $pdo->query("
    SELECT DISTINCT u.*, g.czy_aktywna
    FROM uczestnicy u
    LEFT JOIN gry g ON u.gra = g.nazwa_gry
    WHERE u.czy_bierze_udzial = 0
      AND u.czy_pomaga = 0
    ORDER BY u.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Menedżer uczestników</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <script src="skrypt.js"></script>
  <style>
    .gra-wycofana { text-decoration: line-through; opacity: 0.6; }
    .search-container { position: relative; width: 100%; margin-bottom: 6px; margin-top: 10px; }
    .search-container input[type="search"] { width: 100%; padding-right: 45px; box-sizing: border-box; }
    .search-container .lupa { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; color: rgba(255, 235, 215, 0.6); cursor: pointer; }
    .wyniki-info { font-size: 10pt; color: rgba(255, 235, 215, 0.75); text-align: center; margin-bottom: 14px; font-weight: 500; }
    @media print { tr.ukryty-przez-szukanie { display: none !important; } }
  </style>
  <script>
    function drukujTryb(tryb) {
      document.body.classList.remove('print-aktywni-tryb', 'print-wycofani-tryb');
      if (tryb === 'aktywni') {
        document.body.classList.add('print-aktywni-tryb');
      } else if (tryb === 'wycofani') {
        document.body.classList.add('print-wycofani-tryb');
      }
      window.print();
    }

    document.addEventListener('DOMContentLoaded', function() {
      const inputSzukajAktywni = document.getElementById('inputSzukajAktywni');
      const inputSzukajWycofani = document.getElementById('inputSzukajWycofani');

      function obsluzFiltrowanie(input, idTabeli, idInfo) {
        if (!input) return;
        const tabela = document.getElementById(idTabeli);
        const infoDiv = document.getElementById(idInfo);
        const wiersze = tabela.querySelectorAll('tr');
        const lacznaLiczba = Array.from(wiersze).filter(w => !w.querySelector('th')).length;

        input.addEventListener('input', function() {
          const fraza = this.value.toLowerCase().trim();
          let pasujace = 0;

          wiersze.forEach(wiersz => {
            if (wiersz.querySelector('th')) return;
            const tekstWiersza = wiersz.textContent.toLowerCase();
            if (tekstWiersza.includes(fraza) || fraza === '') {
              wiersz.style.display = '';
              wiersz.classList.remove('ukryty-przez-szukanie');
              pasujace++;
            } else {
              wiersz.style.display = 'none';
              wiersz.classList.add('ukryty-przez-szukanie');
            }
          });

          if (fraza !== '') {
            infoDiv.textContent = 'Znaleziono: ' + pasujace + ' z ' + lacznaLiczba;
            infoDiv.style.display = 'block';
          } else {
            infoDiv.style.display = 'none';
          }
        });
      }

      obsluzFiltrowanie(inputSzukajAktywni, 'tabela-aktywnych', 'infoAktywni');
      obsluzFiltrowanie(inputSzukajWycofani, 'tabela-wycofanych', 'infoWycofani');
    });
  </script>
</head>
<body>
  <div class="icons-credit no-print">Icons by Dazzle UI</div>

  <main class="table-wrapper">
    <nav aria-label="Nawigacja i eksport uczestników" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;" class="no-print">
      <p style="margin: 0;"><a href="admin.php"><svg class="ikona-strzalki" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 12H19M5 12L11 6M5 12L11 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Powrót do panelu</a></p>
      <button type="button" class="btn-pdf-all no-print" onclick="drukujTryb('wszyscy')">Eksportuj wszystkich do PDF</button>
    </nav>

    <header>
      <h2>Menedżer uczestników</h2>
    </header>

    <?php if ($czy_glowny_admin && $edytowany_uczestnik): ?>
      <section aria-labelledby="editParticipantHeading" class="no-print" style="background: rgba(255,235,215,0.05); border: 1px solid rgba(255,235,215,0.2); padding: 20px; border-radius: 8px; margin-bottom: 30px;">
        <h3 id="editParticipantHeading" style="margin-top: 0; color: #00bfff;">Edycja uczestnika: <?php echo htmlspecialchars($edytowany_uczestnik['imie'] . ' ' . $edytowany_uczestnik['nazwisko']); ?></h3>
        <form method="POST" action="<?php echo $biezaca_strona; ?>">
          <input type="hidden" name="id" value="<?php echo $edytowany_uczestnik['id']; ?>">
          <div style="margin-bottom: 12px;"><label style="display:block; font-size:9pt; margin-bottom:4px;">Imię:</label><input type="text" name="imie" value="<?php echo htmlspecialchars($edytowany_uczestnik['imie']); ?>" required></div>
          <div style="margin-bottom: 12px;"><label style="display:block; font-size:9pt; margin-bottom:4px;">Nazwisko:</label><input type="text" name="nazwisko" value="<?php echo htmlspecialchars($edytowany_uczestnik['nazwisko']); ?>" required></div>
          <div style="margin-bottom: 12px;"><label style="display:block; font-size:9pt; margin-bottom:4px;">Klasa:</label><input type="text" name="klasa" value="<?php echo htmlspecialchars($edytowany_uczestnik['klasa']); ?>" required></div>
          <div style="margin-bottom: 12px;">
            <label style="display:block; font-size:9pt; margin-bottom:4px;">Gra:</label>
            <select name="gra">
              <?php foreach ($dostepne_gry as $dg): ?>
                <option value="<?php echo htmlspecialchars($dg); ?>" <?php echo ($edytowany_uczestnik['gra'] === $dg) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dg); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="margin-bottom: 12px;"><label style="display:block; font-size:9pt; margin-bottom:4px;">Nazwa drużyny:</label><input type="text" name="nazwa_druzyny" value="<?php echo htmlspecialchars($edytowany_uczestnik['nazwa_druzyny']); ?>"></div>
          <div style="margin-bottom: 15px;">
            <label style="display:inline-flex; align-items:center; gap:8px; font-size:9.5pt; cursor:pointer;">
              <input type="checkbox" name="czy_pomaga" value="1" <?php echo ((int)($edytowany_uczestnik['czy_pomaga'] ?? 0) === 1) ? 'checked' : ''; ?>>
              <span>Pomoc przy organizacji / obsłudze</span>
            </label>
          </div>
          <div style="display: flex; gap: 10px;">
            <button type="submit" name="zapisz_edycje" class="btn" style="flex:1; margin:0;">Zapisz zmiany</button>
            <a href="<?php echo $biezaca_strona; ?>" class="btn" style="flex:1; text-align:center; text-decoration:none; padding:10px; background:rgba(255,0,135,0.2); border-color:rgba(255,0,135,0.4); color:#ff0087;">Anuluj</a>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <section id="sekcja-aktywnych" aria-labelledby="activeParticipantsHeading" style="margin-bottom: 30px;">
      <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
        <h3 id="activeParticipantsHeading" style="margin: 0;">Aktywni uczestnicy (<?php echo count($aktywni); ?>)</h3>
        <button type="button" class="btn-pdf no-print" onclick="drukujTryb('aktywni')">Eksportuj do PDF</button>
      </header>
      <div class="search-container no-print">
        <input type="search" id="inputSzukajAktywni" placeholder="Wpisz imię, nazwisko, klasę, grę lub nazwę drużyny">
        <svg class="lupa" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" onclick="document.getElementById('inputSzukajAktywni').focus();"><path d="M14.9536 14.9458L21 21M17 10C17 13.866 13.866 17 10 17C6.13401 17 3 13.866 3 10C3 6.13401 6.13401 3 10 3C13.866 3 17 6.13401 17 10Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </div>
      <div id="infoAktywni" role="status" aria-live="polite" class="wyniki-info no-print" style="display: none;"></div>
      <div style="width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table id="tabela-aktywnych" style="width: 100%; min-width: 600px;">
          <thead>
            <tr><th>Imię</th><th>Nazwisko</th><th>Klasa</th><th>Gra</th><th>Drużyna</th><th class="no-print">Akcje</th></tr>
          </thead>
          <tbody>
            <?php if (count($aktywni) > 0): ?>
              <?php foreach ($aktywni as $w): 
                  $druzyna_txt = (strpos((string)$w['gra'], '(1v1)') !== false || strtolower((string)$w['nazwa_druzyny']) === 'nie dotyczy') ? '- indywidualnie -' : htmlspecialchars((string)$w['nazwa_druzyny']);
                  $nazwa_gry_db = (string)$w['gra'];
                  $czy_gra_wycofana = isset($wszystkie_gry_status[$nazwa_gry_db]) && $wszystkie_gry_status[$nazwa_gry_db] === 0;
                  $czy_gra_nieistniejaca = !isset($wszystkie_gry_status[$nazwa_gry_db]);
                  if ($czy_gra_nieistniejaca) {
                      $gra_tekst = '<span class="gra-wycofana">gra nieistniejąca w bazie</span>';
                  } elseif ($czy_gra_wycofana) {
                      $gra_tekst = '<span class="gra-wycofana">' . htmlspecialchars($nazwa_gry_db) . '</span>';
                  } else {
                      $gra_tekst = htmlspecialchars($nazwa_gry_db);
                  }
              ?>
                <tr>
                  <td><?php echo htmlspecialchars((string)$w['imie']); ?></td>
                  <td><?php echo htmlspecialchars((string)$w['nazwisko']); ?></td>
                  <td><?php echo htmlspecialchars(formatujKlase($w['klasa'])); ?></td>
                  <td><?php echo $gra_tekst; ?></td>
                  <td><?php echo $druzyna_txt; ?></td>
                  <td class="no-print">
                    <?php if ($czy_glowny_admin): ?>
                      <a href="<?php echo $biezaca_strona; ?>?akcja=edytuj&id=<?php echo $w['id']; ?>" style="color: #00bfff;">Edytuj</a> &nbsp; | &nbsp;
                      <a href="<?php echo $biezaca_strona; ?>?akcja=wycofaj&id=<?php echo $w['id']; ?>" onclick="return confirm('Czy na pewno chcesz wycofać tego uczestnika?');" style="color: #ff0087;">Usuń</a>
                    <?php else: ?>
                      <span style="color: rgba(255,235,215,0.4); font-size: 8.5pt;">Brak uprawnień</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" style="text-align: center; color: rgba(255,235,215,0.6);">Brak aktywnych uczestników.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section id="sekcja-wycofanych" aria-labelledby="withdrawnParticipantsHeading" style="margin-bottom: 25px;">
      <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
        <h3 id="withdrawnParticipantsHeading" style="margin: 0;">Wycofani uczestnicy (<?php echo count($wycofani); ?>)</h3>
        <button type="button" class="btn-pdf no-print" onclick="drukujTryb('wycofani')">Eksportuj do PDF</button>
      </header>
      <div class="search-container no-print">
        <input type="search" id="inputSzukajWycofani" placeholder="Wpisz imię, nazwisko, klasę, grę lub nazwę drużyny">
        <svg class="lupa" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" onclick="document.getElementById('inputSzukajWycofani').focus();"><path d="M14.9536 14.9458L21 21M17 10C17 13.866 13.866 17 10 17C6.13401 17 3 13.866 3 10C3 6.13401 6.13401 3 10 3C13.866 3 17 6.13401 17 10Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </div>
      <div id="infoWycofani" role="status" aria-live="polite" class="wyniki-info no-print" style="display: none;"></div>
      <div style="width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table id="tabela-wycofanych" style="width: 100%; min-width: 600px;">
          <thead>
            <tr><th>Imię</th><th>Nazwisko</th><th>Klasa</th><th>Gra</th><th>Drużyna</th><th class="no-print">Akcje</th></tr>
          </thead>
          <tbody>
            <?php if (count($wycofani) > 0): ?>
              <?php foreach ($wycofani as $w): 
                  $druzyna_txt = (strpos((string)$w['gra'], '(1v1)') !== false || strtolower((string)$w['nazwa_druzyny']) === 'nie dotyczy') ? '- indywidualnie -' : htmlspecialchars((string)$w['nazwa_druzyny']);
                  $nazwa_gry_db = (string)$w['gra'];
                  $czy_gra_wycofana = isset($wszystkie_gry_status[$nazwa_gry_db]) && $wszystkie_gry_status[$nazwa_gry_db] === 0;
                  $czy_gra_nieistniejaca = !isset($wszystkie_gry_status[$nazwa_gry_db]);
                  if ($czy_gra_nieistniejaca) {
                      $gra_tekst = '<span class="gra-wycofana">gra nieistniejąca w bazie</span>';
                  } elseif ($czy_gra_wycofana) {
                      $gra_tekst = '<span class="gra-wycofana">' . htmlspecialchars($nazwa_gry_db) . '</span>';
                  } else {
                      $gra_tekst = htmlspecialchars($nazwa_gry_db);
                  }
              ?>
                <tr>
                  <td><?php echo htmlspecialchars((string)$w['imie']); ?></td>
                  <td><?php echo htmlspecialchars((string)$w['nazwisko']); ?></td>
                  <td><?php echo htmlspecialchars(formatujKlase($w['klasa'])); ?></td>
                  <td><?php echo $gra_tekst; ?></td>
                  <td><?php echo $druzyna_txt; ?></td>
                  <td class="no-print">
                    <?php if ($czy_glowny_admin): ?>
                      <a href="<?php echo $biezaca_strona; ?>?akcja=edytuj&id=<?php echo $w['id']; ?>" style="color: #00bfff;">Edytuj</a> &nbsp; | &nbsp;
                      <a href="<?php echo $biezaca_strona; ?>?akcja=edytuj_i_przywroc&id=<?php echo $w['id']; ?>" style="color: #ff8700;">Edytuj i przywróć</a> &nbsp; | &nbsp;
                      <a href="<?php echo $biezaca_strona; ?>?akcja=przywroc&id=<?php echo $w['id']; ?>" style="color: #00ff87;">Przywróć</a>
                    <?php else: ?>
                      <span style="color: rgba(255,235,215,0.4); font-size: 8.5pt;">Brak uprawnień</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" style="text-align: center; color: rgba(255,235,215,0.6);">Brak wycofanych uczestników.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
