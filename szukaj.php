<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db.php';

$dostepne_gry = $pdo->query("SELECT nazwa_gry, czy_aktywna FROM gry ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <title>Wyszukiwarka uczestników</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="styl.css">
  <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
  <script src="skrypt.js"></script>
  <style>
    main {
      width: 100%;
      max-width: 650px;
      box-sizing: border-box;
    }
    .filter-row {
      background: rgba(255, 235, 215, 0.03);
      border: 1px solid rgba(255, 235, 215, 0.1);
      padding: 10px 15px;
      border-radius: 6px;
      margin-bottom: 12px;
      text-align: left;
      display: flex;
      flex-direction: column;
      justify-content: center;
      box-sizing: border-box;
    }
    .filter-label-wrapper {
      display: flex;
      align-items: center;
      gap: 10px;
      cursor: pointer;
      font-weight: 600;
      color: #ffebd7;
      font-size: 10pt;
      user-select: none;
      width: 100%;
      line-height: 1.3;
      position: relative;
      top: 3px;
    }
    .filter-label-wrapper input[type="checkbox"] {
      cursor: pointer;
      width: 16px !important;
      height: 16px !important;
      min-width: 16px;
      min-height: 16px;
      max-width: 16px;
      max-height: 16px;
      margin: 0 !important;
      padding: 0 !important;
      flex-shrink: 0;
      box-sizing: border-box;
      position: relative;
      top: 1px;
    }
    .conditional-input {
      margin-top: 10px;
      display: none;
    }
    .conditional-input.active {
      display: block;
    }
    .search-actions {
      display: flex;
      gap: 10px;
      margin-top: 15px;
      flex-wrap: wrap;
    }
    .search-actions .btn {
      flex: 2 1 160px;
      margin: 0;
    }
    .btn-reset {
      flex: 1 1 120px;
      background: rgba(255, 0, 135, 0.2);
      border: 1px solid rgba(255, 0, 135, 0.4);
      color: #ff0087;
      text-align: center;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 15px;
      font-size: 10pt;
      font-weight: 600;
      border-radius: 4px;
      box-sizing: border-box;
      transition: background 0.2s, color 0.2s;
    }
    .btn-reset:hover, .btn-reset:active {
      background: #ff0087;
      color: rgb(0, 20, 40);
    }
    #wyniki-container {
      width: 100% !important;
      max-width: 100% !important;
      box-sizing: border-box !important;
    }
    #wyniki-container .table-wrapper {
      width: 100% !important;
      max-width: 100% !important;
      overflow-x: auto !important;
      -webkit-overflow-scrolling: touch;
      box-sizing: border-box !important;
      padding: 10px !important;
    }
    #wyniki-container table {
      width: 100% !important;
      max-width: 100% !important;
    }
    @media (max-width: 650px) {
      .filter-row {
        padding: 10px 12px;
        margin-bottom: 10px;
      }
      .search-actions {
        flex-direction: column;
        gap: 8px;
      }
      .search-actions .btn,
      .btn-reset {
        flex: none;
        width: 100%;
      }
    }
  </style>
  <script>
    function toggleInput(checkboxId, containerId, skipSearch = false) {
      const cb = document.getElementById(checkboxId);
      const container = document.getElementById(containerId);
      if (!cb || !container) return;

      if (cb.checked) {
        container.classList.add('active');
      } else {
        container.classList.remove('active');
        const inputs = container.querySelectorAll('input[type="text"], select');
        inputs.forEach(input => {
          if (input.type === 'text') input.value = '';
          if (input.tagName === 'SELECT') input.selectedIndex = 0;
        });
        const checkboxes = container.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(c => c.checked = false);
      }
      if (!skipSearch) {
        wykonajSzukanie();
      }
    }

    function wykonajSzukanie(sortField = '', sortOrder = '') {
      const form = document.getElementById('searchForm');
      const wynikiBox = document.getElementById('wyniki-container');
      if (!form || !wynikiBox) return;

      const formData = new FormData(form);
      const params = new URLSearchParams(formData);

      params.set('cb_imie', document.getElementById('cb_imie').checked ? '1' : '0');
      params.set('cb_nazwisko', document.getElementById('cb_nazwisko').checked ? '1' : '0');
      params.set('cb_klasa', document.getElementById('cb_klasa').checked ? '1' : '0');
      params.set('cb_druzyna', document.getElementById('cb_druzyna').checked ? '1' : '0');
      params.set('cb_gry', document.getElementById('cb_gry').checked ? '1' : '0');
      params.set('cb_status', document.getElementById('cb_status').checked ? '1' : '0');

      if (sortField) {
        params.set('sort', sortField);
        params.set('order', sortOrder);
      } else {
        const currentSort = new URLSearchParams(window.location.search).get('sort');
        const currentOrder = new URLSearchParams(window.location.search).get('order');
        if (currentSort) params.set('sort', currentSort);
        if (currentOrder) params.set('order', currentOrder);
      }

      history.replaceState(null, '', '?' + params.toString());
      wynikiBox.innerHTML = '<p style="text-align:center; opacity:0.7;">Ładowanie wyników...</p>';

      fetch('szukaj_backend.php?' + params.toString(), { cache: 'no-store' })
        .then(async response => {
          const text = await response.text();
          if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${text}`);
          }
          return text;
        })
        .then(html => {
          wynikiBox.innerHTML = html;
        })
        .catch(error => {
          wynikiBox.innerHTML = `<p style="color:#ff0087; text-align:center;">Błąd: ${error.message}</p>`;
        });
    }

    function zmienSortowanie(pole) {
      const currentSort = new URLSearchParams(window.location.search).get('sort');
      const currentOrder = new URLSearchParams(window.location.search).get('order');
      let newOrder = 'ASC';
      if (currentSort === pole && currentOrder === 'ASC') {
        newOrder = 'DESC';
      }
      wykonajSzukanie(pole, newOrder);
    }

    window.addEventListener('DOMContentLoaded', () => {
      const urlParams = new URLSearchParams(window.location.search);

      for (const [key, value] of urlParams.entries()) {
        const elements = document.querySelectorAll(`[name="${key}"], [name="${key}[]"]`);
        elements.forEach(el => {
          if (el.type === 'checkbox') {
            if (el.value === value) el.checked = true;
          } else {
            el.value = value;
          }
        });
      }

      const filterCheckboxes = ['cb_imie', 'cb_nazwisko', 'cb_klasa', 'cb_druzyna', 'cb_gry', 'cb_status'];
      filterCheckboxes.forEach(cbId => {
        const cb = document.getElementById(cbId);
        if (cb) {
          const containerId = 'box_' + cbId.replace('cb_', '');
          if (urlParams.get(cbId) === '1') {
            cb.checked = true;
          }
          toggleInput(cbId, containerId, true);
        }
      });

      const form = document.getElementById('searchForm');
      form.addEventListener('input', () => wykonajSzukanie());
      form.addEventListener('change', () => wykonajSzukanie());

      wykonajSzukanie(urlParams.get('sort') || '', urlParams.get('order') || 'ASC');
    });
  </script>
</head>
<body>
  <div class="icons-credit no-print">Icons by Dazzle UI</div>

  <main>
    <section class="table-wrapper" aria-labelledby="searchHeading" style="max-width: 650px; width: 100%; box-sizing: border-box;">
      <nav aria-label="Nawigacja wyszukiwarki">
        <p><a href="admin.php"><svg class="ikona-strzalki" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M5 12H19M5 12L11 6M5 12L11 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg> Powrót do panelu</a></p>
      </nav>

      <header>
        <h2 id="searchHeading">Wyszukiwarka uczestników</h2>
      </header>

      <form id="searchForm" onsubmit="return false;">
        <input type="hidden" name="szukaj_wyslane" value="1">

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_imie" name="filtr_imie" value="1" onclick="toggleInput('cb_imie', 'box_imie')">
            Filtruj po imieniu
          </label>
          <div id="box_imie" class="conditional-input">
            <input type="text" name="imie" placeholder="Wpisz imię...">
          </div>
        </fieldset>

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_nazwisko" name="filtr_nazwisko" value="1" onclick="toggleInput('cb_nazwisko', 'box_nazwisko')">
            Filtruj po nazwisku
          </label>
          <div id="box_nazwisko" class="conditional-input">
            <input type="text" name="nazwisko" placeholder="Wpisz nazwisko...">
          </div>
        </fieldset>

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_klasa" name="filtr_klasa" value="1" onclick="toggleInput('cb_klasa', 'box_klasa')">
            Filtruj po klasie
          </label>
          <div id="box_klasa" class="conditional-input">
            <input type="text" name="klasa" placeholder="Wpisz klasę...">
          </div>
        </fieldset>

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_druzyna" name="filtr_druzyna" value="1" onclick="toggleInput('cb_druzyna', 'box_druzyna')">
            Filtruj po nazwie drużyny
          </label>
          <div id="box_druzyna" class="conditional-input">
            <input type="text" name="nazwa_druzyny" placeholder="Wpisz nazwę drużyny...">
          </div>
        </fieldset>

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_gry" name="filtr_gry" value="1" onclick="toggleInput('cb_gry', 'box_gry')">
            Filtruj po grach
          </label>
          <div id="box_gry" class="conditional-input">
            <p style="font-size: 9pt; margin-bottom: 8px; color: rgba(255,235,215,0.7);">Zaznacz gry:</p>
            <?php foreach ($dostepne_gry as $g): 
                $dg = $g['nazwa_gry'];
                $czy_aktywna = isset($g['czy_aktywna']) ? (int)$g['czy_aktywna'] : 1;
                $styl_label = ($czy_aktywna === 0) ? 'opacity: 0.5;' : '';
                $styl_span = ($czy_aktywna === 0) ? 'text-decoration: line-through;' : '';
            ?>
              <label style="display:flex; align-items:center; gap:8px; margin-bottom:6px; font-weight:normal; cursor:pointer; font-size: 9.5pt; line-height: 1.3; <?php echo $styl_label; ?>">
                <input type="checkbox" name="gra[]" value="<?php echo htmlspecialchars($dg); ?>" style="width:14px !important; height:14px !important; min-width:14px; min-height:14px; max-width:14px; max-height:14px; margin:0 !important; padding:0 !important; flex-shrink:0; box-sizing:border-box;">
                <span style="<?php echo $styl_span; ?>"><?php echo htmlspecialchars($dg); ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <fieldset class="filter-row">
          <label class="filter-label-wrapper">
            <input type="checkbox" id="cb_status" name="filtr_status" value="1" onclick="toggleInput('cb_status', 'box_status')">
            Filtruj po statusie udziału
          </label>
          <div id="box_status" class="conditional-input">
            <select name="czy_bierze_udzial">
              <option value="1">Tylko aktywni</option>
              <option value="0">Tylko wycofani</option>
            </select>
          </div>
        </fieldset>

        <div class="search-actions">
          <button type="button" class="btn" onclick="wykonajSzukanie()">Szukaj</button>
          <a href="szukaj.php" class="btn-reset">Resetuj filtry</a>
        </div>
      </form>
    </section>

    <section id="wyniki-container" aria-label="Rezultaty wyszukiwania"></section>
  </main>
</body>
</html>