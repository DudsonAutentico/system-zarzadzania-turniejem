<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$moj_login = "DudsonAutentico";
$komunikat = "";
$sukces = false;

// 1. Sprawdzamy parametr GET, a jeśli go nie ma - badamy nagłówek HTTP_REFERER
$powrot = $_GET['powrot'] ?? '';
if (empty($powrot) && isset($_SERVER['HTTP_REFERER'])) {
    if (str_contains($_SERVER['HTTP_REFERER'], 'admin.php')) {
        $powrot = 'admin';
    } else {
        $powrot = 'sedzia';
    }
}
if (empty($powrot)) {
    $powrot = 'sedzia'; // domyślne zabezpieczenie
}

$plik_powrotu = ($powrot === 'admin') ? 'admin.php' : 'sedzia.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja']) && $_POST['akcja'] === 'zglos_reset') {
    $login = trim($_POST['login'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $typ = $_POST['typ'] ?? 'sedzia'; // 'sedzia' lub 'admin'

    if (!in_array($typ, ['sedzia', 'admin'], true)) {
        $typ = 'sedzia';
    }

    if ($login !== '' && $telefon !== '') {
        try {
            // Opcjonalny zapis zgłoszenia do lokalnego pliku logu, jeśli chcesz mieć podgląd na serwerze
            $wpis = sprintf(
                "[%s] Typ: %s | Login: %s | Tel: %s | Dla: %s\n",
                date('Y-m-d H:i:s'),
                $typ,
                $login,
                $telefon,
                $moj_login
            );
            @file_put_contents(__DIR__ . '/zgloszenia_reset.log', $wpis, FILE_APPEND | LOCK_EX);

            $sukces = true;
        } catch (Throwable $e) {
            $komunikat = "Nie udało się zapisać zgłoszenia.";
        }
    } else {
        $komunikat = "Wszystkie pola są wymagane!";
    }
}
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Resetowanie hasła</title>
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    :root {
      --card-bg: rgba(0, 20, 40, 0.9);
      --card-border: rgba(255, 235, 215, 0.15);
      --text-color: rgb(255, 235, 215);
      --accent-orange: #ff8700;
      --accent-green: #00ff87;
      --accent-blue: #0087ff;
      --accent-pink: #ff0087;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      color: var(--text-color);
      min-height: 100vh;
      padding: 25px;
      display: flex;
      flex-direction: column;
      align-items: center;
      font-family: inherit;
    }
    .box {
      width: 100%;
      max-width: 500px;
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.4);
      text-align: center;
      margin-top: 20px;
      margin-bottom: 20px;
    }
    input[type="text"], input[type="tel"], select {
      width: 100%;
      padding: 10px;
      margin-bottom: 12px;
      background: rgba(255, 235, 215, 0.05);
      border: 1px solid rgba(255, 235, 215, 0.2);
      color: var(--text-color);
      border-radius: 6px;
      font-size: 10pt;
      outline: none;
    }
    input:focus, select:focus { border-color: var(--accent-orange); }
    .btn {
      background: rgba(255, 135, 0, 0.15);
      border: 1px solid var(--accent-orange);
      color: var(--accent-orange);
      padding: 10px 20px;
      border-radius: 6px;
      font-size: 9.5pt;
      font-weight: 800;
      text-transform: uppercase;
      cursor: pointer;
      width: 100%;
      transition: all 0.2s;
    }
    .btn:hover { background: var(--accent-orange); color: rgb(0, 20, 40); }
    a { color: var(--accent-orange); text-decoration: none; font-weight: 600; }
  </style>
</head>
<body>
  <main>
    <section class="box" aria-labelledby="resetHeading">
      <header>
        <h2 id="resetHeading" style="color: var(--accent-orange); margin-bottom: 5px; text-transform: uppercase; font-size: 1.4rem;">Odzyskiwanie hasła</h2>
      </header>

      <?php if ($sukces): ?>
        <p role="status" style="color: var(--accent-green); font-weight: bold; line-height: 1.5; margin: 20px 0; font-size: 10pt;">
          Twoja prośba została wysłana. Administrator odezwie się tak szybko, jak to możliwe.
        </p>
        <nav aria-label="Powrót po wysłaniu prośby">
          <a href="<?php echo htmlspecialchars($plik_powrotu); ?>" class="btn" style="display: block; text-decoration: none; box-sizing: border-box; line-height: normal;">Powrót do logowania</a>
        </nav>
      <?php else: ?>
        <p style="font-size: 9pt; color: rgba(255,235,215,0.7); margin-bottom: 20px; line-height: 1.4;">
          Podaj swój login oraz numer telefonu, aby organizator mógł zresetować Twoje hasło.
        </p>

        <?php if (!empty($komunikat)): ?>
          <p role="alert" style="color: var(--accent-pink); font-weight: bold; font-size: 9pt; margin-bottom: 15px;"><?php echo htmlspecialchars($komunikat); ?></p>
        <?php endif; ?>

        <form action="reset.php?powrot=<?php echo htmlspecialchars($powrot); ?>" method="post">
          <input type="hidden" name="akcja" value="zglos_reset">
          <select name="typ">
            <option value="sedzia" <?php echo ($powrot === 'sedzia') ? 'selected' : ''; ?>>Sędzia</option>
            <option value="admin" <?php echo ($powrot === 'admin') ? 'selected' : ''; ?>>Administrator</option>
          </select>
          <input type="text" name="login" placeholder="Twój login" required>
          <input type="tel" name="telefon" placeholder="Twój numer telefonu" required>
          <button type="submit" class="btn" style="margin-top: 5px;">Wyślij prośbę</button>
        </form>

        <nav aria-label="Powrót do logowania" style="margin-top: 20px; font-size: 9pt;">
          <p><a href="<?php echo htmlspecialchars($plik_powrotu); ?>" style="color: #0087ff;">Powrót do logowania</a></p>
        </nav>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>