<?php
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.gc_probability', '0');
session_set_cookie_params(28800);

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

if (!isset($_SESSION['zalogowany_admin']) && isset($_GET['redirect'])) {
    $_SESSION['redirect_to'] = $_GET['redirect'];
}

$komunikat_logowania = "";
$komunikat_zgloszenia = "";
$komunikat_edycji = "";
$komunikat_uzupelnienia = "";

if (isset($_GET['wyloguj'])) {
    unset($_SESSION['zalogowany_admin'], $_SESSION['redirect_to']);
    header("Location: admin.php");
    exit;
}

// Sprawdzamy szczegóły aktualnie zalogowanego administratora
$akt_admin = null;
$czy_glowny_admin = false;
if (isset($_SESSION['zalogowany_admin'])) {
    $stmt = $pdo->prepare("SELECT * FROM administratorzy WHERE login = ?");
    $stmt->execute([$_SESSION['zalogowany_admin']]);
    $akt_admin = $stmt->fetch();
    if ($akt_admin) {
        $czy_glowny_admin = ((int)$akt_admin['id'] === 1);
    }
}

// 0. Obsługa zmiany statusu zapisów na grę przez administratora (tylko dla głównego admina: id = 1)
if (isset($_SESSION['zalogowany_admin'], $_GET['zmien_status_gry'])) {
    if ($czy_glowny_admin) {
        $id_gry = (int)$_GET['zmien_status_gry'];
        $stmt_status = $pdo->prepare("SELECT czy_zapisy FROM gry WHERE id = ?");
        $stmt_status->execute([$id_gry]);
        $aktualny = $stmt_status->fetchColumn();

        if ($aktualny !== false) {
            $nowy_status = ((int)$aktualny === 1) ? 0 : 1;
            $stmt_update = $pdo->prepare("UPDATE gry SET czy_zapisy = ? WHERE id = ?");
            $stmt_update->execute([$nowy_status, $id_gry]);
        }
    }
    header("Location: admin.php");
    exit;
}

// 1. Obsługa logowania istniejącego administratora
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja']) && $_POST['akcja'] === 'logowanie') {
    $loginProbny = trim((string)($_POST['log_login'] ?? ''));
    $stmt = $pdo->prepare("SELECT * FROM administratorzy WHERE login = ?");
    $stmt->execute([$loginProbny]);
    $admin = $stmt->fetch();

    if ($admin && password_verify((string)($_POST['log_haslo'] ?? ''), $admin['haslo'])) {
        if (isset($admin['czy_aktywny']) && (int)$admin['czy_aktywny'] === 0) {
            $komunikat_logowania = "Twoje konto jest obecnie nieaktywne!";
        } else {
            $_SESSION['zalogowany_admin'] = $admin['login'];

            if (isset($_SESSION['redirect_to']) && !empty($_SESSION['redirect_to'])) {
                $docelowy_url = basename((string)$_SESSION['redirect_to']);
                unset($_SESSION['redirect_to']);
                header("Location: " . ($docelowy_url !== '' ? $docelowy_url : 'admin.php'));
                exit;
            } else {
                header("Location: admin.php");
                exit;
            }
        }
    } else {
        $komunikat_logowania = "Błędne dane logowania!";
    }
}

// 2. Obsługa obowiązkowego uzupełnienia danych przez istniejącego admina, jeśli ich brakuje
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja']) && $_POST['akcja'] === 'uzupelnij_dane' && isset($akt_admin)) {
    $imie = trim((string)($_POST['uzup_imie'] ?? ''));
    $nazwisko = trim((string)($_POST['uzup_nazwisko'] ?? ''));
    $telefon = trim((string)($_POST['uzup_telefon'] ?? ''));

    if (!empty($imie) && !empty($nazwisko) && !empty($telefon)) {
        $stmt = $pdo->prepare("UPDATE administratorzy SET imie = ?, nazwisko = ?, telefon = ? WHERE id = ?");
        $stmt->execute([$imie, $nazwisko, $telefon, $akt_admin['id']]);
        header("Location: admin.php");
        exit;
    } else {
        $komunikat_uzupelnienia = "Wszystkie pola są wymagane!";
    }
}

// 3. Obsługa wysłania zgłoszenia o dostęp przez nowego użytkownika (admina)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja']) && $_POST['akcja'] === 'zgloszenie') {
    $imie = trim((string)($_POST['zgloszenie_imie'] ?? ''));
    $nazwisko = trim((string)($_POST['zgloszenie_nazwisko'] ?? ''));
    $login = trim((string)($_POST['zgloszenie_login'] ?? ''));
    $haslo = (string)($_POST['zgloszenie_haslo'] ?? '');
    $telefon = trim((string)($_POST['zgloszenie_telefon'] ?? ''));
    $uzasadnienie = trim((string)($_POST['zgloszenie_uzasadnienie'] ?? ''));

    if (!empty($imie) && !empty($nazwisko) && !empty($login) && !empty($haslo) && !empty($telefon) && !empty($uzasadnienie)) {
        $stmt = $pdo->prepare("SELECT id FROM administratorzy WHERE login = ? UNION SELECT id FROM rejestracje_adminow WHERE login = ?");
        $stmt->execute([$login, $login]);
        if ($stmt->fetch()) {
            $komunikat_zgloszenia = "Ten login jest już zajęty lub oczekuje na zatwierdzenie!";
        } else {
            $haslo_hash = password_hash($haslo, PASSWORD_BCRYPT, ['cost' => 12]);

            // Pierwsza osoba w systemie zostaje od razu głównym administratorem (id = 1)
            // i uzyskuje natychmiastowy dostęp do panelu, bez oczekiwania na zatwierdzenie.
            $liczba_adminow = (int)$pdo->query("SELECT COUNT(*) FROM administratorzy")->fetchColumn();
            if ($liczba_adminow === 0) {
                $stmt = $pdo->prepare("INSERT INTO administratorzy (id, login, imie, nazwisko, telefon, haslo, czy_aktywny) VALUES (1, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$login, $imie, $nazwisko, $telefon, $haslo_hash]);
                $_SESSION['zalogowany_admin'] = $login;
                header("Location: admin.php");
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO rejestracje_adminow (imie, nazwisko, login, haslo, telefon, uzasadnienie, czy_zatwierdzone) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$imie, $nazwisko, $login, $haslo_hash, $telefon, $uzasadnienie]);

            $komunikat_zgloszenia = "Zgłoszenie zostało zapisane. Oczekuje na rozpatrzenie przez organizatora.";
        }
    } else {
        $komunikat_zgloszenia = "Wszystkie pola, w tym uzasadnienie, są wymagane!";
    }
}

// 4. Obsługa edycji danych zalogowanego administratora
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja']) && $_POST['akcja'] === 'edycja_admina' && isset($akt_admin)) {
    $nowy_login = trim((string)($_POST['edytuj_login'] ?? ''));
    $nowe_imie = trim((string)($_POST['edytuj_imie'] ?? ''));
    $nowe_nazwisko = trim((string)($_POST['edytuj_nazwisko'] ?? ''));
    $nowy_telefon = trim((string)($_POST['edytuj_telefon'] ?? ''));
    $nowe_haslo = (string)($_POST['edytuj_haslo'] ?? '');

    if (!empty($nowy_login) && !empty($nowe_imie) && !empty($nowe_nazwisko) && !empty($nowy_telefon)) {
        $stmt = $pdo->prepare("SELECT id FROM administratorzy WHERE login = ? AND id != ?");
        $stmt->execute([$nowy_login, $akt_admin['id']]);
        if ($stmt->fetch()) {
            $komunikat_edycji = "Ten login jest już zajęty!";
        } else {
            if (!empty($nowe_haslo)) {
                $haslo_hash = password_hash($nowe_haslo, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare("UPDATE administratorzy SET login = ?, imie = ?, nazwisko = ?, telefon = ?, haslo = ? WHERE id = ?");
                $stmt->execute([$nowy_login, $nowe_imie, $nowe_nazwisko, $nowy_telefon, $haslo_hash, $akt_admin['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE administratorzy SET login = ?, imie = ?, nazwisko = ?, telefon = ? WHERE id = ?");
                $stmt->execute([$nowy_login, $nowe_imie, $nowe_nazwisko, $nowy_telefon, $akt_admin['id']]);
            }
            $_SESSION['zalogowany_admin'] = $nowy_login;
            header("Location: admin.php");
            exit;
        }
    } else {
        $komunikat_edycji = "Wszystkie pola w edycji są wymagane!";
    }
}

// 5. Obsługa akceptacji lub odrzucenia zgłoszenia ADMINISTRATORA (tylko dla głównego admina: id = 1)
if (isset($_SESSION['zalogowany_admin'], $_GET['decyzja'], $_GET['id'])) {
    if ($czy_glowny_admin) {
        $id_zgloszenia = (int)$_GET['id'];
        if ($_GET['decyzja'] === 'zatwierdz') {
            $stmt = $pdo->prepare("SELECT * FROM rejestracje_adminow WHERE id = ?");
            $stmt->execute([$id_zgloszenia]);
            $zgl = $stmt->fetch();
            if ($zgl) {
                $ins = $pdo->prepare("INSERT INTO administratorzy (login, imie, nazwisko, telefon, haslo, czy_aktywny) VALUES (?, ?, ?, ?, ?, 1)");
                $ins->execute([$zgl['login'], $zgl['imie'], $zgl['nazwisko'], $zgl['telefon'], $zgl['haslo']]);

                $upd = $pdo->prepare("UPDATE rejestracje_adminow SET czy_zatwierdzone = 1 WHERE id = ?");
                $upd->execute([$id_zgloszenia]);
            }
            header("Location: admin.php");
            exit;
        } elseif ($_GET['decyzja'] === 'odrzuc') {
            $pdo->prepare("DELETE FROM rejestracje_adminow WHERE id = ?")->execute([$id_zgloszenia]);
            header("Location: admin.php");
            exit;
        }
    } else {
        header("Location: admin.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Panel Administratora</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    .box { width: 100%; max-width: 600px; background: rgba(0, 20, 40, 0.6); padding: 25px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.2); text-align: center; }

    input[type="text"], input[type="password"], input[type="tel"], textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 10px;
      box-sizing: border-box;
      background: rgba(255, 235, 215, 0.05);
      border: 1px solid rgba(255, 235, 215, 0.2);
      color: #ffebd7;
      border-radius: 4px;
      font-size: 10pt;
      font-family: inherit;
    }
    textarea { resize: none; overflow-y: auto; min-height: 80px; }
    input[type="text"]:focus, input[type="password"]:focus, input[type="tel"]:focus, textarea:focus {
      outline: none;
      border-color: rgba(255, 135, 0, 0.6);
    }

    .btn-tester {
      text-align: center; display: block; text-decoration: none;
      background: rgba(0, 135, 255, 0.2); border-color: rgba(0, 135, 255, 0.4); color: #0087ff;
    }
    .btn-tester:hover { background: #0087ff; color: rgb(0, 20, 40); }

    .admin-gry-wrapper, .admin-zgloszenia-wrapper { width: 100%; overflow: auto; margin-top: 5px; }
    .admin-gry-table, .admin-zgloszenia-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; white-space: nowrap; }
    .admin-gry-table th, .admin-gry-table td,
    .admin-zgloszenia-table th, .admin-zgloszenia-table td {
      padding: 8px 10px; border: 1px solid rgba(255, 235, 215, 0.15); text-align: center;
    }
    .admin-gry-table th, .admin-zgloszenia-table th { background: rgba(0, 135, 255, 0.15); color: var(--accent-blue, #0087ff); }

    #wyslij_zgloszenie { background: rgba(0, 135, 255, 0.15); border-color: rgba(0, 135, 255, 0.4); color: #0087ff; margin-top: 5px; }
    #wyslij_zgloszenie:hover, #wyslij_zgloszenie:active { background: rgb(0, 135, 255); border-color: rgb(0, 135, 255); color: rgb(0, 20, 40); }
  </style>
  <script src="skrypt.js"></script>
</head>
<body>
  <div class="icons-credit">Icons by Dazzle UI</div>
  <main class="box">
    <header>
      <img src="tgk_logo.svg" alt="Logo" width="300" style="margin-bottom: 10px;">
    </header>

    <?php if (isset($_SESSION['zalogowany_admin']) && $akt_admin): ?>

      <?php if (empty($akt_admin['imie']) || empty($akt_admin['nazwisko']) || empty($akt_admin['telefon'])): ?>
        <section>
          <h2>Uzupełnij swoje dane</h2>
          <p style="color: #ff8700; font-weight: 600; font-size: 9.5pt; margin-bottom: 15px; line-height: 1.4;">
            Twoje konto wymaga uzupełnienia imienia, nazwiska oraz numeru telefonu przed uzyskaniem dostępu do panelu.
          </p>

          <?php if (!empty($komunikat_uzupelnienia)): ?>
            <p style="color: #ff0087; font-weight: 800; margin-bottom: 10px;"><?php echo htmlspecialchars($komunikat_uzupelnienia); ?></p>
          <?php endif; ?>

          <form action="admin.php" method="post">
            <input type="hidden" name="akcja" value="uzupelnij_dane">
            <input type="text" name="uzup_imie" placeholder="Imię" required>
            <input type="text" name="uzup_nazwisko" placeholder="Nazwisko" required>
            <input type="tel" name="uzup_telefon" placeholder="Numer telefonu" required>
            <button type="submit" class="btn">Zapisz i kontynuuj</button>
          </form>
          <p style="margin-top: 20px;"><a href="admin.php?wyloguj=1" style="color: #ff0087;">Wyloguj się</a></p>
        </section>

      <?php else: ?>
        <section>
          <h2>Panel Administratora</h2>
          <p>Zalogowany: <strong><?php echo htmlspecialchars($akt_admin['imie'] . ' ' . $akt_admin['nazwisko']); ?></strong> (<?php echo htmlspecialchars($akt_admin['login']); ?>)&nbsp; | &nbsp;<a href="admin.php?wyloguj=1">Wyloguj się</a></p>

          <nav aria-label="Nawigacja panelu administratora" style="display: flex; flex-direction: column; gap: 10px; margin-top: 20px;">
            <a href="uczestnicy.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Menedżer uczestników</a>
            <a href="gry.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Menedżer gier</a>
            <a href="szukaj.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Wyszukiwarka uczestników</a>
            <a href="demo.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Podgląd formularza</a>
            <a href="test.php" class="btn btn-tester">Tester połączenia z bazą</a>
            <?php if ($czy_glowny_admin): ?>
              <a href="lista_obecnosci.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator listy obecności</a>
              <a href="generator_arkusza_turnieju.php" class="btn">Generator arkusza turniejowego</a>
              <a href="generator_kart_sedziego.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator kart dla sędziego</a>
              <a href="dyplomy_druzyny.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator dyplomów - pojedynek drużyn (podium)</a>
              <a href="dyplomy_druzyny_poza_podium.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator dyplomów - pojedynek drużyn (poza podium)</a>
              <a href="dyplomy_indywidualni.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator dyplomów - pojedynek indywidualny (podium)</a>
              <a href="dyplomy_indywidualni_poza_podium.php" class="btn" style="text-align: center; display: block; text-decoration: none;">Generator dyplomów - pojedynek indywidualny (poza podium)</a>
            <?php endif; ?>
          </nav>
        </section>

        <!-- Sekcja zarządzania statusami zapisów na aktywne gry -->
        <section style="margin-top: 25px; background: rgba(255, 235, 215, 0.03); padding: 15px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.1); text-align: left;">
          <h3 style="font-size: 11pt; margin-bottom: 10px; text-align: center;">Zarządzanie zapisami na gry</h3>
          <?php
            $wszystkie_gry = $pdo->query("SELECT * FROM gry WHERE czy_aktywna = 1 ORDER BY id ASC")->fetchAll();
          ?>
          <div class="admin-gry-wrapper">
            <table class="admin-gry-table">
              <thead>
                <tr>
                  <th>Nazwa Gry</th>
                  <th>Status zapisów</th>
                  <th>Akcja</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($wszystkie_gry as $wg):
                    $id_g = (int)$wg['id'];
                    $nazwa_g = htmlspecialchars($wg['nazwa_gry']);
                    $czy_zapisy = isset($wg['czy_zapisy']) ? (int)$wg['czy_zapisy'] : 1;
                ?>
                <tr>
                  <td style="text-align: left; font-weight: bold;"><?php echo $nazwa_g; ?></td>
                  <td>
                    <?php if ($czy_zapisy === 1): ?>
                      <span style="color: #00ff87;">Otwarte</span>
                    <?php else: ?>
                      <span style="color: #ff0087;">Zamknięte</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($czy_glowny_admin): ?>
                      <a href="admin.php?zmien_status_gry=<?php echo $id_g; ?>" style="color: #00bfff;">Zmień status</a>
                    <?php else: ?>
                      <span style="color: rgba(255,235,215,0.4);">Tylko główny admin</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <?php if ($czy_glowny_admin): ?>
          <?php
            $zgl_adminow = $pdo->query("SELECT * FROM rejestracje_adminow WHERE czy_zatwierdzone = 0 ORDER BY id DESC")->fetchAll();
          ?>

          <?php if (count($zgl_adminow) > 0): ?>
            <!-- Zgłoszenia administratorów -->
            <section style="margin-top: 25px; background: rgba(255, 235, 215, 0.03); padding: 15px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.1); text-align: left;">
              <h3 style="font-size: 11pt; margin-bottom: 10px; text-align: center;">Zgłoszenia administratorów</h3>
              <div class="admin-zgloszenia-wrapper">
                <table class="admin-zgloszenia-table">
                  <thead>
                    <tr>
                      <th>Osoba</th>
                      <th>Login</th>
                      <th>Tel.</th>
                      <th>Uzasadnienie</th>
                      <th>Akcje</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($zgl_adminow as $za): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($za['imie'] . ' ' . $za['nazwisko']); ?></td>
                        <td><?php echo htmlspecialchars($za['login']); ?></td>
                        <td><?php echo htmlspecialchars($za['telefon']); ?></td>
                        <td><?php echo htmlspecialchars($za['uzasadnienie']); ?></td>
                        <td>
                          <a href="admin.php?decyzja=zatwierdz&id=<?php echo (int)$za['id']; ?>" style="color: #00ff87;">Zatwierdź</a> |
                          <a href="admin.php?decyzja=odrzuc&id=<?php echo (int)$za['id']; ?>" style="color: #ff0087;">Odrzuć</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </section>
          <?php endif; ?>
        <?php endif; ?>

        <!-- Edycja własnego konta -->
        <section style="margin-top: 25px; background: rgba(255, 235, 215, 0.03); padding: 15px; border-radius: 8px; border: 1px solid rgba(255, 235, 215, 0.1); text-align: left;">
          <h3 style="font-size: 11pt; margin-bottom: 10px; text-align: center;">Edycja moich danych</h3>
          <?php if (!empty($komunikat_edycji)): ?>
            <p style="color: #ff0087; font-weight: 700; text-align: center;"><?php echo htmlspecialchars($komunikat_edycji); ?></p>
          <?php endif; ?>
          <form action="admin.php" method="post">
            <input type="hidden" name="akcja" value="edycja_admina">
            <input type="text" name="edytuj_login" value="<?php echo htmlspecialchars($akt_admin['login']); ?>" placeholder="Login" required>
            <input type="text" name="edytuj_imie" value="<?php echo htmlspecialchars($akt_admin['imie']); ?>" placeholder="Imię" required>
            <input type="text" name="edytuj_nazwisko" value="<?php echo htmlspecialchars($akt_admin['nazwisko']); ?>" placeholder="Nazwisko" required>
            <input type="tel" name="edytuj_telefon" value="<?php echo htmlspecialchars($akt_admin['telefon']); ?>" placeholder="Numer telefonu" required>
            <div class="password-container">
              <input type="password" name="edytuj_haslo" placeholder="Hasło (zostaw puste, jeśli bez zmian)">
              <svg class="toggle-password" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.99902 3L20.999 21M9.8433 9.91364C9.32066 10.4536 8.99902 11.1892 8.99902 12C8.99902 13.6569 10.3422 15 11.999 15C12.8215 15 13.5667 14.669 14.1086 14.133M6.49902 6.64715C4.59972 7.90034 3.15305 9.78394 2.45703 12C3.73128 16.0571 7.52159 19 11.9992 19C13.9881 19 15.8414 18.4194 17.3988 17.4184M10.999 5.04939C11.328 5.01673 11.6617 5 11.9992 5C16.4769 5 20.2672 7.94291 21.5414 12C21.2607 12.894 20.8577 13.7338 20.3522 14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <button type="submit" class="btn">Zapisz dane konta</button>
          </form>
        </section>

      <?php endif; ?>

    <?php else: ?>

      <?php
        $brak_adminow = ((int)$pdo->query("SELECT COUNT(*) FROM administratorzy")->fetchColumn() === 0);
      ?>

      <?php if ($brak_adminow): ?>
        <section class="hint-pierwsze-uruchomienie">
          <h3>Pierwsze uruchomienie systemu</h3>
          <p>
            Nie ma jeszcze żadnego administratora. Wypełnij formularz „Zgłoszenie o dostęp” poniżej
            (wpisz login, hasło oraz pozostałe dane), a otrzymasz od razu pełny dostęp do panelu
            jako główny administrator.
          </p>
        </section>
      <?php endif; ?>

      <section>
        <h2>Logowanie administratora</h2>
        <?php if (!empty($komunikat_logowania)): ?>
          <p style="color: #ff0087; font-weight: 800; margin-bottom: 10px;"><?php echo htmlspecialchars($komunikat_logowania); ?></p>
        <?php endif; ?>
        <form action="admin.php" method="post">
          <input type="hidden" name="akcja" value="logowanie">
          <input type="text" name="log_login" placeholder="Login" required>
          <div class="password-container">
            <input type="password" name="log_haslo" placeholder="Hasło" required>
            <svg class="toggle-password" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.99902 3L20.999 21M9.8433 9.91364C9.32066 10.4536 8.99902 11.1892 8.99902 12C8.99902 13.6569 10.3422 15 11.999 15C12.8215 15 13.5667 14.669 14.1086 14.133M6.49902 6.64715C4.59972 7.90034 3.15305 9.78394 2.45703 12C3.73128 16.0571 7.52159 19 11.9992 19C13.9881 19 15.8414 18.4194 17.3988 17.4184M10.999 5.04939C11.328 5.01673 11.6617 5 11.9992 5C16.4769 5 20.2672 7.94291 21.5414 12C21.2607 12.894 20.8577 13.7338 20.3522 14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <p style="margin-bottom: 10px;"><a href="reset.php">Nie pamiętasz hasła?</a></p>
          <button type="submit" class="btn">Zaloguj się</button>
        </form>
      </section>

      <hr style="border: 0; border-top: 1px solid rgba(255,235,215,0.15); margin: 25px 0;">

      <section>
        <h3>Zgłoszenie o dostęp</h3>
        <?php if (!empty($komunikat_zgloszenia)): ?>
          <p style="color: #00bfff; font-weight: 700; margin-bottom: 10px;"><?php echo htmlspecialchars($komunikat_zgloszenia); ?></p>
        <?php endif; ?>
        <form action="admin.php" method="post">
          <input type="hidden" name="akcja" value="zgloszenie">
          <input type="text" name="zgloszenie_imie" placeholder="Imię" required>
          <input type="text" name="zgloszenie_nazwisko" placeholder="Nazwisko" required>
          <input type="text" name="zgloszenie_login" placeholder="Proponowany login" required>
          <div class="password-container">
            <input type="password" name="zgloszenie_haslo" placeholder="Hasło" required>
            <svg class="toggle-password" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.99902 3L20.999 21M9.8433 9.91364C9.32066 10.4536 8.99902 11.1892 8.99902 12C8.99902 13.6569 10.3422 15 11.999 15C12.8215 15 13.5667 14.669 14.1086 14.133M6.49902 6.64715C4.59972 7.90034 3.15305 9.78394 2.45703 12C3.73128 16.0571 7.52159 19 11.9992 19C13.9881 19 15.8414 18.4194 17.3988 17.4184M10.999 5.04939C11.328 5.01673 11.6617 5 11.9992 5C16.4769 5 20.2672 7.94291 21.5414 12C21.2607 12.894 20.8577 13.7338 20.3522 14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <input type="tel" name="zgloszenie_telefon" placeholder="Numer telefonu" required>
          <textarea name="zgloszenie_uzasadnienie" placeholder="Uzasadnienie prośby o dostęp" required></textarea>
          <button type="submit" id="wyslij_zgloszenie" class="btn">Wyślij zgłoszenie</button>
        </form>
      </section>

    <?php endif; ?>
  </main>
</body>
</html>
