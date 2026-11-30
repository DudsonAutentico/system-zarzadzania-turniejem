<?php
// Wymagane posiadanie konta na InfinityFree
// *Dane znajdź w sekcji MySQL Connection Details
$host    = 'sqlXXX.infinityfree.com'; // <- MySQL Hostname (XXX zależy od konta, np. sql111...)*
$user    = 'if0_XXXXXXXX'; // <- MySQL Username*
$pass    = 'twoje_haslo_do_bazy'; // <- MySQL Password*
$db      = $user.'_turniej'; // <- Szukaj w sekcji List of MySQL Databases, a jeśli nie istnieje, kliknij Create Database i w miejsce "db_name" wpisz "turniej"
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit("Błąd połączenia z bazą danych.");
}
?>