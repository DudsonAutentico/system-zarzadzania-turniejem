<?php
// Jednorazowy skrypt instalacyjny dla bazy z pliku turniej.sql.
// Po udanym imporcie próbuje usunąć sam siebie z serwera.

require_once __DIR__ . '/db.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Brak aktywnego połączenia PDO ($pdo) z pliku db.php.');
}

$pdo->exec("SET NAMES utf8mb4");

$expectedTables = [
    'administratorzy',
    'gry',
    'rejestracje_adminow',
    'uczestnicy',
];

// 1. Blokada, jeśli tabele z projektu już istnieją w bazie
try {
    $existingTables = [];
    $stmt = $pdo->query("SHOW TABLES");
    if ($stmt !== false) {
        $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    $foundTables = array_values(array_intersect($expectedTables, $existingTables));
    if (!empty($foundTables)) {
        http_response_code(409);
        exit(
            'Instalacja zablokowana: w bazie istnieją już tabele projektu (' .
            htmlspecialchars(implode(', ', $foundTables), ENT_QUOTES, 'UTF-8') .
            '). Jeśli to niepotrzebny plik, usuń install.php z serwera.'
        );
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Nie udało się sprawdzić stanu bazy danych.');
}

// 2. Wczytanie i przygotowanie zapytań z turniej.sql
$sqlFile = __DIR__ . '/turniej.sql';
if (!is_file($sqlFile)) {
    http_response_code(404);
    exit('Nie znaleziono pliku turniej.sql.');
}

$sqlContent = file_get_contents($sqlFile);
if ($sqlContent === false || trim($sqlContent) === '') {
    http_response_code(500);
    exit('Plik turniej.sql jest pusty lub nie udało się go odczytać.');
}

// Usuń komentarze blokowe /* ... */ oraz komentarze liniowe -- i #
$cleanSql = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
if ($cleanSql === null) {
    $cleanSql = $sqlContent;
}

$lines = preg_split('/\R/', $cleanSql) ?: [];
$cleanLines = [];
foreach ($lines as $line) {
    $trimmed = ltrim($line);
    if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
        continue;
    }
    $cleanLines[] = $line;
}
$cleanSql = implode("\n", $cleanLines);

$statements = array_filter(
    array_map('trim', explode(';', $cleanSql)),
    static fn(string $stmt): bool => $stmt !== ''
);

if (empty($statements)) {
    http_response_code(500);
    exit('Brak poprawnych zapytań SQL do wykonania w turniej.sql.');
}

// 3. Wykonanie zapytań tworzących strukturę
try {
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Błąd podczas importu bazy: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

// 4. Próba samoczynnego usunięcia skryptu po udanym imporcie
$deleted = @unlink(__FILE__);

if ($deleted) {
    echo 'Baza danych została zaimportowana pomyślnie, a plik install.php został automatycznie usunięty.';
} else {
    echo 'Baza danych została zaimportowana pomyślnie, ale serwer nie pozwolił automatycznie usunąć install.php — usuń ten plik ręcznie z panelu/FTP.';
}