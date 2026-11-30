# System zarządzania turniejem

Aplikacja w PHP + MySQL (PDO) do obsługi turniejów, gier, sędziów, administratorów, formularza zgłoszeniowego oraz generowania/aktualizacji arkuszy i drabinek (faza grupowa / lista 1v1 oraz faza pucharowa Top 4 / Top 8), przygotowana z myślą o wdrożeniu na hostingu **InfinityFree**. Wszystkie pliki znajdują się w jednym katalogu.

## Zawartość katalogu

Wszystkie pliki znajdują się w jednym katalogu:
- `db.php` — połączenie z bazą danych przez PDO (`utf8mb4`).
- `baza.sql` (lub `turniej.sql`) — struktura tabel bazy danych (`InnoDB`, `utf8mb4`) bez poleceń `CREATE DATABASE` oraz `USE` (`administratorzy`, `gry`, `rejestracje_adminow`, `uczestnicy`).
- `install.php` — jednorazowy skrypt importujący strukturę z pliku SQL (z blokadą, gdy tabele już istnieją, oraz próbą samoczynnego usunięcia po zakończeniu).
- `auth_check.php` — kontrola sesji, podział ról (administrator / sędzia) oraz obsługa głównego administratora (`id = 1`).
- Pozostałe pliki aplikacji (m.in. formularz zgłoszeniowy `index.php`, panel logowania/administracji, `gry.php`, `drabinka.php` oraz generator arkusza turniejowego) — trzymane razem w tym samym katalogu.

## Utworzenie konta na InfinityFree

- Wejdź na stronę rejestracji InfinityFree: https://dash.infinityfree.com/register.
- Utwórz konto i potwierdź adres e-mail zgodnie z instrukcją w panelu.
- Po zalogowaniu do panelu InfinityFree przejdź do konfiguracji swojej darmowej subdomeny i bazy danych.

## Dodanie subdomeny (bez opłat)

- **Krok 1:** W panelu InfinityFree przejdź do sekcji **Add Domain** -> **Add Subdomain** (korzystaj wyłącznie z darmowej subdomeny, bez płatnych domen).
- **Krok 2:** Wpisz nazwę swojej subdomeny (np. `tgk-imie-nazwisko`) i wybierz darmową domenę (np. `infinityfree.me`).
- **Krok 3:** Zatwierdź dodanie subdomeny, aby utworzył się dla niej katalog na serwerze.

## Import plików

- **Krok 1:** W sekcji `MANAGE TWOJASUBDOMENA.INFINITYFREE.ME` (np. `MANAGE TGK-IMIE-NAZWISKO.INFINITYFREE.ME`) znajdź `Files` i kliknij.
- **Krok 2:** Pojawią się opcje `File Manager` i `FTP Details`. Kliknij `File Manager`.
- **Krok 3:** Na stronie w nowej karcie znajdź folder ze swoją subdomeną i kliknij go.
- **Krok 4:** Kliknij folder `htdocs`, który się tam pojawi.
- **Krok 5:** Kliknij `Upload Files` i wybierz lub upuść pliki aplikacji.

## Uruchomienie na InfinityFree (kolejność musi być zachowana)

1. **Baza danych:**
   - Zaloguj się do panelu InfinityFree (jeśli nie masz jeszcze konta, najpierw wykonaj kroki z sekcji *Utworzenie konta na InfinityFree*).
   - Sprawdź w sekcji **MySQL Connection Details** wartości `MySQL Hostname` (`sqlXXX...`), `MySQL Username` (`if0_XXXXXXXX`) oraz hasło do bazy.
   - W sekcji **List of MySQL Databases** sprawdź bazę `if0_XXXXXXXX_turniej`. Jeśli jej nie ma, kliknij **Create Database** i wpisz w pole nazwy `turniej`.

2. **Konfiguracja `db.php`:**
   - Wpisz swoje dane dostępowe do bazy w zmiennych `$host`, `$user`, `$pass` oraz `$db` i połącz się przez PDO z kodowaniem `utf8mb4`.

   Przykład:
   ```php
   <?php
   $host = 'sqlXXX.infinityfree.com';
   $user = 'if0_XXXXXXXX';
   $pass = 'HASŁO Z MYSQL PASSWORD';
   $db   =$user . '_turniej';

   $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
   $options = [
       PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
       PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
       PDO::ATTR_EMULATE_PREPARES   => false,
   ];

   $pdo = new PDO($dsn,$user, $pass,$options);
   ?>