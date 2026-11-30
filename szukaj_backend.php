<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        http_response_code(200);
        echo 'FATAL/PARSE: ' . htmlspecialchars($err['message']) . ' w ' . htmlspecialchars($err['file']) . ':' . (int)$err['line'];
    }
});

ini_set('session.gc_maxlifetime', 28800);
ini_set('session.gc_probability', '0');
session_set_cookie_params(28800);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['zalogowany_admin'])) {
    exit('Brak uprawnień');
}

function formatujKlase($klasa) {
    return preg_replace_callback('/^(\d+)([a-zA-Z])([a-zA-Z]?)$/', function($matches) {
        $cyfra = $matches[1]; $litera1 = $matches[2]; $litera2 = $matches[3];
        if ($litera2 === '') return $cyfra . strtolower($litera1);
        return $cyfra . strtoupper($litera1) . strtolower($litera2);
    }, trim((string)$klasa));
}

function renderujIkoneSortowania($kolumna, $aktualny_sort, $aktualny_order) {
    $aktywna = ($aktualny_sort === $kolumna);
    $opacity_gora = $aktywna ? ($aktualny_order === 'ASC' ? '1' : '0.25') : '0.4';
    $opacity_dol  = $aktywna ? ($aktualny_order === 'DESC' ? '1' : '0.25') : '0.4';
    $kolor_styl = $aktywna ? 'color: var(--accent-blue, #0087ff);' : 'color: inherit;';

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" class="ikona-strzalki" style="width: 15px; height: 15px; min-width: 15px; max-width: 15px; max-height: 15px; flex-shrink: 0; display: inline-block; vertical-align: middle; margin-left: 4px; transform: translateY(-0.75px); ' . $kolor_styl . '">
  <path d="M16.0686 15H7.9313C7.32548 15 7.02257 15 6.88231 15.1198C6.76061 15.2238 6.69602 15.3797 6.70858 15.5393C6.72305 15.7232 6.93724 15.9374 7.36561 16.3657L11.4342 20.4344C11.6323 20.6324 11.7313 20.7314 11.8454 20.7685C11.9458 20.8011 12.054 20.8011 12.1544 20.7685C12.2686 20.7314 12.3676 20.6324 12.5656 20.4344L16.6342 16.3657C17.0626 15.9374 17.2768 15.7232 17.2913 15.5393C17.3038 15.3797 17.2392 15.2238 17.1175 15.1198C16.9773 15 16.6744 15 16.0686 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity: ' . $opacity_dol . ';"/>
  <path d="M7.9313 9.00005H16.0686C16.6744 9.00005 16.9773 9.00005 17.1175 8.88025C17.2393 8.7763 17.3038 8.62038 17.2913 8.46082C17.2768 8.27693 17.0626 8.06274 16.6342 7.63436L12.5656 3.56573C12.3676 3.36772 12.2686 3.26872 12.1544 3.23163C12.054 3.199 11.9458 3.199 11.8454 3.23163C11.7313 3.26872 11.6323 3.36772 11.4342 3.56573L7.36561 7.63436C6.93724 8.06273 6.72305 8.27693 6.70858 8.46082C6.69602 8.62038 6.76061 8.7763 6.88231 8.88025C7.02257 9.00005 7.32548 9.00005 7.9313 9.00005Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity: ' . $opacity_gora . ';"/>
</svg>';
}

try {
    require_once __DIR__ . '/db.php';

    $wszystkie_gry_status = [];
    $res_gry = $pdo->query("SELECT nazwa_gry, czy_aktywna FROM gry")->fetchAll();
    foreach ($res_gry as $rg) {
        $wszystkie_gry_status[$rg['nazwa_gry']] = (int)$rg['czy_aktywna'];
    }

    $wyniki = [];
    $warunki = [];
    $parametry = [];
    $aktywne_filtry = [];

    if (isset($_GET['filtr_imie']) && !empty($_GET['imie'])) {
        $warunki[] = "u.imie LIKE ?";
        $parametry[] = "%" . trim((string)$_GET['imie']) . "%";
        $aktywne_filtry[] = "Imię: " . htmlspecialchars((string)$_GET['imie']);
    }
    if (isset($_GET['filtr_nazwisko']) && !empty($_GET['nazwisko'])) {
        $warunki[] = "u.nazwisko LIKE ?";
        $parametry[] = "%" . trim((string)$_GET['nazwisko']) . "%";
        $aktywne_filtry[] = "Nazwisko: " . htmlspecialchars((string)$_GET['nazwisko']);
    }
    if (isset($_GET['filtr_klasa']) && !empty($_GET['klasa'])) {
        $warunki[] = "u.klasa LIKE ?";
        $parametry[] = "%" . trim((string)$_GET['klasa']) . "%";
        $aktywne_filtry[] = "Klasa: " . htmlspecialchars((string)$_GET['klasa']);
    }
    if (isset($_GET['filtr_druzyna']) && !empty($_GET['nazwa_druzyny'])) {
        $warunki[] = "u.nazwa_druzyny LIKE ?";
        $parametry[] = "%" . trim((string)$_GET['nazwa_druzyny']) . "%";
        $aktywne_filtry[] = "Drużyna: " . htmlspecialchars((string)$_GET['nazwa_druzyny']);
    }
    if (isset($_GET['filtr_gry']) && !empty($_GET['gra']) && is_array($_GET['gra'])) {
        $placeholders = implode(',', array_fill(0, count($_GET['gra']), '?'));
        $warunki[] = "u.gra IN ($placeholders)";
        foreach ($_GET['gra'] as $g) { $parametry[] = (string)$g; }
        $aktywne_filtry[] = "Gry: " . implode(', ', array_map(fn($x) => htmlspecialchars((string)$x), $_GET['gra']));
    }
    if (isset($_GET['filtr_status']) && isset($_GET['czy_bierze_udzial']) && $_GET['czy_bierze_udzial'] !== '') {
        $warunki[] = "u.czy_bierze_udzial = ?";
        $parametry[] = (int)$_GET['czy_bierze_udzial'];
        $status_txt = ((int)$_GET['czy_bierze_udzial'] === 1) ? 'Tylko aktywni' : 'Tylko wycofani';
        $aktywne_filtry[] = "Status: " . $status_txt;
    }

    $dozwolone_kolumny = [
        'imie' => 'u.imie',
        'nazwisko' => 'u.nazwisko',
        'klasa' => 'u.klasa',
        'gra' => 'u.gra',
        'nazwa_druzyny' => 'u.nazwa_druzyny',
        'czy_bierze_udzial' => 'u.czy_bierze_udzial',
    ];
    $sort_key = (isset($_GET['sort']) && array_key_exists($_GET['sort'], $dozwolone_kolumny)) ? $_GET['sort'] : 'nazwisko';
    $sort_sql = $dozwolone_kolumny[$sort_key] ?? 'u.nazwisko';
    $order = (isset($_GET['order']) && strtoupper((string)$_GET['order']) === 'DESC') ? 'DESC' : 'ASC';

    $sql = "SELECT DISTINCT u.imie, u.nazwisko, u.klasa, u.gra, u.nazwa_druzyny, u.czy_bierze_udzial
            FROM uczestnicy u
            LEFT JOIN gry g ON u.gra = g.nazwa_gry
            WHERE u.czy_pomaga = 0 AND g.czy_aktywna = 1";
    if (count($warunki) > 0) {
        $sql .= " AND " . implode(" AND ", $warunki);
    }
    $sql .= " ORDER BY " . $sort_sql . " " . $order;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametry);
    $wyniki = $stmt->fetchAll();
} catch (Throwable $e) {
    http_response_code(200);
    exit('WYJĄTEK: ' . htmlspecialchars($e->getMessage()) . ' w ' . htmlspecialchars($e->getFile()) . ':' . (int)$e->getLine());
}
?>
<style>
  .gra-wycofana {
    text-decoration: line-through;
    opacity: 0.6;
  }
  th.sortable {
    cursor: pointer;
    user-select: none;
    transition: background 0.2s;
    white-space: nowrap;
  }
  th.sortable:hover {
    background: rgba(0, 135, 255, 0.3) !important;
  }
</style>

<section class="table-wrapper" aria-label="Wyniki wyszukiwania uczestników" style="max-width: 650px; width: 100%; box-sizing: border-box; margin-top: 20px;">
  <?php if (!empty($aktywne_filtry)): ?>
  <aside class="print-filters-info" aria-label="Zastosowane filtry wyszukiwania" style="display: none; margin-bottom: 15px; font-size: 10pt; border-bottom: 1px solid #333; padding-bottom: 8px;">
    <strong style="display: block; margin-bottom: 4px;">Zastosowane filtry wyszukiwania:</strong>
    <ul class="print-filters-list">
      <?php foreach ($aktywne_filtry as $filtr): ?>
        <li><?php echo $filtr; ?></li>
      <?php endforeach; ?>
    </ul>
  </aside>
  <?php endif; ?>

  <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
    <h3 style="margin: 0;">Wyniki wyszukiwania (<?php echo count($wyniki); ?>)</h3>
    <button type="button" class="btn-pdf no-print btn-eksport-pdf">Eksportuj do PDF</button>
  </header>

  <div style="width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; margin-top: 10px;">
    <table style="width: 100%; min-width: 500px;">
      <thead>
        <tr>
          <th class="sortable" onclick="zmienSortowanie('imie')">Imię <?php echo renderujIkoneSortowania('imie', $sort_key, $order); ?></th>
          <th class="sortable" onclick="zmienSortowanie('nazwisko')">Nazwisko <?php echo renderujIkoneSortowania('nazwisko', $sort_key, $order); ?></th>
          <th class="sortable" onclick="zmienSortowanie('klasa')">Klasa <?php echo renderujIkoneSortowania('klasa', $sort_key, $order); ?></th>
          <th class="sortable" onclick="zmienSortowanie('gra')">Gra <?php echo renderujIkoneSortowania('gra', $sort_key, $order); ?></th>
          <th class="sortable" onclick="zmienSortowanie('nazwa_druzyny')">Drużyna <?php echo renderujIkoneSortowania('nazwa_druzyny', $sort_key, $order); ?></th>
          <th class="sortable" onclick="zmienSortowanie('czy_bierze_udzial')">Status <?php echo renderujIkoneSortowania('czy_bierze_udzial', $sort_key, $order); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($wyniki) > 0): ?>
          <?php foreach ($wyniki as $w):
              $druzyna_txt = (strpos((string)$w['gra'], '(1v1)') !== false) ? '- indywidualnie -' : htmlspecialchars((string)$w['nazwa_druzyny']);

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
              <td><?php echo $w['czy_bierze_udzial'] ? '<span style="color:#00ff87;">Aktywny</span>' : '<span style="color:#ff0087;">Wycofany</span>'; ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align: center; color: rgba(255,235,215,0.6);">Brak wyników spełniających kryteria wyszukiwania.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>