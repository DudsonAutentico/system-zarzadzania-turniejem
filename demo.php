<?php
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.gc_probability', '0');
session_set_cookie_params(28800);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php'; // Pobieramy gotowy obiekt $pdo wyłącznie do odczytu listy gier

$lista_gier = [];
try {
    $gry_wyniki = $pdo->query("SELECT * FROM gry WHERE czy_aktywna = 1 ORDER BY id ASC");
    $lista_gier = $gry_wyniki->fetchAll();
} catch (Throwable $e) {
    $lista_gier = [];
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formularz zgłoszeniowy — Podgląd (Demo)</title>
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
    .demo-banner {
      background: rgba(0, 135, 255, 0.14);
      border: 1px solid rgba(0, 135, 255, 0.45);
      color: rgb(255, 235, 215);
      padding: 10px 14px;
      border-radius: 6px;
      font-size: 9.5pt;
      font-weight: 600;
      margin: 12px 0;
    }
    form { width: 100%; max-width: 400px; background: rgba(0, 20, 40, 0.6); padding: 25px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.2); }
    fieldset { border: none; padding: 0; margin-bottom: 15px; }
    legend { font-size: 14pt; margin-bottom: 10px; }
    p { margin: 0 0 10px 0; }

    .demo-locked {
      opacity: 0.78;
    }
    .demo-locked input,
    .demo-locked button {
      cursor: not-allowed;
      pointer-events: none;
    }

    /* Styl dla zablokowanych pozycji (zakończone zapisy) */
    .gra-zablokowana-label {
      opacity: 0.6;
      cursor: not-allowed;
      pointer-events: none;
    }
  </style>
</head>
<body>
  <header>
    <a href="admin.php" class="btn-admin">Admin</a>
    <img src="tgk_logo.svg" alt="Logo" width="360">
      <div class="demo-banner" role="status">Tryb podglądu — formularz jest nieaktywny i nie zapisuje danych.</div>
    <h1>Wyślij zgłoszenie</h1>
    <p style="color: rgba(255, 235, 215, 0.4);">UWAGA! Można wysłać zgłoszenie tylko do jednej gry.</p>
  </header>
  <main>
    <form action="#" method="post" id="formularz" class="demo-locked" onsubmit="return false;">
      <fieldset disabled>
        <fieldset>
          <legend>Dane</legend>
          <p><input type="text" name="imie" placeholder="Imię" tabindex="-1"></p>
          <p><input type="text" name="nazwisko" placeholder="Nazwisko" tabindex="-1"></p>
          <p><input type="text" name="klasa" placeholder="Klasa" tabindex="-1"></p>
        </fieldset>

        <fieldset>
          <legend>Gra</legend>
          <?php foreach ($lista_gier as $g): 
              $nazwa = $g['nazwa_gry'];
              $czy_zapisy = isset($g['czy_zapisy']) ? (int)$g['czy_zapisy'] : 1;
              $zapisy_zamkniete = ($czy_zapisy === 0);
              $klasa_label = $zapisy_zamkniete ? 'gra-zablokowana-label' : '';
              $dopisek = $zapisy_zamkniete ? ' - zapisy zakończone' : '';
          ?>
            <label style="display: block; margin-bottom: 6px;" class="<?php echo $klasa_label; ?>">
              <input type="radio" name="gra" value="<?php echo htmlspecialchars($nazwa); ?>" tabindex="-1" disabled>
              &nbsp;<span><?php echo htmlspecialchars($nazwa . $dopisek); ?></span>
            </label>
          <?php endforeach; ?>

          <!-- Pole drużyny domyślnie ukryte -->
          <p id="p_druzyna" style="display: none; margin-top: 10px;">
            <input type="text" name="nazwa_druzyny" id="nazwa_druzyny" placeholder="Nazwa drużyny" tabindex="-1">
          </p>
        </fieldset>

        <button type="submit" class="btn" tabindex="-1">Wyślij</button>
        <button type="reset" style="margin-top: 10px;" class="btn" tabindex="-1">Wyczyść</button>
      </fieldset>
    </form>
  </main>
</body>
</html>