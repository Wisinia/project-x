# System Sprawdzianów

Prosta aplikacja internetowa do przeprowadzania sprawdzianów napisana w PHP i MySQL.

## Wymagania

- PHP 7.4 lub nowszy
- MySQL 5.7 lub nowszy
- Serwer WWW (Apache/Nginx) z obsługą PHP

## Instalacja

1. **Utwórz bazę danych:**
   - Zaimportuj plik `database.sql` do swojej bazy danych MySQL
   - Lub uruchom zawarte w nim komendy SQL

2. **Skonfiguruj połączenie z bazą danych:**
   - Edytuj plik `db.php` i ustaw odpowiednie dane dostępowe:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('DB_NAME', 'sprawdziany');
     ```

3. **Umieść pliki na serwerze:**
   - Skopiuj wszystkie pliki do katalogu serwera WWW

4. **Uruchom aplikację:**
   - Otwórz w przeglądarce: `http://localhost/nazwa_katalogu/index.php`

## Konta testowe

Po zaimportowaniu bazy danych dostępne są następujące konta:

- **Nauczyciel:**
  - Login: `nauczyciel`
  - Hasło: `nauczyciel123`

- **Uczeń:**
  - Login: `uczen`
  - Hasło: `uczen123`

## Struktura plików

- `index.php` - Strona logowania
- `test.php` - Panel ucznia (rozwiązywanie sprawdzianu)
- `admin.php` - Panel nauczyciela (przeglądanie wyników)
- `db.php` - Konfiguracja połączenia z bazą danych
- `logout.php` - Wylogowanie
- `style.css` - Style CSS
- `database.sql` - Struktura bazy danych i dane testowe

## Funkcjonalności

### Panel Ucznia
- Widok listy pytań wielokrotnego wyboru
- Możliwość zaznaczenia odpowiedzi
- Zapis odpowiedzi do bazy danych

### Panel Nauczyciela
- Przeglądanie wyników wszystkich uczniów
- Wyświetlanie zaznaczonych odpowiedzi
- Oznaczenie poprawnych/niepoprawnych odpowiedzi
- Status ukończenia sprawdzianu przez każdego ucznia

## Generowanie nowych hashów haseł

Jeśli chcesz wygenerować nowe hashe haseł, uruchom:

```bash
php generate_passwords.php
```

Skrypt wygeneruje hashe dla haseł "nauczyciel123" i "uczen123", które możesz użyć w bazie danych.

