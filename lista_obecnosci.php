<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db.php';

if (!function_exists('formatujKlase')) {
    function formatujKlase($klasa) {
        return preg_replace_callback('/^(\d+)([a-zA-Z])([a-zA-Z]?)$/', function ($matches) {
            $cyfra = $matches[1];
            $litera1 = $matches[2];
            $litera2 = $matches[3];
            if ($litera2 === '') {
                return $cyfra . strtolower($litera1);
            }
            return $cyfra . strtoupper($litera1) . strtolower($litera2);
        }, trim((string)$klasa));
    }
}

$uczestnicy = [];
try {
    $stmt = $pdo->query("
        SELECT uczestnicy.id, uczestnicy.imie, uczestnicy.nazwisko, uczestnicy.klasa, uczestnicy.gra, uczestnicy.nazwa_druzyny
        FROM uczestnicy
        INNER JOIN gry ON gry.nazwa_gry = uczestnicy.gra
        WHERE gry.czy_aktywna = 1
          AND uczestnicy.czy_bierze_udzial = 1
          AND uczestnicy.czy_pomaga = 0
        ORDER BY uczestnicy.gra ASC, uczestnicy.nazwa_druzyny ASC, uczestnicy.imie ASC, uczestnicy.nazwisko ASC;
    ");
    $uczestnicy = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Throwable $e) {
    $uczestnicy = [];
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Lista obecności</title>
  <link rel="stylesheet" href="styl.css">
  <style>
    .toolbar { display: flex; flex-direction: column; align-items: center; }
    @media print {
      .toolbar { display: none !important; }
      body {
        display: block !important;
        margin: 12.7mm !important;
        padding-top: 0 !important;
      }
      h2 {
        margin-top: 0 !important;
        padding-top: 0 !important;
        text-align: center !important;
      }
    }
  </style>
    <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
</head>
<body>
    <div class="icons-credit">Icons by Dazzle UI</div>
  <header class="toolbar">
      <p><a style="text-transform: none;" href="admin.php"><svg class="ikona-strzalki" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M5 12H19M5 12L11 6M5 12L11 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg> Powrót do panelu</a></p>
    <button type="button" class="btn" onclick="window.print()">Drukuj / Zapisz jako PDF</button>
    <span style="margin: 10px auto 10px auto; text-align: center;">Liczba osób: <strong><?php echo count($uczestnicy); ?></strong></span>
  </header>
  <main>
    <h2>Lista obecności — uczestnicy</h2>

    <table>
      <thead>
        <tr>
          <th>Lp.</th>
          <th>Imię i nazwisko</th>
          <th>Klasa</th>
          <th>Drużyna</th>
          <th>Gra</th>
          <th>Obecność / Podpis</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($uczestnicy)): ?>
          <?php foreach ($uczestnicy as $i => $u): ?>
            <?php
              $imieNazwisko = trim((string)($u['imie'] ?? '') . ' ' . (string)($u['nazwisko'] ?? ''));
              $klasaFormat = formatujKlase($u['klasa'] ?? '');
              $druzyna = trim((string)($u['nazwa_druzyny'] ?? ''));
              $druzynaLower = function_exists('mb_strtolower')
                  ? mb_strtolower($druzyna, 'UTF-8')
                  : strtolower($druzyna);
              if ($druzyna === '' || $druzynaLower === 'nie dotyczy') {
                  $druzyna = '—';
              }
            ?>
            <tr>
              <td><?php echo $i + 1; ?></td>
              <td><?php echo htmlspecialchars($imieNazwisko, ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($klasaFormat !== '' ? $klasaFormat : '—', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($druzyna, ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars((string)($u['gra'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
              <td></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6">Brak uczestników spełniających kryteria.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</body>
</html>