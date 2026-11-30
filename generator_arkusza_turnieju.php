<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db.php';

function pobierzAktywneGry(?PDO $pdo): array
{
    $gry = [];
    if (!($pdo instanceof PDO)) {
        return $gry;
    }

    $stmtGry = $pdo->query("SELECT `id`, `nazwa_gry` FROM `gry` WHERE `czy_aktywna` = 1 ORDER BY `nazwa_gry` ASC");
    if ($stmtGry) {
        while ($row = $stmtGry->fetch(PDO::FETCH_ASSOC)) {
            $gry[] = [
                'id' => (int)$row['id'],
                'nazwa' => (string)$row['nazwa_gry'],
            ];
        }
    }

    return $gry;
}

function czyGraJest1v1(string $nazwaGry): bool
{
    return (bool)preg_match('/\b1\s*(?:v|vs\.?)\s*1\b/iu', $nazwaGry);
}

function pobierzWpisyPoGrze(?PDO $pdo, array $gry): array
{
    $wpisyPoGrze = [];
    foreach ($gry as $g) {
        $wpisyPoGrze[$g['nazwa']] = [];
    }

    if (!($pdo instanceof PDO)) {
        return $wpisyPoGrze;
    }

    $sqlWpisy = "
        SELECT
            uczestnicy.gra,
            TRIM(uczestnicy.nazwa_druzyny) AS nazwa_druzyny,
            TRIM(CONCAT(uczestnicy.imie, ' ', uczestnicy.nazwisko)) AS pelne_imie_nazwisko
        FROM uczestnicy
        JOIN gry ON gry.nazwa_gry = uczestnicy.gra
        WHERE gry.czy_aktywna = 1
          AND uczestnicy.czy_bierze_udzial = 1
          AND uczestnicy.czy_pomaga = 0
        ORDER BY uczestnicy.gra ASC, uczestnicy.id ASC
    ";
    $stmtWpisy = $pdo->query($sqlWpisy);
    if ($stmtWpisy) {
        $widziane = [];
        while ($row = $stmtWpisy->fetch(PDO::FETCH_ASSOC)) {
            $nazwaGry = (string)$row['gra'];
            if (!isset($wpisyPoGrze[$nazwaGry])) {
                $wpisyPoGrze[$nazwaGry] = [];
            }

            if (czyGraJest1v1($nazwaGry)) {
                $etykieta = trim((string)$row['pelne_imie_nazwisko']);
                if ($etykieta === '') {
                    $etykieta = trim((string)$row['nazwa_druzyny']);
                }
            } else {
                $etykieta = trim((string)$row['nazwa_druzyny']);
            }

            if ($etykieta === '') {
                continue;
            }

            $klucz = $nazwaGry . '||' . mb_strtolower($etykieta, 'UTF-8');
            if (!isset($widziane[$klucz])) {
                $widziane[$klucz] = true;
                $wpisyPoGrze[$nazwaGry][] = $etykieta;
            }
        }
    }

    return $wpisyPoGrze;
}

function zbudujEtykietyPucharowe(bool $czyTop8): array
{
    if (!$czyTop8) {
        return [
            ['DRUŻYNA Z 1 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY B'],
            ['DRUŻYNA Z 1 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY A'],
        ];
    }

    return [
        ['DRUŻYNA Z 1 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 4 MIEJSCA Z GRUPY B'],
        ['DRUŻYNA Z 3 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY A'],
        ['DRUŻYNA Z 1 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 4 MIEJSCA Z GRUPY A'],
        ['DRUŻYNA Z 3 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY B'],
    ];
}

function zbudujDaneArkusza(array $gry, array $wpisyPoGrze, int $zadaneId): array
{
    $wybranaGraId = 0;
    $wybranaNazwaGry = 'BRAK AKTYWNYCH GIER';

    foreach ($gry as $g) {
        if ($g['id'] === $zadaneId) {
            $wybranaGraId = $g['id'];
            $wybranaNazwaGry = $g['nazwa'];
            break;
        }
    }

    if ($wybranaGraId === 0 && !empty($gry)) {
        $wybranaGraId = $gry[0]['id'];
        $wybranaNazwaGry = $gry[0]['nazwa'];
    }

    $czy1v1 = czyGraJest1v1($wybranaNazwaGry);
    $wpisy = $wpisyPoGrze[$wybranaNazwaGry] ?? [];
    $n = count($wpisy);

    if ($n >= 8) {
        $format = 'Top 8';
    } else {
        $format = 'Top 4';
    }

    $czyTop8 = ($format === 'Top 8');
    $wierszeGrupyA = max(2, (int)ceil($n / 2));
    $wierszeGrupyB = max(2, (int)floor($n / 2));

    $grupaA = [];
    $grupaB = [];

    for ($i = 0; $i < $wierszeGrupyA; $i++) {
        $idxA = $i * 2;
        $grupaA[] = $wpisy[$idxA] ?? '';
    }

    for ($i = 0; $i < $wierszeGrupyB; $i++) {
        $idxB = ($i * 2) + 1;
        $grupaB[] = $wpisy[$idxB] ?? '';
    }

    $wiersze1v1 = max(2, $n);
    $lista1v1 = [];
    for ($i = 0; $i < $wiersze1v1; $i++) {
        $lista1v1[] = $wpisy[$i] ?? '';
    }

    return [
        'gra_id' => $wybranaGraId,
        'nazwa_gry' => $wybranaNazwaGry,
        'czy_1v1' => $czy1v1,
        'etykieta_liczby' => $czy1v1 ? 'Liczba zawodników' : 'Liczba drużyn',
        'n' => $n,
        'format' => $format,
        'czy_top8' => $czyTop8,
        'pary_pucharowe' => zbudujEtykietyPucharowe($czyTop8),
        'wiersze_grupy_a' => $wierszeGrupyA,
        'wiersze_grupy_b' => $wierszeGrupyB,
        'druzyny_grupa_a' => $grupaA,
        'druzyny_grupa_b' => $grupaB,
        'lista_1v1' => $lista1v1,
        'gry' => $gry,
    ];
}

if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->exec("SET NAMES utf8mb4");
}

$gry = pobierzAktywneGry($pdo ?? null);
$wpisyPoGrze = pobierzWpisyPoGrze($pdo ?? null, $gry);
$zadaneId = isset($_GET['gra_id']) ? (int)$_GET['gra_id'] : 0;
$dane = zbudujDaneArkusza($gry, $wpisyPoGrze, $zadaneId);

if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dane, JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Generator arkusza turniejowego</title>
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      padding: 20px;
    }

    .top-bar {
      max-width: 1120px;
      margin: 0 auto 14px auto;
    }

    .controls-panel {
      max-width: 1120px;
      margin: 0 auto 20px auto;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      align-items: flex-end;
    }

    .control-group {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .control-group label {
      font-size: 0.82rem;
      font-weight: 700;
      text-transform: uppercase;
    }

    .control-group select {
      height: 36px;
      padding: 0 10px;
      font-size: 0.9rem;
    }

    .btn {
      height: 36px;
      padding: 0 16px;
      font-size: 0.88rem;
      font-weight: 700;
      text-transform: uppercase;
      cursor: pointer;
    }

    main {
      display: flex;
      justify-content: center;
      background: transparent;
      border: 0;
      box-shadow: none;
    }

    .sheet-card,
    .sheet-card * {
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }

    .sheet-card {
      width: 100%;
      max-width: 600px;
      background: #ffffff;
      color: #000000;
      border: 0;
      box-shadow: none;
      padding: 20px 26px 24px 26px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .sheet-title {
      font-size: 1.7rem;
      font-weight: 900;
      text-transform: uppercase;
      text-align: center;
      color: #000000;
      background: #ffffff;
      margin-bottom: 8px;
    }

    .sheet-meta {
      text-align: center;
      font-size: 1.05rem;
      font-weight: 800;
      line-height: 1.35;
      color: #000000;
      background: #ffffff;
      margin-bottom: 18px;
    }

    .groups-row {
      width: 100%;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      align-items: start;
      background: #ffffff;
    }

    .solo-sheet {
      width: 100%;
      background: #ffffff;
    }

    .group-table {
      width: 100%;
      border-collapse: collapse;
      border: 4px solid #000000;
      table-layout: fixed;
      background: #ffffff;
    }

    .group-table thead,
    .group-table tbody,
    .group-table tr,
    .group-table th,
    .group-table td {
      background: #ffffff !important;
      background-color: #ffffff !important;
      color: #000000 !important;
      border: 4px solid #000000 !important;
    }

    .group-title-th {
      font-size: 1.1rem;
      font-weight: 900;
      text-transform: uppercase;
      text-align: center;
      padding: 7px 8px;
    }

    .group-col-th {
      font-size: 0.85rem;
      font-weight: 900;
      text-transform: uppercase;
      text-align: left;
      padding: 5px 8px;
    }

    .group-col-pts {
      width: 28%;
      text-align: center !important;
    }

    .group-cell {
      height: 34px;
      padding: 4px 8px;
      font-size: 0.85rem;
      font-weight: 800;
      word-break: break-word;
    }

    .stage-divider {
      width: 100%;
      border: 0;
      border-top: 4px solid #000000;
      margin: 22px 0;
      background: #ffffff;
    }

    .bracket-top4 {
      width: 100%;
      display: grid;
      grid-template-columns: 1fr 26px 1.08fr 26px 1fr;
      grid-template-rows: auto 16px auto;
      align-items: center;
      background: #ffffff;
    }

    .top4-box {
      height: 96px;
      border: 4px solid #000000;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .top4-left-top  { grid-column: 1; grid-row: 1; }
    .top4-left-bot  { grid-column: 1; grid-row: 3; }
    .top4-center    { grid-column: 3; grid-row: 1 / span 3; justify-self: center; width: 100%; }
    .top4-right-top { grid-column: 5; grid-row: 1; }
    .top4-right-bot { grid-column: 5; grid-row: 3; }

    .top4-conn-left {
      grid-column: 2;
      grid-row: 1 / span 3;
      height: 100%;
      display: flex;
      align-items: center;
    }

    .top4-conn-right {
      grid-column: 4;
      grid-row: 1 / span 3;
      height: 100%;
      display: flex;
      align-items: center;
    }

    .top4-bracket-arm-left {
      width: 100%;
      height: 116px;
      border-top: 4px solid #000000;
      border-right: 4px solid #000000;
      border-bottom: 4px solid #000000;
      position: relative;
      background: #ffffff;
    }

    .top4-bracket-arm-left::after {
      content: "";
      position: absolute;
      right: -13px;
      top: 50%;
      width: 13px;
      height: 4px;
      transform: translateY(-50%);
      background: #000000;
    }

    .top4-bracket-arm-right {
      width: 100%;
      height: 116px;
      border-top: 4px solid #000000;
      border-left: 4px solid #000000;
      border-bottom: 4px solid #000000;
      position: relative;
      background: #ffffff;
    }

    .top4-bracket-arm-right::after {
      content: "";
      position: absolute;
      left: -13px;
      top: 50%;
      width: 13px;
      height: 4px;
      transform: translateY(-50%);
      background: #000000;
    }

    .bracket-top8 {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      background: #ffffff;
    }

    .top8-row-4 {
      width: 100%;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      background: #ffffff;
    }

    .top8-conn-4to2 {
      width: 100%;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18%;
      height: 22px;
      background: #ffffff;
    }

    .top8-pair-link {
      position: relative;
      width: 100%;
      height: 100%;
      background: #ffffff;
    }

    .top8-pair-link::before {
      content: "";
      position: absolute;
      left: 25%;
      right: 25%;
      top: 0;
      height: 11px;
      border-left: 4px solid #000000;
      border-right: 4px solid #000000;
      border-bottom: 4px solid #000000;
      background: #ffffff;
    }

    .top8-pair-link::after {
      content: "";
      position: absolute;
      left: 50%;
      top: 11px;
      width: 4px;
      height: 11px;
      transform: translateX(-50%);
      background: #000000;
    }

    .top8-row-2 {
      width: 68%;
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 18px;
      background: #ffffff;
    }

    .top8-conn-2to1 {
      width: 68%;
      height: 22px;
      position: relative;
      background: #ffffff;
    }

    .top8-conn-2to1::before {
      content: "";
      position: absolute;
      left: 25%;
      right: 25%;
      top: 0;
      height: 11px;
      border-left: 4px solid #000000;
      border-right: 4px solid #000000;
      border-bottom: 4px solid #000000;
      background: #ffffff;
    }

    .top8-conn-2to1::after {
      content: "";
      position: absolute;
      left: 50%;
      top: 11px;
      width: 4px;
      height: 11px;
      transform: translateX(-50%);
      background: #000000;
    }

    .top8-row-1 {
      width: 36%;
      display: flex;
      justify-content: center;
      background: #ffffff;
    }

    .top8-box {
      width: 100%;
      height: 86px;
      border: 4px solid #000000;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .match-slot {
      flex: 1;
      display: grid;
      grid-template-columns: 1fr 22%;
      border-bottom: 3px solid #000000;
      background: #ffffff;
    }

    .match-slot:last-child {
      border-bottom: 0;
    }

    .match-team {
      padding: 2px 4px;
      font-size: 0.48rem;
      line-height: 1;
      font-weight: 800;
      text-transform: uppercase;
      text-align: left;
      white-space: nowrap;
      overflow: hidden;
      color: #000000;
      background: #ffffff;
      border-right: 3px solid #000000;
      display: block;
    }

    .top8-row-4 .match-team {
      padding: 2px 3px;
      font-size: 0.52rem;
    }

    .match-wins {
      padding: 2px 4px;
      font-size: 0.64rem;
      font-weight: 900;
      text-transform: uppercase;
      color: #000000;
      background: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }

    @media print {
      @page {
        size: A4 portrait;
        margin: 12mm;
      }

      body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
        margin: 0 !important;
      }

      .top-bar,
      .controls-panel,
      .icons-credit {
        display: none !important;
      }

      main {
        display: flex !important;
        justify-content: center !important;
        background: #ffffff !important;
        border: 0 !important;
        box-shadow: none !important;
      }

      .sheet-card {
        width: 100% !important;
        max-width: 100% !important;
        background: #ffffff !important;
        color: #000000 !important;
        border: 0 !important;
        box-shadow: none !important;
        padding: 0 !important;
      }

      .group-table,
      .group-table thead,
      .group-table tbody,
      .group-table tr,
      .group-table th,
      .group-table td {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #000000 !important;
        border: 4px solid #000000 !important;
      }

      .top4-box,
      .top8-box {
        border: 4px solid #000000 !important;
        background: #ffffff !important;
      }

      .top4-bracket-arm-left {
        border-top: 4px solid #000000 !important;
        border-right: 4px solid #000000 !important;
        border-bottom: 4px solid #000000 !important;
      }

      .top4-bracket-arm-left::after,
      .top4-bracket-arm-right::after,
      .top8-pair-link::after,
      .top8-conn-2to1::after {
        background: #000000 !important;
      }

      .top4-bracket-arm-right {
        border-top: 4px solid #000000 !important;
        border-left: 4px solid #000000 !important;
        border-bottom: 4px solid #000000 !important;
      }

      .top8-pair-link::before,
      .top8-conn-2to1::before {
        border-left: 4px solid #000000 !important;
        border-right: 4px solid #000000 !important;
        border-bottom: 4px solid #000000 !important;
      }

      .match-slot {
        border-bottom: 3px solid #000000 !important;
        background: #ffffff !important;
      }

      .match-slot:last-child {
        border-bottom: 0 !important;
      }

      .match-team {
        border-right: 3px solid #000000 !important;
        background: #ffffff !important;
        color: #000000 !important;
      }

      .match-wins {
        background: #ffffff !important;
        color: #000000 !important;
      }

      .stage-divider {
        border-top: 4px solid #000000 !important;
      }
    }
  </style>
</head>
<body>
  <div class="icons-credit">Icons by Dazzle UI</div>

  <div class="top-bar">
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
  </div>

  <form method="get" class="controls-panel" onsubmit="return false;">
    <div class="control-group">
      <label for="gra_id">Nazwa gry</label>
      <select id="gra_id" name="gra_id">
        <?php if (empty($gry)): ?>
          <option value="0">Brak aktywnych gier w bazie</option>
        <?php else: ?>
          <?php foreach ($gry as $g): ?>
            <option value="<?php echo $g['id']; ?>"<?php echo ($g['id'] === $dane['gra_id']) ? ' selected' : ''; ?>>
              <?php echo htmlspecialchars($g['nazwa'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>

    <button type="button" id="btn-refresh" class="btn">Odśwież z bazy</button>
    <button type="button" class="btn" onclick="window.print()">Drukuj arkusz</button>
  </form>

  <main>
    <article class="sheet-card">
      <h1 id="sheet-title" class="sheet-title"><?php echo htmlspecialchars($dane['nazwa_gry'], ENT_QUOTES, 'UTF-8'); ?></h1>
      <div class="sheet-meta">
        <div><span id="sheet-count-label"><?php echo htmlspecialchars($dane['etykieta_liczby'], ENT_QUOTES, 'UTF-8'); ?></span>: <span id="sheet-n"><?php echo $dane['n']; ?></span></div>
        <div>Format: <span id="sheet-format"><?php echo htmlspecialchars($dane['format'], ENT_QUOTES, 'UTF-8'); ?></span></div>
      </div>

      <div id="upper-stage-container" style="width: 100%;">
        <?php if ($dane['czy_1v1']): ?>
          <section class="solo-sheet" aria-label="Lista zawodników 1v1">
            <table class="group-table">
              <thead>
                <tr>
                  <th colspan="2" class="group-title-th">LISTA ZAWODNIKÓW (1V1)</th>
                </tr>
                <tr>
                  <th class="group-col-th">Zawodnik</th>
                  <th class="group-col-th group-col-pts">Pkt</th>
                </tr>
              </thead>
              <tbody id="solo-body">
                <?php foreach ($dane['lista_1v1'] as $wpis): ?>
                  <tr>
                    <td class="group-cell"><?php echo htmlspecialchars($wpis, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="group-cell"></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </section>
        <?php else: ?>
          <section class="groups-row" aria-label="Faza grupowa">
            <table class="group-table">
              <thead>
                <tr>
                  <th colspan="2" class="group-title-th">GRUPA A</th>
                </tr>
                <tr>
                  <th class="group-col-th">Drużyna</th>
                  <th class="group-col-th group-col-pts">Pkt</th>
                </tr>
              </thead>
              <tbody id="group-body-a">
                <?php foreach ($dane['druzyny_grupa_a'] as $nazwaDruzyny): ?>
                  <tr>
                    <td class="group-cell"><?php echo htmlspecialchars($nazwaDruzyny, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="group-cell"></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <table class="group-table">
              <thead>
                <tr>
                  <th colspan="2" class="group-title-th">GRUPA B</th>
                </tr>
                <tr>
                  <th class="group-col-th">Drużyna</th>
                  <th class="group-col-th group-col-pts">Pkt</th>
                </tr>
              </thead>
              <tbody id="group-body-b">
                <?php foreach ($dane['druzyny_grupa_b'] as $nazwaDruzyny): ?>
                  <tr>
                    <td class="group-cell"><?php echo htmlspecialchars($nazwaDruzyny, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="group-cell"></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </section>
        <?php endif; ?>
      </div>

      <hr class="stage-divider">

      <?php $pary = $dane['pary_pucharowe']; ?>
      <div id="bracket-container" style="width: 100%;">
        <?php if (!$dane['czy_top8']): ?>
          <section class="bracket-top4" aria-label="Faza pucharowa Top 4">
            <div class="top4-box top4-left-top">
              <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[0][0], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
              <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[0][1], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
            </div>
            <div class="top4-conn-left">
              <div class="top4-bracket-arm-left"></div>
            </div>
            <div class="top4-box top4-center">
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
            </div>
            <div class="top4-conn-right">
              <div class="top4-bracket-arm-right"></div>
            </div>
            <div class="top4-box top4-right-top">
              <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[1][0], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
              <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[1][1], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
            </div>
            <div class="top4-box top4-left-bot">
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
            </div>
            <div class="top4-box top4-right-bot">
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
            </div>
          </section>
        <?php else: ?>
          <section class="bracket-top8" aria-label="Faza pucharowa Top 8">
            <div class="top8-row-4">
              <?php for ($k = 0; $k < 4; $k++): ?>
                <div class="top8-box">
                  <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[$k][0], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
                  <div class="match-slot"><span class="match-team"><?php echo htmlspecialchars($pary[$k][1], ENT_QUOTES, 'UTF-8'); ?></span><span class="match-wins"></span></div>
                </div>
              <?php endfor; ?>
            </div>
            <div class="top8-conn-4to2">
              <div class="top8-pair-link"></div>
              <div class="top8-pair-link"></div>
            </div>
            <div class="top8-row-2">
              <div class="top8-box">
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              </div>
              <div class="top8-box">
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              </div>
            </div>
            <div class="top8-conn-2to1"></div>
            <div class="top8-row-1">
              <div class="top8-box">
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
                <div class="match-slot"><span class="match-team"></span><span class="match-wins"></span></div>
              </div>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </article>
  </main>

  <script>
    (function () {
      const selectEl = document.getElementById('gra_id');
      const refreshBtn = document.getElementById('btn-refresh');
      const titleEl = document.getElementById('sheet-title');
      const countLabelEl = document.getElementById('sheet-count-label');
      const nEl = document.getElementById('sheet-n');
      const formatEl = document.getElementById('sheet-format');
      const upperStageEl = document.getElementById('upper-stage-container');
      const bracketEl = document.getElementById('bracket-container');

      if (!selectEl) return;

      const POLL_INTERVAL_MS = 5000;
      let lastSignature = '';
      let isFetching = false;

      function escapeHtml(text) {
        return String(text ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function buildMatchBoxHtml(topTeam = '', bottomTeam = '') {
        return `
          <div class="match-slot"><span class="match-team">${escapeHtml(topTeam)}</span><span class="match-wins"></span></div>
          <div class="match-slot"><span class="match-team">${escapeHtml(bottomTeam)}</span><span class="match-wins"></span></div>
        `;
      }

      function getKnockoutPairs(data) {
        if (Array.isArray(data.pary_pucharowe) && data.pary_pucharowe.length > 0) {
          return data.pary_pucharowe;
        }
        if (!data.czy_top8) {
          return [
            ['DRUŻYNA Z 1 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY B'],
            ['DRUŻYNA Z 1 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY A'],
          ];
        }
        return [
          ['DRUŻYNA Z 1 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 4 MIEJSCA Z GRUPY B'],
          ['DRUŻYNA Z 3 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY A'],
          ['DRUŻYNA Z 1 MIEJSCA Z GRUPY B', 'DRUŻYNA Z 4 MIEJSCA Z GRUPY A'],
          ['DRUŻYNA Z 3 MIEJSCA Z GRUPY A', 'DRUŻYNA Z 2 MIEJSCA Z GRUPY B'],
        ];
      }

      function syncSelectOptions(gry, activeId) {
        if (!Array.isArray(gry) || gry.length === 0) return;

        const currentOptions = Array.from(selectEl.options).map((o) => `${o.value}:${o.textContent}`);
        const nextOptions = gry.map((g) => `${g.id}:${g.nazwa}`);

        if (JSON.stringify(currentOptions) !== JSON.stringify(nextOptions)) {
          selectEl.innerHTML = gry
            .map((g) => `<option value="${Number(g.id)}">${escapeHtml(g.nazwa)}</option>`)
            .join('');
        }

        if (String(selectEl.value) !== String(activeId)) {
          selectEl.value = String(activeId);
        }
      }

      function buildRowsHtml(items, minRows) {
        const list = Array.isArray(items) ? items : [];
        const count = Math.max(Number(minRows) || 2, list.length);
        let html = '';
        for (let i = 0; i < count; i++) {
          const wpis = list[i] ? escapeHtml(list[i]) : '';
          html += `<tr><td class="group-cell">${wpis}</td><td class="group-cell"></td></tr>`;
        }
        return html;
      }

      function renderUpperStage(data) {
        if (Boolean(data.czy_1v1)) {
          const rowsHtml = buildRowsHtml(data.lista_1v1, 2);
          upperStageEl.innerHTML = `
            <section class="solo-sheet" aria-label="Lista zawodników 1v1">
              <table class="group-table">
                <thead>
                  <tr>
                    <th colspan="2" class="group-title-th">LISTA ZAWODNIKÓW (1V1)</th>
                  </tr>
                  <tr>
                    <th class="group-col-th">Zawodnik</th>
                    <th class="group-col-th group-col-pts">Pkt</th>
                  </tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
              </table>
            </section>
          `;
        } else {
          const rowsA = buildRowsHtml(data.druzyny_grupa_a, data.wiersze_grupy_a);
          const rowsB = buildRowsHtml(data.druzyny_grupa_b, data.wiersze_grupy_b);
          upperStageEl.innerHTML = `
            <section class="groups-row" aria-label="Faza grupowa">
              <table class="group-table">
                <thead>
                  <tr>
                    <th colspan="2" class="group-title-th">GRUPA A</th>
                  </tr>
                  <tr>
                    <th class="group-col-th">Drużyna</th>
                    <th class="group-col-th group-col-pts">Pkt</th>
                  </tr>
                </thead>
                <tbody>${rowsA}</tbody>
              </table>

              <table class="group-table">
                <thead>
                  <tr>
                    <th colspan="2" class="group-title-th">GRUPA B</th>
                  </tr>
                  <tr>
                    <th class="group-col-th">Drużyna</th>
                    <th class="group-col-th group-col-pts">Pkt</th>
                  </tr>
                </thead>
                <tbody>${rowsB}</tbody>
              </table>
            </section>
          `;
        }
      }

      function renderBracket(data) {
        const czyTop8 = Boolean(data.czy_top8);
        const pary = getKnockoutPairs(data);
        const emptyBox = buildMatchBoxHtml('', '');

        if (!czyTop8) {
          const leftTop = buildMatchBoxHtml(pary[0]?.[0] ?? '', pary[0]?.[1] ?? '');
          const rightTop = buildMatchBoxHtml(pary[1]?.[0] ?? '', pary[1]?.[1] ?? '');

          bracketEl.innerHTML = `
            <section class="bracket-top4" aria-label="Faza pucharowa Top 4">
              <div class="top4-box top4-left-top">${leftTop}</div>
              <div class="top4-conn-left">
                <div class="top4-bracket-arm-left"></div>
              </div>
              <div class="top4-box top4-center">${emptyBox}</div>
              <div class="top4-conn-right">
                <div class="top4-bracket-arm-right"></div>
              </div>
              <div class="top4-box top4-right-top">${rightTop}</div>
              <div class="top4-box top4-left-bot">${emptyBox}</div>
              <div class="top4-box top4-right-bot">${emptyBox}</div>
            </section>
          `;
        } else {
          const qfHtml = [0, 1, 2, 3]
            .map((i) => `<div class="top8-box">${buildMatchBoxHtml(pary[i]?.[0] ?? '', pary[i]?.[1] ?? '')}</div>`)
            .join('');

          bracketEl.innerHTML = `
            <section class="bracket-top8" aria-label="Faza pucharowa Top 8">
              <div class="top8-row-4">${qfHtml}</div>
              <div class="top8-conn-4to2">
                <div class="top8-pair-link"></div>
                <div class="top8-pair-link"></div>
              </div>
              <div class="top8-row-2">
                <div class="top8-box">${emptyBox}</div>
                <div class="top8-box">${emptyBox}</div>
              </div>
              <div class="top8-conn-2to1"></div>
              <div class="top8-row-1">
                <div class="top8-box">${emptyBox}</div>
              </div>
            </section>
          `;
        }
      }

      function applyData(data, updateUrl) {
        const signature = JSON.stringify({
          gra_id: data.gra_id,
          nazwa_gry: data.nazwa_gry,
          czy_1v1: data.czy_1v1,
          etykieta_liczby: data.etykieta_liczby,
          n: data.n,
          format: data.format,
          pary: data.pary_pucharowe,
          a: data.druzyny_grupa_a,
          b: data.druzyny_grupa_b,
          s: data.lista_1v1,
          gry: data.gry
        });

        syncSelectOptions(data.gry, data.gra_id);

        if (signature !== lastSignature) {
          lastSignature = signature;
          titleEl.textContent = data.nazwa_gry;
          if (countLabelEl) countLabelEl.textContent = data.etykieta_liczby;
          nEl.textContent = data.n;
          formatEl.textContent = data.format;
          renderUpperStage(data);
          renderBracket(data);
        }

        if (updateUrl) {
          const url = new URL(window.location.href);
          url.searchParams.set('gra_id', String(data.gra_id));
          window.history.replaceState({}, '', url.toString());
        }
      }

      function fetchSheetData(graIdValue, options = {}) {
        if (isFetching) return Promise.resolve();
        isFetching = true;

        const graId = encodeURIComponent(graIdValue);
        return fetch(`?ajax=1&gra_id=${graId}`, { cache: 'no-store' })
          .then((res) => {
            if (!res.ok) throw new Error('HTTP error');
            return res.json();
          })
          .then((data) => {
            applyData(data, Boolean(options.updateUrl));
          })
          .catch(() => {
            if (options.fallbackReload) {
              const url = new URL(window.location.href);
              url.searchParams.set('gra_id', graIdValue);
              window.location.search = url.search;
            }
          })
          .finally(() => {
            isFetching = false;
          });
      }

      lastSignature = JSON.stringify({
        gra_id: <?php echo (int)$dane['gra_id']; ?>,
        nazwa_gry: <?php echo json_encode($dane['nazwa_gry'], JSON_UNESCAPED_UNICODE); ?>,
        czy_1v1: <?php echo json_encode($dane['czy_1v1']); ?>,
        etykieta_liczby: <?php echo json_encode($dane['etykieta_liczby'], JSON_UNESCAPED_UNICODE); ?>,
        n: <?php echo (int)$dane['n']; ?>,
        format: <?php echo json_encode($dane['format'], JSON_UNESCAPED_UNICODE); ?>,
        pary: <?php echo json_encode($dane['pary_pucharowe'], JSON_UNESCAPED_UNICODE); ?>,
        a: <?php echo json_encode($dane['druzyny_grupa_a'], JSON_UNESCAPED_UNICODE); ?>,
        b: <?php echo json_encode($dane['druzyny_grupa_b'], JSON_UNESCAPED_UNICODE); ?>,
        s: <?php echo json_encode($dane['lista_1v1'], JSON_UNESCAPED_UNICODE); ?>,
        gry: <?php echo json_encode($dane['gry'], JSON_UNESCAPED_UNICODE); ?>
      });

      selectEl.addEventListener('change', function () {
        fetchSheetData(this.value, { updateUrl: true, fallbackReload: true });
      });

      if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
          fetchSheetData(selectEl.value, { updateUrl: false, fallbackReload: false });
        });
      }

      window.setInterval(function () {
        if (document.hidden) return;
        fetchSheetData(selectEl.value, { updateUrl: false, fallbackReload: false });
      }, POLL_INTERVAL_MS);
    })();
  </script>
</body>
</html>
