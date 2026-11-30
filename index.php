<?php
session_start();
require_once __DIR__ . '/db.php'; // Pobieramy gotowy obiekt $pdo z pliku konfiguracyjnego

$komunikat = "";
$status_sukces = false;

// Pobieramy gry, które biorą udział w turnieju (czy_aktywna = 1)
$gry_wyniki = $pdo->query("SELECT * FROM gry WHERE czy_aktywna = 1 ORDER BY id ASC");
$lista_gier = $gry_wyniki->fetchAll();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $imie = trim($_POST['imie'] ?? '');
    $nazwisko = trim($_POST['nazwisko'] ?? '');
    $klasa = trim($_POST['klasa'] ?? '');
    $gra = trim($_POST['gra'] ?? '');
    $nazwa_druzyny_input = trim($_POST['nazwa_druzyny'] ?? '');

    // Sprawdzamy status gry oraz czy zapisy są otwarte w bazie (czy_zapisy = 1)
    $stmt_sprawdz_gre = $pdo->prepare("SELECT czy_aktywna, czy_zapisy FROM gry WHERE nazwa_gry = ?");
    $stmt_sprawdz_gre->execute([$gra]);
    $dane_gry = $stmt_sprawdz_gre->fetch();

    $status_gry = $dane_gry['czy_aktywna'] ?? 0;
    $status_zapisow = $dane_gry['czy_zapisy'] ?? 1;

    // Zabezpieczenie: odrzucamy zgłoszenie, jeśli gra nie istnieje, nie jest aktywna lub zapisy są zamknięte
    if ($dane_gry === false || (int)$status_gry === 0 || (int)$status_zapisow === 0) {
        $komunikat = "Wybrana gra jest niedostępna lub zapisy zostały zakończone.";
        $dane_kompletne = false;
    } else {
        $czy_druzynowa = (strpos($gra, '(1v1)') === false && !empty($gra));
        $dane_kompletne = (!empty($imie) && !empty($nazwisko) && !empty($klasa) && !empty($gra));

        if ($czy_druzynowa) {
            if (empty($nazwa_druzyny_input)) {
                $dane_kompletne = false;
                $nazwa_druzyny = "nie dotyczy";
            } else {
                $nazwa_druzyny = $nazwa_druzyny_input;
            }
        } else {
            $nazwa_druzyny = "nie dotyczy";
        }
    }

    if ($dane_kompletne) {
        $stmt = $pdo->prepare("INSERT INTO uczestnicy (imie, nazwisko, klasa, gra, nazwa_druzyny, czy_bierze_udzial) VALUES (?, ?, ?, ?, ?, 1)");
        if ($stmt->execute([$imie, $nazwisko, $klasa, $gra, $nazwa_druzyny])) {
            $komunikat = "Zgłoszenie zostało wysłane.";
            $status_sukces = true;
        } else {
            $komunikat = "Zgłoszenie nie zostało wysłane.";
        }
    } else {
        if (empty($komunikat)) {
            $komunikat = "Zgłoszenie nie zostało wysłane.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formularz zgłoszeniowy</title>
  <link rel="stylesheet" href="styl.css">
    <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    header { text-align: center; margin-bottom: 20px; position: relative; width: 100%; max-width: 400px; }
    .btn-admin { 
      position: absolute; 
      top: 0; 
      right: 0; 
      background: rgba(255, 135, 0, 0.2); 
      border: 1px solid rgba(255, 135, 0, 0.4); 
      color: #ff8700; 
      padding: 8px 14px; 
      border-radius: 6px; 
      font-size: 12pt; 
      font-weight: 700; 
      text-transform: uppercase; 
      text-decoration: none !important; 
    }
    .btn-admin:hover, .btn-admin:active { background: rgb(255, 135, 0); color: rgb(0, 20, 40); }
    form { width: 100%; max-width: 400px; background: rgba(0, 20, 40, 0.6); padding: 25px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.2); }
    fieldset { border: none; padding: 0; margin-bottom: 15px; }
    legend { font-size: 14pt; margin-bottom: 10px; }
    p { margin: 0 0 10px 0; }
    
    /* Styl dla zablokowanych pozycji (zakończone zapisy) */
    .gra-zablokowana-label {
      opacity: 0.6;
      cursor: not-allowed;
      pointer-events: none;
    }
  </style>
  <script>
    function sprawdzGreFormularz(nazwaGry) {
      const kontenerDruzyny = document.getElementById('p_druzyna');
      const inputDruzyna = document.getElementById('nazwa_druzyny');
      if (!kontenerDruzyny || !inputDruzyna) return;
      
      if (nazwaGry.includes('(1v1)')) {
        kontenerDruzyny.style.display = 'none';
        inputDruzyna.value = 'Nie dotyczy';
      } else {
        kontenerDruzyny.style.display = 'block';
        if (inputDruzyna.value === 'Nie dotyczy' || inputDruzyna.value === 'nie dotyczy') {
          inputDruzyna.value = '';
        }
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      const formularz = document.getElementById('formularz');
      const kontenerDruzyny = document.getElementById('p_druzyna');
      const inputDruzyna = document.getElementById('nazwa_druzyny');

      if (formularz && kontenerDruzyny && inputDruzyna) {
        formularz.addEventListener('reset', function() {
          setTimeout(function() {
            kontenerDruzyny.style.display = 'none';
            inputDruzyna.value = '';
          }, 10); 
        });
      }
    });
  </script>
</head>
<body>
  <header>
    <a href="admin.php" class="btn-admin">Admin</a>
    <img src="tgk_logo.svg" alt="Logo" width="360">
    <h1>Wyślij zgłoszenie</h1>
      <p style="color: rgba(255, 235, 215, 0.4);">UWAGA! Można wysłać zgłoszenie tylko do jednej gry.</p>
    <?php if (!empty($komunikat)): ?>
      <p style="color: <?php echo $status_sukces ? '#00ff87' : '#ff0087'; ?>; font-weight: 800;"><?php echo htmlspecialchars($komunikat); ?></p>
    <?php endif; ?>
  </header>
<main>
  <form action="" method="post" id="formularz">
    <fieldset>
      <legend>Dane</legend>
      <p><input type="text" name="imie" placeholder="Imię" required></p>
      <p><input type="text" name="nazwisko" placeholder="Nazwisko" required></p>
      <p><input type="text" name="klasa" placeholder="Klasa" required></p>
    </fieldset>

    <fieldset>
      <legend>Gra</legend>
      <?php foreach ($lista_gier as $g): 
          $nazwa = $g['nazwa_gry'];
          $czy_zapisy = isset($g['czy_zapisy']) ? (int)$g['czy_zapisy'] : 1;
          
          $zapisy_zamkniete = ($czy_zapisy === 0);
          
          $klasa_label = $zapisy_zamkniete ? 'gra-zablokowana-label' : '';
          $disabled_attr = $zapisy_zamkniete ? 'disabled' : '';
          $dopisek = $zapisy_zamkniete ? ' - zapisy zakończone' : '';
      ?>
        <label style="display: block; margin-bottom: 6px;" class="<?php echo $klasa_label; ?>">
          <input type="radio" name="gra" value="<?php echo htmlspecialchars($nazwa); ?>" onclick="sprawdzGreFormularz('<?php echo htmlspecialchars($nazwa, ENT_QUOTES); ?>')" required <?php echo $disabled_attr; ?>>
          &nbsp;<span><?php echo htmlspecialchars($nazwa . $dopisek); ?></span>
        </label>
      <?php endforeach; ?>

      <!-- Pole drużyny domyślnie ukryte -->
      <p id="p_druzyna" style="display: none; margin-top: 10px;">
        <input type="text" name="nazwa_druzyny" id="nazwa_druzyny" placeholder="Nazwa drużyny">
      </p>
    </fieldset>

    <button type="submit" class="btn">Wyślij</button>
      <button type="reset" style="margin-top: 10px;" class="btn">Wyczyść</button>
  </form>
    </main>
    <footer>
        <p style="color: rgba(255, 235, 215, 0.4); padding-top: 25px;">&copy;Adam Dudek</p>
    </footer>
  <script src="skrypt.js"></script>
</body>
</html>
