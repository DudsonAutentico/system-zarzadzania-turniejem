<?php
// Włączamy pełne raportowanie błędów
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$bledy = [];
$sukces_polaczenia = false;
$sukces_gry = false;
$sukces_uczestnicy = false;

require_once __DIR__ . '/auth_check.php';

// Pobieramy gotowy obiekt $pdo z pliku konfiguracyjnego
require_once __DIR__ . '/db.php';
$sukces_polaczenia = true;

// Test tabeli gry
try {
    $pdo->query("SELECT * FROM gry");
    $sukces_gry = true;
} catch (\PDOException $e) {
    $bledy[] = "Błąd zapytania do tabeli 'gry': " . $e->getMessage();
}

// Test tabeli uczestnicy
try {
    $pdo->query("SELECT * FROM uczestnicy");
    $sukces_uczestnicy = true;
} catch (\PDOException $e) {
    $bledy[] = "Błąd zapytania do tabeli 'uczestnicy': " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Tester połączenia z bazą</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    .table-wrapper { max-width: 500px; text-align: left; }
    .test-item { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 10px 15px; background: rgba(255, 235, 215, 0.05); border-radius: 6px; border: 1px solid rgba(255, 235, 215, 0.1); }
    .status-ok { color: #00ff87; font-weight: 700; }
    .status-err { color: #ff0087; font-weight: 700; }
  </style>
</head>
<body>
  <div class="icons-credit">Icons by Dazzle UI</div>

  <main class="table-wrapper">
    <nav aria-label="Nawigacja testera połączenia">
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
      <h2>Tester połączenia z bazą</h2>
    </header>
    
    <section aria-label="Wyniki testów połączenia i tabel" style="margin-top: 20px;">
      <article class="test-item">
        <span>1. PHP i plik konfiguracyjny</span>
        <span class="status-ok">OK</span>
      </article>

      <article class="test-item">
        <span>2. Połączenie z bazą danych (PDO)</span>
        <span class="<?php echo $sukces_polaczenia ? 'status-ok' : 'status-err'; ?>">
          <?php echo $sukces_polaczenia ? 'OK' : 'BŁĄD'; ?>
        </span>
      </article>

      <article class="test-item">
        <span>3. Tabela 'gry'</span>
        <span class="<?php echo $sukces_gry ? 'status-ok' : 'status-err'; ?>">
          <?php echo $sukces_gry ? 'OK' : 'BŁĄD'; ?>
        </span>
      </article>

      <article class="test-item">
        <span>4. Tabela 'uczestnicy'</span>
        <span class="<?php echo $sukces_uczestnicy ? 'status-ok' : 'status-err'; ?>">
          <?php echo $sukces_uczestnicy ? 'OK' : 'BŁĄD'; ?>
        </span>
      </article>
    </section>

    <section aria-label="Podsumowanie diagnostyki">
      <?php if (empty($bledy) && $sukces_polaczenia && $sukces_gry && $sukces_uczestnicy): ?>
        <div role="status" style="margin-top: 20px; padding: 15px; background: rgba(0, 255, 135, 0.1); border: 1px solid rgba(0, 255, 135, 0.3); border-radius: 6px; text-align: center;">
          <strong style="color: #00ff87;">Wszystko działa! Baza i tabele są poprawne.</strong>
        </div>
      <?php else: ?>
        <div role="alert" style="margin-top: 20px; padding: 15px; background: rgba(255, 0, 135, 0.1); border: 1px solid rgba(255, 0, 135, 0.3); border-radius: 6px;">
          <strong style="color: #ff0087; display: block; margin-bottom: 5px;">Wykryto błędy:</strong>
          <ul style="margin: 0; padding-left: 20px; color: #ff8700;">
            <?php foreach ($bledy as $blad): ?>
              <li><?php echo htmlspecialchars($blad); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>