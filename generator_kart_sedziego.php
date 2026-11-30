<?php
require_once __DIR__ . '/auth_check.php';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Generator kart dla sędziego</title>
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

    nav {
      max-width: 1120px;
      margin: 0 auto 20px auto;
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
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
      flex-direction: column;
      align-items: center;
      gap: 20px;
      background: transparent;
      border: 0;
      box-shadow: none;
    }

    .card-section-title {
      text-align: center;
      margin-top: 8px;
    }

    .card-divider {
      width: 100%;
      max-width: 540px;
      margin: 12px 0;
    }

    .referee-card,
    .referee-card * {
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }

    .referee-card {
      width: 100%;
      max-width: 540px;
      background: #ffffff;
      color: #000000;
      border: 0;
      box-shadow: none;
      padding: 16px 24px 20px 24px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    h1.card-title {
      font-size: 1.85rem;
      font-weight: 900;
      text-transform: uppercase;
      text-align: center;
      margin-bottom: 6px;
      line-height: 1.1;
      color: #000000;
      background: #ffffff;
    }

    h3.card-title {
      font-size: 1.05rem;
      font-weight: 800;
      text-transform: uppercase;
      text-align: center;
      margin-bottom: 14px;
      line-height: 1.2;
      color: #000000;
      background: #ffffff;
    }

    .vs-row {
      width: 100%;
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: end;
      gap: 12px;
      margin-bottom: 18px;
      background: #ffffff;
    }

    .vs-box {
      height: 30px;
      background: #ffffff;
      border: 0;
      border-bottom: 4px dotted #000000;
    }

    .vs-label {
      font-size: 1.3rem;
      font-weight: 900;
      text-transform: lowercase;
      line-height: 1;
      color: #000000;
      background: #ffffff;
      transform: translateY(4px);
    }

    .score-table {
      width: 100%;
      border-collapse: collapse;
      border: 4px solid #000000;
      table-layout: fixed;
      background: #ffffff;
    }

    .score-table thead,
    .score-table tbody,
    .score-table tr,
    .score-table th,
    .score-table td {
      background: #ffffff !important;
      background-color: #ffffff !important;
      color: #000000 !important;
      border: 4px solid #000000 !important;
    }

    .score-table th,
    .score-table td {
      text-align: left;
      padding: 5px 10px;
      vertical-align: middle;
      font-weight: 800;
    }

    .score-table thead th {
      height: 76px;
      padding: 0;
      text-transform: uppercase;
    }

    .diag-cell {
      position: relative;
      background: #ffffff !important;
      overflow: hidden;
    }

    .diag-svg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
    }

    .diag-top-right {
      position: relative;
      z-index: 1;
      display: block;
      text-align: right;
      padding: 8px 8px 0 0;
      font-size: 0.92rem;
      font-weight: 900;
      color: #000000;
      transform: translateY(-4px);
    }

    .diag-bottom-left {
      position: relative;
      z-index: 1;
      display: block;
      text-align: left;
      padding: 0 0 8px 10px;
      font-size: 0.92rem;
      font-weight: 900;
      color: #000000;
      transform: translateY(8px);
    }

    .round-label-cell {
      width: 34%;
      height: 80px;
      font-size: 1.08rem;
      font-weight: 900;
      text-transform: uppercase;
    }

    .round-score-cell {
      width: 33%;
      height: 80px;
    }

    .sum-label-cell {
      height: 44px;
      font-size: 1.08rem;
      font-weight: 900;
      text-transform: uppercase;
    }

    .sum-score-cell {
      height: 44px;
    }

    .sign-wrap {
      width: 100%;
      display: flex;
      justify-content: flex-end;
      margin-top: 30px;
      background: #ffffff;
    }

    .sign-block {
      width: 58%;
      text-align: center;
      background: #ffffff;
    }

    .sign-line {
      border-bottom: 4px dotted #000000;
      height: 4px;
      margin-bottom: 6px;
    }

    .sign-text {
      font-size: 1.08rem;
      font-weight: 800;
      color: #000000;
    }

    @media print {
      @page {
        size: A4 portrait;
        margin: 25.4mm;
      }

      body {
        background: #ffffff !important;
        color: #000000 !important;
        padding: 0 !important;
        margin: 0 !important;
      }

      .top-bar,
      nav,
      .icons-credit,
      .card-section-title,
      .card-divider {
        display: none !important;
      }

      main {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        gap: 12mm !important;
        background: #ffffff !important;
        border: 0 !important;
        box-shadow: none !important;
      }

      body.print-druzyny #karta-indywidualni,
      body.print-indywidualni #karta-druzyny {
        display: none !important;
      }

      .referee-card {
        width: 100% !important;
        max-width: 540px !important;
        break-inside: avoid;
        page-break-inside: avoid;
        background: #ffffff !important;
        color: #000000 !important;
        border: 0 !important;
        box-shadow: none !important;
        padding: 4mm 0 !important;
      }

      .vs-row {
        margin-bottom: 6mm !important;
      }

      .vs-box {
        background: #ffffff !important;
        border: 0 !important;
        border-bottom: 4px dotted #000000 !important;
      }

      .score-table {
        width: 100% !important;
      }

      .score-table thead th {
        height: 24mm !important;
      }

      .round-label-cell,
      .round-score-cell {
        height: 29mm !important;
      }

      .sum-label-cell,
      .sum-score-cell {
        height: 16mm !important;
      }

      .sign-wrap {
        margin-top: 9mm !important;
      }

      .sign-line {
        border-bottom: 4px dotted #000000 !important;
        height: 4px !important;
      }

      .score-table,
      .score-table thead,
      .score-table tbody,
      .score-table tr,
      .score-table th,
      .score-table td {
        background: #ffffff !important;
        background-color: #ffffff !important;
        color: #000000 !important;
        border: 4px solid #000000 !important;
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

  <nav>
    <button type="button" class="btn" onclick="drukujKarte('druzyny')">Drukuj kartę dla drużyn</button>
    <button type="button" class="btn" onclick="drukujKarte('indywidualni')">Drukuj kartę dla uczestników indywidualnych</button>
  </nav>

  <main>
    <h3 class="card-section-title">Dla drużyn</h3>
    <article id="karta-druzyny" class="referee-card">
      <h1 class="card-title">KARTA DLA SĘDZIEGO</h1>
      <h3 class="card-title">Pojedynek drużyn</h3>

      <div class="vs-row">
        <div class="vs-box"></div>
        <div class="vs-label">vs</div>
        <div class="vs-box"></div>
      </div>

      <table class="score-table">
        <thead>
          <tr>
            <th class="diag-cell">
              <svg class="diag-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
                <line x1="0" y1="0" x2="100" y2="100" stroke="#000000" stroke-width="4" vector-effect="non-scaling-stroke" />
              </svg>
              <span class="diag-top-right">DRUŻYNA</span>
              <span class="diag-bottom-left">RUNDA</span>
            </th>
            <th></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="round-label-cell">RUNDA 1</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="round-label-cell">RUNDA 2</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="round-label-cell">RUNDA 3</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="sum-label-cell">SUMA</td>
            <td class="sum-score-cell"></td>
            <td class="sum-score-cell"></td>
          </tr>
        </tbody>
      </table>

      <div class="sign-wrap">
        <div class="sign-block">
          <div class="sign-line"></div>
          <div class="sign-text">Data i podpis sędziego</div>
        </div>
      </div>
    </article>

    <hr class="card-divider">

    <h3 class="card-section-title">Dla uczestników indywidualnych</h3>
    <article id="karta-indywidualni" class="referee-card">
      <h1 class="card-title">KARTA DLA SĘDZIEGO</h1>
      <h3 class="card-title">Pojedynek uczestników indywidualnych</h3>

      <div class="vs-row">
        <div class="vs-box"></div>
        <div class="vs-label">vs</div>
        <div class="vs-box"></div>
      </div>

      <table class="score-table">
        <thead>
          <tr>
            <th class="diag-cell">
              <svg class="diag-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
                <line x1="0" y1="0" x2="100" y2="100" stroke="#000000" stroke-width="4" vector-effect="non-scaling-stroke" />
              </svg>
              <span class="diag-top-right">UCZESTNIK</span>
              <span class="diag-bottom-left">RUNDA</span>
            </th>
            <th></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="round-label-cell">RUNDA 1</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="round-label-cell">RUNDA 2</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="round-label-cell">RUNDA 3</td>
            <td class="round-score-cell"></td>
            <td class="round-score-cell"></td>
          </tr>
          <tr>
            <td class="sum-label-cell">SUMA</td>
            <td class="sum-score-cell"></td>
            <td class="sum-score-cell"></td>
          </tr>
        </tbody>
      </table>

      <div class="sign-wrap">
        <div class="sign-block">
          <div class="sign-line"></div>
          <div class="sign-text">Data i podpis sędziego</div>
        </div>
      </div>
    </article>
  </main>

  <script>
    function drukujKarte(typ) {
      document.body.classList.remove('print-druzyny', 'print-indywidualni');
      if (typ === 'druzyny') {
        document.body.classList.add('print-druzyny');
      } else if (typ === 'indywidualni') {
        document.body.classList.add('print-indywidualni');
      }

      const wyczysc = () => {
        document.body.classList.remove('print-druzyny', 'print-indywidualni');
        window.removeEventListener('afterprint', wyczysc);
      };

      window.addEventListener('afterprint', wyczysc);
      window.print();
    }
  </script>
</body>
</html>