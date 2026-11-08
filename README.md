# HelpDesk

Prosty projekt zaliczeniowy do zgłaszania i obsługi problemów informatycznych. Używa Laravel 12, PHP 8.2+, MariaDB z XAMPP, Eloquent, migracji, sesji, widoków Blade oraz zwykłego HTML i CSS.

Role:
- **USER** — rejestruje konto, dodaje i przegląda własne zgłoszenia (`/my-tickets`).
- **TECHNICIAN** — widzi wszystkie zgłoszenia i zmienia ich status: Nowe, W trakcie, Zamknięte (`/tickets`).
- **ADMIN** — dodaje, przegląda, edytuje i usuwa użytkowników oraz zmienia ich role (`/users`).

## Uruchomienie na Windows

Przygotuj XAMPP z PHP co najmniej 8.2 oraz Composer 2. Dodaj katalog PHP (np. `C:\xampp\php`) do PATH. PHP musi mieć włączone rozszerzenia wymagane przez Laravel, w tym `pdo_mysql`, `mbstring`, `openssl` i `fileinfo`. Do testów na SQLite włącz również `pdo_sqlite`.

1. Uruchom moduł MySQL/MariaDB w XAMPP. Utwórz w phpMyAdmin pustą bazę `wsb_2026_nazwa_grupy`, z kodowaniem `utf8mb4_unicode_ci`. Aby otworzyć phpMyAdmin przez XAMPP, uruchom również Apache; sama aplikacja z `php artisan serve` go nie wymaga.
2. Otwórz terminal w katalogu projektu i skopiuj konfigurację: `Copy-Item .env.example .env` (PowerShell).
3. W `.env` ustaw dane bazy; nazwę zmień zgodnie z oznaczeniem grupy:

   ```dotenv
   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=wsb_2026_nazwa_grupy
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Pozostaw `SESSION_DRIVER=file`, `CACHE_STORE=file` i `QUEUE_CONNECTION=sync`.
4. Zainstaluj zależności poleceniem `composer install`, jeśli nie ma katalogu `vendor`. Następnie wykonaj `php artisan key:generate` i `php artisan migrate`.
5. W lokalnym `.env` wpisz `ADMIN_NAME`, `ADMIN_EMAIL` i `ADMIN_PASSWORD` (własne hasło, minimum 8 znaków). Wartości zawierające spacje zapisz w cudzysłowie. Wykonaj `php artisan db:seed`. Seeder tworzy administratora tylko wtedy, gdy podany e-mail nie istnieje; ponowne wykonanie nie zmienia istniejącego konta ani jego hasła. Po utworzeniu konta usuń wartość `ADMIN_PASSWORD` z `.env`. Nie dodawaj `.env` do Gita.
6. Wykonaj `php artisan serve` i otwórz **http://127.0.0.1:8000**. Zaloguj się jako administrator i dodaj konto technika. Publiczna rejestracja tworzy wyłącznie konta USER. Jeśli na Windows serwer zgłasza błąd nasłuchiwania mimo wolnego portu, spróbuj `php artisan serve --no-reload`.

Projekt może znajdować się poza `htdocs`. Nie wymaga Node.js, npm, Vite ani zasobów z CDN.

Do sprawdzenia projektu użyj `php artisan route:list`, `php artisan migrate:status` i `php artisan test`. Testy domyślnie korzystają z oddzielnej bazy SQLite w pamięci, więc nie zmieniają danych lokalnej MariaDB.

Po wcześniejszym wykonaniu `composer install` aplikacja może działać bez Internetu. Archiwum na Moodle powinno pomijać `vendor` i `node_modules`; na nowym komputerze zależności Composer trzeba przygotować przed pracą offline.
