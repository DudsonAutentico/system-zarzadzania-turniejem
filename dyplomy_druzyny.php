<?php
require_once __DIR__ . '/db.php';

$aktywneGry = [];

try {
    $stmt = $pdo->query("SELECT id, nazwa_gry FROM gry WHERE czy_aktywna = 1 AND nazwa_gry NOT LIKE '%(1%' ORDER BY nazwa_gry ASC");
    $aktywneGry = $stmt->fetchAll();
} catch (\Throwable $e) {
    $aktywneGry = [];
}

function znajdzLogoSzkolyWKatalogu(string $katalog): string
{
    $dozwoloneRozszerzenia = ['svg', 'png', 'webp', 'jpg', 'jpeg', 'gif'];
    $pliki = @scandir($katalog);

    if (!is_array($pliki)) {
        return '';
    }

    $pasujace = [];
    foreach ($pliki as $nazwaPliku) {
        if ($nazwaPliku === '.' || $nazwaPliku === '..' || strtolower($nazwaPliku) === 'tgk_logo.svg') {
            continue;
        }

        $pelnaSciezka = rtrim($katalog, '/\\') . '/' . $nazwaPliku;
        if (!is_file($pelnaSciezka) || !is_readable($pelnaSciezka)) {
            continue;
        }

        $rozszerzenie = strtolower(pathinfo($pelnaSciezka, PATHINFO_EXTENSION));
        if (!in_array($rozszerzenie, $dozwoloneRozszerzenia, true)) {
            continue;
        }

        $pasujace[] = $nazwaPliku;
    }

    // Najpierw pliki z "logo" lub "ckziu" w nazwie, jeśli są — inaczej pierwszy plik graficzny
    usort($pasujace, static function (string $a, string $b): int {
        $aWazne = (bool)preg_match('/logo|ckziu/i', $a);
        $bWazne = (bool)preg_match('/logo|ckziu/i', $b);
        if ($aWazne === $bWazne) {
            return strnatcasecmp($a, $b);
        }
        return $aWazne ? -1 : 1;
    });

    $wybrany = $pasujace[0] ?? '';
    if ($wybrany === '') {
        return '';
    }

    $pelnaSciezka = rtrim($katalog, '/\\') . '/' . $wybrany;
    $rozszerzenie = strtolower(pathinfo($pelnaSciezka, PATHINFO_EXTENSION));

    if ($rozszerzenie === 'svg') {
        return rawurlencode($wybrany);
    }

    $dane = @file_get_contents($pelnaSciezka);
    if ($dane === false) {
        return '';
    }

    $mime = 'image/' . ($rozszerzenie === 'jpg' ? 'jpeg' : $rozszerzenie);
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $wykryty = finfo_file($finfo, $pelnaSciezka);
            finfo_close($finfo);
            if (is_string($wykryty) && $wykryty !== '') {
                $mime = $wykryty;
            }
        }
    }

    return 'data:' . $mime . ';base64,' . base64_encode($dane);
}

$logoSzkolySrc = znajdzLogoSzkolyWKatalogu(__DIR__);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generator dyplomów - pojedynek drużyn</title>
    <link rel="shortcut icon" href="tgk_favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="styl.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:ital,wght@0,400;0,600;0,700;0,800;1,400;1,600;1,700;1,800&display=swap');

        * {
            font-family: 'Barlow Semi Condensed', sans-serif;
            font-style: italic;
            box-sizing: border-box;
            text-transform: uppercase;
        }

        body {
            background: radial-gradient(circle farthest-corner at center, rgb(0, 40, 80), rgb(0, 20, 40)) no-repeat center center fixed;
            background-size: cover;
            color: rgb(255, 235, 215);
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .controls {
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .btn-akcja,
        .select-gra {
            background: rgba(0, 135, 255, 0.2);
            border: 1px solid rgba(0, 135, 255, 0.4);
            color: #0087ff;
            padding: 10px 16px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11pt;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.25s ease, color 0.25s ease;
            outline: none;
        }

        .btn-akcja:hover {
            background: #0087ff;
            color: rgb(0, 20, 40);
        }

        .select-gra option {
            background: rgb(0, 20, 40);
            color: rgb(255, 235, 215);
        }

        #wybor-daty {
            display: none;
            background: rgb(235, 235, 235);
            color: rgb(2, 24, 46);
            border: 1px solid rgba(0, 135, 255, 0.6);
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 11pt;
            font-weight: 700;
            font-style: normal;
            outline: none;
        }

        #wybor-daty.widoczny {
            display: inline-block;
        }

        #dyplom-kontener {
            width: 210mm;
            height: 297mm;
            background: radial-gradient(circle farthest-corner at center, rgb(235, 235, 235), rgb(215, 215, 215)) no-repeat center center;
            background-size: cover;
            color: rgb(2, 24, 46);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 28px 44px 32px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        }

        .gora-dyplomu {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
        }

        .dol-dyplomu {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 100%;
        }

        #tgk {
            display: block;
            background: radial-gradient(circle farthest-corner at center, rgb(0, 40, 80), rgb(0, 20, 40)) no-repeat center center;
            background-size: cover;
            padding: 12px 18px;
            margin-bottom: 18px;
            border-radius: 10px;
            max-width: 100%;
            height: auto;
        }

        h1.tytul-dyplomu {
            font-weight: 800;
            font-size: 42pt;
            line-height: 1.05;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 4px 0 22px;
        }

        h3 {
            font-weight: 800;
            font-size: 14.5pt;
            line-height: 1.25;
            margin: 10px 0 4px;
            text-transform: uppercase;
        }

        .linia-wpisu {
            border: none;
            border-bottom: 2px dotted rgb(2, 24, 46);
            width: 82%;
            min-height: 36px;
            margin: 6px auto 18px;
            font-size: 17pt;
            font-weight: 700;
            text-align: center;
            outline: none;
        }

        .linia-wpisu:empty::before,
        .krotka-linia:empty::before,
        .nazwa-gry:empty::before {
            content: attr(data-placeholder);
            opacity: 0.45;
        }

        .wiersz-udzialu {
            display: flex;
            justify-content: center;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 10px;
            width: 100%;
            margin: 14px 0 12px;
        }

        .wiersz-udzialu h3 {
            margin: 0;
        }

        .krotka-linia {
            border-bottom: 2px dotted rgb(2, 24, 46);
            min-width: 78px;
            padding: 0 6px;
            font-size: 15pt;
            font-weight: 700;
            text-align: center;
            outline: none;
        }

        h1.nazwa-gry {
            font-weight: 800;
            font-size: 32pt;
            line-height: 1.15;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 14px 0 12px;
            min-height: 42pt;
            width: 90%;
            outline: none;
            word-break: break-word;
        }

        .logo-szkoly {
            margin-top: 6px;
            max-width: 100%;
            max-height: 110px;
            width: auto;
            height: auto;
            object-fit: contain;
        }

        .podpis-dyrektora {
            margin-top: 26px;
            margin-bottom: 34px;
            font-size: 15pt;
            font-weight: 800;
            text-transform: uppercase;
        }

        .stopka-data {
            margin-top: 8px;
            font-weight: 800;
            font-size: 14.5pt;
            text-transform: uppercase;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                min-height: auto;
            }

            .controls {
                display: none !important;
            }

            #dyplom-kontener {
                box-shadow: none !important;
                width: 210mm !important;
                height: 297mm !important;
                page-break-after: avoid;
                break-inside: avoid;
            }

            .linia-wpisu:empty::before,
            .krotka-linia:empty::before,
            .nazwa-gry:empty::before {
                content: none !important;
            }
        }
    </style>
</head>
<body>
<div class="icons-credit">Icons by Dazzle UI</div>

<p><a style="text-transform: none;" href="admin.php"><svg class="ikona-strzalki" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M5 12H19M5 12L11 6M5 12L11 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg> Powrót do panelu</a></p>
    <div class="controls">
        <select id="wybor-gry" class="select-gra" onchange="ustawGreZListy(this.value)">
            <option value="">Wybierz aktywną grę</option>
            <?php foreach ($aktywneGry as $gra): ?>
                <option value="<?= htmlspecialchars((string)$gra['nazwa_gry'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string)$gra['nazwa_gry'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="btn-akcja" onclick="dodajLogoSzkoly()">Dodaj logo szkoły</button>
        <input type="file" id="plik-logo-szkoly" accept="image/*" style="display: none;" onchange="zmienLogoSzkoly(this)">
        <button type="button" class="btn-akcja" onclick="ustawMiejscowosc()">Ustaw miejscowość</button>
        <button type="button" class="btn-akcja" onclick="ustawDate()">Ustaw datę</button>
        <input type="date" id="wybor-daty" value="2026-11-30" onchange="zastosujWybranaDate(this.value)">
        <button type="button" class="btn-akcja" onclick="eksportujDoPNG()">Pobierz jako PNG</button>
    </div>

    <div id="dyplom-kontener">
        <div class="gora-dyplomu">
            <img id="tgk" src="tgk_logo.svg" alt="Andrzejkowy Turniej Gier Komputerowych" width="300">
            <h1 class="tytul-dyplomu">DYPLOM</h1>

            <h3>DLA</h3>
            <div class="linia-wpisu" contenteditable="false" data-placeholder=""></div>

            <h3>Z DRUŻYNY</h3>
            <div class="linia-wpisu" contenteditable="false" data-placeholder=""></div>

            <div class="wiersz-udzialu">
                <h3>ZA</h3>
                <span class="krotka-linia" contenteditable="false" data-placeholder=""></span>
                <h3>MIEJSCE W POJEDYNKU DRUŻYN W GRZE</h3>
            </div>

            <h1 id="nazwa-gry-dyplom" class="nazwa-gry" contenteditable="false" data-placeholder="Nazwa gry" onblur="oczyszczajNazweGry()"></h1>
        </div>

        <div class="dol-dyplomu">
            <img id="logo-szkoly" class="logo-szkoly" src="<?= htmlspecialchars($logoSzkolySrc, ENT_QUOTES, 'UTF-8') ?>" alt="Logo szkoły" width="380">
            <h3 class="podpis-dyrektora">DYREKTOR</h3>
        </div>
        <div class="stopka-data">
            <span id="miejscowosc-dyplomu">ŚRODA WIELKOPOLSKA</span>, <span id="data-dyplomu">30 LISTOPADA 2026</span>
        </div>
    </div>

    <script>
        const MIESIACE_DOPELNIACZ = [
            'STYCZNIA', 'LUTEGO', 'MARCA', 'KWIETNIA', 'MAJA', 'CZERWCA',
            'LIPCA', 'SIERPNIA', 'WRZEŚNIA', 'PAŹDZIERNIKA', 'LISTOPADA', 'GRUDNIA'
        ];

        function formatujPolskaDate(dataObiekt) {
            const dzien = dataObiekt.getDate();
            const miesiac = MIESIACE_DOPELNIACZ[dataObiekt.getMonth()];
            const rok = dataObiekt.getFullYear();
            return `${dzien} ${miesiac} ${rok}`;
        }

        function usunDopisekWNawiasie(nazwa) {
            return String(nazwa || '')
                .replace(/\s*\([^)]*\)/g, '')
                .replace(/\s{2,}/g, ' ')
                .trim();
        }

        function ustawGreZListy(nazwaGry) {
            const elementGry = document.getElementById('nazwa-gry-dyplom');
            const oczyszczona = usunDopisekWNawiasie(nazwaGry);
            elementGry.textContent = oczyszczona ? oczyszczona.toUpperCase() : '';
        }

        function oczyszczajNazweGry() {
            const elementGry = document.getElementById('nazwa-gry-dyplom');
            const oczyszczona = usunDopisekWNawiasie(elementGry.textContent);
            elementGry.textContent = oczyszczona ? oczyszczona.toUpperCase() : '';
        }

        function dodajLogoSzkoly() {
            document.getElementById('plik-logo-szkoly').click();
        }

        function zmienLogoSzkoly(inputPlik) {
            const plik = inputPlik.files && inputPlik.files[0];
            if (!plik) return;

            const czytnik = new FileReader();
            czytnik.onload = function (e) {
                document.getElementById('logo-szkoly').src = e.target.result;
            };
            czytnik.readAsDataURL(plik);
        }

        function ustawMiejscowosc() {
            const spanMiejscowosc = document.getElementById('miejscowosc-dyplomu');
            const aktualna = spanMiejscowosc.textContent.trim() || 'ŚRODA WIELKOPOLSKA';
            const nowa = prompt('Podaj miejscowość:', aktualna);

            if (nowa !== null && nowa.trim() !== '') {
                spanMiejscowosc.textContent = nowa.trim().toUpperCase();
            }
        }

        function ustawDate() {
            const inputData = document.getElementById('wybor-daty');
            inputData.classList.toggle('widoczny');
            if (inputData.classList.contains('widoczny')) {
                inputData.focus();
                if (typeof inputData.showPicker === 'function') {
                    inputData.showPicker();
                }
            }
        }

        function zastosujWybranaDate(wartoscISO) {
            if (!wartoscISO) return;
            const [rok, miesiac, dzien] = wartoscISO.split('-').map(Number);
            const dataObiekt = new Date(rok, miesiac - 1, dzien);
            document.getElementById('data-dyplomu').textContent = formatujPolskaDate(dataObiekt);
            document.getElementById('wybor-daty').classList.remove('widoczny');
        }

        function eksportujDoPNG() {
            oczyszczajNazweGry();
            const kontener = document.querySelector('#dyplom-kontener');

            html2canvas(kontener, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ebebeb'
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'dyplom_pojedynek_druzyn.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            });
        }
    </script>
</body>
</html>