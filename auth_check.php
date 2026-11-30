<?php
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.gc_probability', '0');
session_set_cookie_params(28800);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$ma_sesje_admin = isset($_SESSION['zalogowany_admin']) && trim((string)$_SESSION['zalogowany_admin']) !== '';
$ma_sesje_sedzia = isset($_SESSION['zalogowany_sedzia']) && trim((string)$_SESSION['zalogowany_sedzia']) !== '';
$biezacy_plik = basename((string)($_SERVER['PHP_SELF'] ?? ''));

// Sędzia bez sesji admina ma dostęp wyłącznie do drabinka.php
if ($ma_sesje_sedzia && !$ma_sesje_admin && $biezacy_plik !== 'drabinka.php') {
    if (!empty($json_auth)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Dostęp wyłącznie do panelu sędziego w drabinka.php'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header("Location: drabinka.php");
    exit;
}

$czy_autoryzowany = !empty($json_auth)
    ? ($ma_sesje_admin || $ma_sesje_sedzia)
    : ($ma_sesje_admin || ($ma_sesje_sedzia && $biezacy_plik === 'drabinka.php'));

if (!$czy_autoryzowany) {
    if (!empty($json_auth)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Brak autoryzacji'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $biezaca_strona = basename((string)$_SERVER['PHP_SELF']);

    if (!empty($_SERVER['QUERY_STRING'])) {
        $biezaca_strona .= '?' . $_SERVER['QUERY_STRING'];
    }

    header("Location: admin.php?redirect=" . urlencode($biezaca_strona));
    exit;
}