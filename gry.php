<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db.php'; // Pobieramy gotowy obiekt $pdo (lub $link) z pliku konfiguracyjnego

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

$komunikat = "";

// Obsługa akcji (soft delete, przywrócenie) - tylko dla głównego admina (id = 1)
if ($czy_glowny_admin && isset($_GET['akcja']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $akcja = $_GET['akcja'];

    if ($akcja === 'usun') {
        // Soft delete: ustawienie czy_aktywna na 0 zamiast fizycznego DELETE
        $stmt = $pdo->prepare("UPDATE gry SET czy_aktywna = 0 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: gry.php"); exit;
    }
    elseif ($akcja === 'przywroc') {
        // Przywrócenie gry (soft delete -> active)
        $stmt = $pdo->prepare("UPDATE gry SET czy_aktywna = 1 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: gry.php"); exit;
    }
}

// Obsługa dodawania nowej gry (z wymuszeniem X = Y) - tylko dla głównego admina (id = 1)
if ($czy_glowny_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja_formularza']) && $_POST['akcja_formularza'] === 'dodaj_gre') {
    $tytul = trim($_POST['nazwa_gry']);
    $p1 = (int)($_POST['p_1'] ?? 1);
    $p2 = $p1; // Wymuszenie X = Y
    $nazwa_gry = $tytul . " (" . $p1 . "v" . $p2 . ")";
    
    if (preg_match('/\(\d+v\d+\)/i', $nazwa_gry)) {
        $stmt = $pdo->prepare("INSERT INTO gry (nazwa_gry, czy_aktywna) VALUES (?, 1)");
        $stmt->execute([$nazwa_gry]);
        header("Location: gry.php"); exit;
    } else {
        $komunikat = "Nieprawidłowy format dopisku!";
    }
}

// Obsługa edycji gry (z wymuszeniem X = Y) - tylko dla głównego admina (id = 1)
if ($czy_glowny_admin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja_formularza']) && $_POST['akcja_formularza'] === 'edytuj_gre') {
    $id = (int)$_POST['edycja_id'];
    $tytul = trim($_POST['edycja_tytul']);
    $p1 = (int)$_POST['edycja_p1'];
    $p2 = $p1; // Wymuszenie X = Y
    $nazwa_gry = $tytul . " (" . $p1 . "v" . $p2 . ")";
    
    if (preg_match('/\(\d+v\d+\)/i', $nazwa_gry)) {
        $stmt = $pdo->prepare("UPDATE gry SET nazwa_gry = ? WHERE id = ?");
        $stmt->execute([$nazwa_gry, $id]);
        header("Location: gry.php"); exit;
    } else {
        $komunikat = "Nieprawidłowy format dopisku!";
    }
}

// Pobieramy wszystkie gry
$gry = $pdo->query("SELECT * FROM gry ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Menedżer gier</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
  <link rel="stylesheet" href="styl.css">
    <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    input[name="nazwa_gry"], input[name="edycja_tytul"], input[type="text"]::placeholder { text-transform: none; }
    .btn-anuluj {
      width: 100%;
      font-size: 11pt;
      padding: 10px;
      border-radius: 6px;
      font-weight: 800;
      text-transform: uppercase;
      cursor: pointer;
      text-align: center;
      text-decoration: none;
      display: inline-block;
      box-sizing: border-box;
      background: rgba(255, 0, 135, 0.2);
      color: #ff0087;
      border: 1px solid rgba(255, 0, 135, 0.4);
    }
    .btn-anuluj:hover { 
      background: #ff0087; 
      color: rgb(0, 20, 40); 
    }
    input[type="number"] {
      width: 70px;
      text-align: center;
      font-size: 11pt;
      padding: 8px 4px;
      background: rgba(255, 235, 215, 0.25);
      border: 1px solid rgba(255, 235, 215, 0.3);
      border-radius: 6px;
      color: var(--text-color);
    }
    .wiersz-wycofany {
      opacity: 0.6;
      text-decoration: line-through;
    }
    .btn-przywroc {
      color: #00ff87;
      font-weight: 700;
      text-decoration: none;
    }
      .btn-przywroc:hover, .btn-przywroc:active {
          color: #00ff87;
      }
  </style>
  <script>
    // Automatyczna synchronizacja pól, aby X zawsze równało się Y
    function syncFields(id1, id2) {
      const el1 = document.getElementById(id1);
      const el2 = document.getElementById(id2);
      if (!el1 || !el2) return;
      el1.addEventListener('input', () => { el2.value = el1.value; });
      el2.addEventListener('input', () => { el1.value = el2.value; });
    }

    document.addEventListener("DOMContentLoaded", () => {
      syncFields('p_1', 'p_2');
      syncFields('edycja_p1', 'edycja_p2');
    });
  </script>
</head>
<body>
  <div class="icons-credit">Icons by Dazzle UI</div>

  <main class="table-wrapper" style="max-width: 650px;">
    <nav aria-label="Nawigacja menedżera gier">
      <p><a href="admin.php"><svg class="ikona-strzalki" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><metadata>
      <rdf:RDF xmlns:rdf="http://w3.org"
               xmlns:dc="http://purl.org">
        <rdf:Description>
          <dc:creator>Dazzle UI</dc:creator>
          <dc:rights>CC Attribution License</dc:rights>
        </rdf:Description>
      </rdf:RDF>
    </metadata>
    <path d="M5 12H19M5 12L11 6M5 12L11 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  </svg> Powrót do panelu</a></p>
    </nav>

    <header>
      <h2>Menedżer gier</h2>
      <?php if($komunikat) echo "<p role='alert' style='color:#ff0087; font-weight:800;'>$komunikat</p>"; ?>
    </header>

    <?php if ($czy_glowny_admin && isset($_GET['akcja']) && $_GET['akcja'] === 'edytuj' && isset($_GET['id'])): 
        $ed = $pdo->prepare("SELECT * FROM gry WHERE id = ?");
        $ed->execute([(int)$_GET['id']]);
        $g_ed = $ed->fetch();
        if ($g_ed):
            $pelna_nazwa = $g_ed['nazwa_gry'];
            preg_match('/^(.*?)\s*\((\d+)v(\d+)\)$/i', $pelna_nazwa, $m);
            $stary_tytul = $m[1] ?? $pelna_nazwa;
            $stary_p1 = $m[2] ?? 1;
            $stary_p2 = $m[3] ?? 1;
    ?>
      <section aria-labelledby="editGameHeading" style="background: rgba(0,20,40,0.85); padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ff8700;">
        <h3 id="editGameHeading">Edycja gry</h3>
        <form action="gry.php" method="post" style="display: flex; flex-direction: column; gap: 10px;">
          <input type="hidden" name="akcja_formularza" value="edytuj_gre">
          <input type="hidden" name="edycja_id" value="<?php echo $g_ed['id']; ?>">
          
          <div style="display: flex; gap: 10px; align-items: center;">
            <input type="text" name="edycja_tytul" value="<?php echo htmlspecialchars($stary_tytul); ?>" placeholder="Tytuł gry" required style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 5px;">
              <span>(</span>
              <input type="number" name="edycja_p1" id="edycja_p1" min="1" value="<?php echo $stary_p1; ?>" required>
              <span>v</span>
              <input type="number" name="edycja_p2" id="edycja_p2" min="1" value="<?php echo $stary_p2; ?>" required>
              <span>)</span>
            </div>
          </div>

          <div style="display: flex; gap: 10px; margin-top: 5px;">
            <button type="submit" class="btn" style="flex: 1;">Zapisz zmiany</button>
            <a href="gry.php" class="btn-anuluj" style="flex: 1;">Anuluj</a>
          </div>
        </form>
      </section>
    <?php endif; endif; ?>

    <?php if ($czy_glowny_admin): ?>
    <section aria-label="Dodawanie nowej gry">
      <form action="gry.php" method="post" style="margin-bottom: 20px;">
        <input type="hidden" name="akcja_formularza" value="dodaj_gre">
        <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
          <input type="text" name="nazwa_gry" placeholder="Tytuł gry" required style="flex: 1;">
          <div style="display: flex; align-items: center; gap: 5px;">
            <span>(</span>
            <input type="number" name="p_1" id="p_1" min="1" value="1" required>
            <span>v</span>
            <input type="number" name="p_2" id="p_2" min="1" value="1" required>
            <span>)</span>
          </div>
        </div>
        <button type="submit" class="btn">Dodaj grę</button>
      </form>
    </section>
    <?php endif; ?>
    
    <section aria-label="Lista gier">
      <table>
        <thead>
          <tr><th>Nazwa</th><th style="text-align:right;">Akcje</th></tr>
        </thead>
        <tbody>
          <?php if (count($gry) > 0): ?>
            <?php foreach ($gry as $g): 
                $czy_aktywna = isset($g['czy_aktywna']) ? (int)$g['czy_aktywna'] : 1;
                $klasa_nazu = ($czy_aktywna === 0) ? 'class="wiersz-wycofany nazwa-wycofana"' : '';
            ?>
              <tr>
                <td><span <?php echo $klasa_nazu; ?>><?php echo htmlspecialchars($g['nazwa_gry']); ?></span></td>
                <td style="text-align:right;">
                  <?php if ($czy_glowny_admin): ?>
                    <?php if ($czy_aktywna === 1): ?>
                      <a href="gry.php?akcja=edytuj&id=<?php echo $g['id']; ?>" style="color:#0087ff; font-weight: 700; margin-right:8px;">Edytuj</a>
                      <a href="gry.php?akcja=usun&id=<?php echo $g['id']; ?>" onclick="return confirm('Czy na pewno chcesz wyłączyć tę grę?');" style="color:#ff0087; font-weight: 700;">Wyłącz</a>
                    <?php else: ?>
                      <a href="gry.php?akcja=przywroc&id=<?php echo $g['id']; ?>" class="btn-przywroc">Włącz</a>
                    <?php endif; ?>
                  <?php else: ?>
                    <span style="color: rgba(255,235,215,0.4); font-size: 8.5pt;">Brak uprawnień</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="2" style="text-align: center; color: rgba(255,235,215,0.6);">Brak zdefiniowanych gier.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
