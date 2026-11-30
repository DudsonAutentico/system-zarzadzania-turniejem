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

$czy_glowny_admin = false;
if ($ma_sesje_admin) {
    $login_admina = trim((string)$_SESSION['zalogowany_admin']);
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->prepare("SELECT id FROM administratorzy WHERE login = ? LIMIT 1");
        $stmt->execute([$login_admina]);
        $admin_id = $stmt->fetchColumn();
        $czy_glowny_admin = ($admin_id !== false && (int)$admin_id === 1);
    } elseif (isset($link) && $link instanceof mysqli) {
        $stmt = $link->prepare("SELECT id FROM administratorzy WHERE login = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $login_admina);
            $stmt->execute();
            $stmt->bind_result($admin_id);
            if ($stmt->fetch()) {
                $czy_glowny_admin = ((int)$admin_id === 1);
            }
            $stmt->close();
        }
    }
}

// Sędzia bez sesji admina nie ma dostępu do widoków administracyjnych
if ($ma_sesje_sedzia && !$ma_sesje_admin && $biezacy_plik === 'admin.php') {
    if (!empty($json_auth)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Brak uprawnień administratora'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header("Location: gry.php");
    exit;
}

$czy_autoryzowany = $ma_sesje_admin || $ma_sesje_sedzia;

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
