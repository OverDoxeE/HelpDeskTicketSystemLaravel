# HelpDesk

## Opis aplikacji

HelpDesk służy do zgłaszania problemów informatycznych. W widoku **Szczegóły** można przeczytać opis i historię komentarzy oraz dodać komentarz o długości do 2000 znaków.

| Rola | Uprawnienia |
| --- | --- |
| USER | Tworzy zgłoszenia, przegląda i komentuje własne. |
| TECHNICIAN | Przegląda i komentuje wszystkie zgłoszenia. Zmienia status tylko zgłoszeń przypisanych do siebie. |
| ADMIN | Zarządza kontami, przegląda i komentuje wszystkie zgłoszenia. Może przypisać lub zmienić technika, usunąć przypisanie i usunąć zamknięte zgłoszenie wraz z komentarzami. |

## Technologie

Laravel 12, PHP 8.2+, MariaDB, XAMPP, Composer, HTML5, CSS3 i szablony Blade. Projekt można uruchomić poza katalogiem `htdocs`. Widoki korzystają bezpośrednio z `public/style.css`.

## Wymagania wstępne

1. Na Windows 10/11 zainstaluj XAMPP z PHP w wersji co najmniej 8.2. W XAMPP Control Panel kliknij **Start** przy **Apache** (dla phpMyAdmin) oraz **MySQL** (serwer MariaDB).
2. Dodaj katalog PHP z XAMPP, zwykle `C:\xampp\php`, do zmiennej użytkownika `Path`. Otwórz nowe okno PowerShell i sprawdź wersję poleceniem `php -v`.
3. Zainstaluj Composer 2 instalatorem Composer-Setup.exe, wskazując `php.exe` z XAMPP. Sprawdź instalację poleceniem `composer --version`. Włącz w `php.ini` rozszerzenia wymagane przez zależności oraz `pdo_mysql` do połączenia z MariaDB. Testy domyślnie wymagają także `pdo_sqlite`.
4. Do klonowania repozytorium zainstaluj Git for Windows.

## Pobranie projektu

W PowerShell przejdź do katalogu, w którym chcesz umieścić projekt, i wykonaj:

```powershell
git clone https://github.com/OverDoxeE/HelpDeskTicketSystemLaravel.git
cd HelpDeskTicketSystemLaravel
```

Jeśli repozytorium jest prywatne, zaakceptuj zaproszenie od właściciela. Użyj tego samego polecenia i podczas uwierzytelniania Git zaloguj się na konto GitHub, któremu przyznano dostęp.

## Instalacja zależności

W katalogu projektu wykonaj:

```powershell
composer install
```

## Konfiguracja

Utwórz lokalny plik ustawień:

```powershell
Copy-Item .env.example .env
```

W pliku `.env` dopasuj ustawienia połączenia do lokalnej instalacji:

| Zmienna | Wartość dla lokalnego XAMPP |
| --- | --- |
| `DB_CONNECTION` | `mariadb` |
| `DB_HOST` | `127.0.0.1` (serwer na tym komputerze) |
| `DB_PORT` | Port serwera, domyślnie `3306` |
| `DB_DATABASE` | Nazwa bazy z oznaczeniem grupy, np. `wsb_2026_grupa1` |
| `DB_USERNAME` | Użytkownik MariaDB mający dostęp do tej bazy |
| `DB_PASSWORD` | Hasło tego użytkownika. Jeśli lokalne konto ma puste hasło, pozostaw pustą wartość. |

Przechowuj dane dostępowe wyłącznie w lokalnym `.env`, który Git ignoruje. Pozostaw ustawienia sesji i pamięci podręcznej z `.env.example`.

## Baza danych

Otwórz [lokalny phpMyAdmin](http://localhost/phpmyadmin/) i wybierz **Bazy danych**. W polu tworzenia bazy wpisz nazwę z prefiksem `wsb_2026_` i oznaczeniem swojej grupy. Wybierz porównywanie napisów `utf8mb4_unicode_ci` i kliknij **Utwórz**. Nazwa musi być identyczna z `DB_DATABASE`. Tabele utworzy Laravel w następnym kroku.

## Pierwsze uruchomienie

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate
```

Przy aktualizacji istniejącej instalacji wykonaj `php artisan migrate` z dotychczasowym plikiem `.env`. Nowe migracje dodają kolumnę `assigned_to` i tabelę `comments`. Dotychczasowe zgłoszenia zachowują autorów i statusy oraz początkowo mają oznaczenie **Nieprzypisane**.

## Konto administratora

W lokalnym `.env` ustaw nazwę pierwszego administratora w `ADMIN_NAME`, jego wolny adres e-mail w `ADMIN_EMAIL` i własne hasło o długości co najmniej 8 znaków w `ADMIN_PASSWORD`. Wartości ze spacjami ujmij w cudzysłów. Samo zapisanie ustawień nie tworzy konta. Uruchom seeder:

```powershell
php artisan db:seed
```

Po komunikacie o utworzeniu konta usuń wartość `ADMIN_PASSWORD` z `.env`. Ponowne uruchomienie seedera dla zajętego adresu pozostawia dane i rolę istniejącego konta bez zmian.

## Uruchomienie strony

```powershell
php artisan serve
```

Otwórz [HelpDesk na porcie 8000](http://127.0.0.1:8000). Pozostaw terminal otwarty podczas korzystania ze strony.

## Testowanie funkcji

1. Zaloguj się danymi administratora. Wybierz **Użytkownicy → Dodaj użytkownika**, wypełnij formularz i wybierz rolę **TECHNICIAN**. Wróć do listy i otwórz **Podgląd**, aby sprawdzić dane.
2. Wyloguj się i wybierz **Rejestracja**. Utwórz konto użytkownika. Po rejestracji otworzy się lista **Moje zgłoszenia**.
3. Kliknij **Dodaj zgłoszenie**, wpisz temat i opis, a następnie zapisz formularz. Na liście pojawi się zgłoszenie ze statusem **Nowe**.
4. Jako administrator otwórz **Zgłoszenia**, wybierz technika i kliknij **Zapisz przypisanie**. W tym samym formularzu możesz później wybrać inną osobę lub **Nieprzypisane**.
5. Zaloguj się jako przypisany technik. Otwórz **Szczegóły**, zmień status na **W trakcie** i zapisz. Dodaj komentarz z pytaniem do autora.
6. Jako autor otwórz **Moje zgłoszenia → Szczegóły**, przeczytaj komentarz i dodaj odpowiedź. Po zmianie statusu na **Zamknięte** przez przypisanego technika administrator może wybrać **Usuń zgłoszenie** na liście i potwierdzić usunięcie.

Testy automatyczne uruchom poleceniem `php artisan test`. Domyślna konfiguracja PHPUnit korzysta z SQLite w pamięci.

## Rozwiązywanie podstawowych problemów

| Objaw | Co zrobić |
| --- | --- |
| PowerShell nie rozpoznaje `php` | Dodaj katalog zawierający `php.exe` do `Path` i otwórz nowy terminal. Polecenia `where.exe php` i `php -v` pokażą używaną instalację. |
| MariaDB zgłasza błąd 1045 (Access denied) | Serwer odrzucił logowanie. Sprawdź użytkownika, hasło i dozwolony host konta. Po poprawieniu `.env` wykonaj `php artisan config:clear`. |
| Brakuje tabeli `users` lub `tickets` | Sprawdź nazwę bazy w `.env`, wykonaj `php artisan config:clear`, a następnie `php artisan migrate`. Stan migracji pokaże `php artisan migrate:status`. |
| Port 8000 jest zajęty | Uruchom `php artisan serve --port=8001` i otwórz [stronę na porcie 8001](http://127.0.0.1:8001). |

## Architektura

| Element MVC lub konfiguracji | Lokalizacja |
| --- | --- |
| Routing stron i przypisanie middleware do tras | `routes/web.php` |
| Sprawdzanie ról | `app/Http/Middleware/RoleMiddleware.php` |
| Kontrolery logowania, użytkowników i zgłoszeń | `app/Http/Controllers/` |
| Modele Eloquent `User`, `Ticket` i `Comment` | `app/Models/` |
| Widoki Blade i wspólny layout | `resources/views/` |
| Migracje tabel | `database/migrations/` |
