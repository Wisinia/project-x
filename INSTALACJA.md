# 📋 INSTRUKCJA INSTALACJI I URUCHOMIENIA

## Wymagania

Aby uruchomić aplikację, potrzebujesz:
- **PHP 7.4 lub nowszy** (z rozszerzeniem mysqli)
- **MySQL 5.7 lub nowszy** (lub MariaDB)
- **Serwer WWW** (wbudowany serwer PHP lub Apache/Nginx)

---

## KROK 1: Sprawdzenie czy masz PHP i MySQL

### Sprawdź PHP:
Otwórz PowerShell lub CMD i wpisz:
```powershell
php -v
```

Jeśli zobaczysz wersję PHP (np. `PHP 8.1.0`), masz PHP zainstalowane ✅

### Sprawdź MySQL:
```powershell
mysql --version
```

Jeśli zobaczysz wersję MySQL, masz MySQL zainstalowane ✅

---

## KROK 2: Instalacja (jeśli nie masz)

### Opcja A: XAMPP (Zalecane dla początkujących)

1. **Pobierz XAMPP:**
   - Wejdź na: https://www.apachefriends.org/
   - Pobierz XAMPP dla Windows
   - Zainstaluj (domyślnie w `C:\xampp`)

2. **Uruchom XAMPP Control Panel:**
   - Start → XAMPP → XAMPP Control Panel
   - Kliknij "Start" przy Apache
   - Kliknij "Start" przy MySQL

3. **Skopiuj pliki aplikacji:**
   - Skopiuj wszystkie pliki projektu do: `C:\xampp\htdocs\sprawdziany\`

### Opcja B: WAMP

1. Pobierz WAMP: https://www.wampserver.com/
2. Zainstaluj i uruchom
3. Skopiuj pliki do: `C:\wamp64\www\sprawdziany\`

### Opcja C: Tylko PHP (bez Apache)

Jeśli masz tylko PHP bez serwera WWW:
- Możesz użyć wbudowanego serwera PHP (instrukcja poniżej)

---

## KROK 3: Konfiguracja bazy danych

### 3.1. Utwórz bazę danych

**Metoda 1: Przez phpMyAdmin (jeśli używasz XAMPP/WAMP)**

1. Otwórz przeglądarkę: `http://localhost/phpmyadmin`
2. Kliknij zakładkę "SQL"
3. Skopiuj całą zawartość pliku `database.sql`
4. Wklej do pola SQL i kliknij "Wykonaj"

**Metoda 2: Przez wiersz poleceń**

Otwórz PowerShell/CMD w katalogu projektu i wpisz:
```powershell
mysql -u root -p < database.sql
```
(Wpisz hasło MySQL, jeśli masz ustawione)

**Metoda 3: Ręcznie przez MySQL**

1. Otwórz MySQL:
```powershell
mysql -u root -p
```

2. Wykonaj komendy z pliku `database.sql`:
```sql
CREATE DATABASE IF NOT EXISTS sprawdziany CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sprawdziany;
-- ... reszta komend z database.sql
```

### 3.2. Sprawdź konfigurację w db.php

Otwórz plik `db.php` i sprawdź ustawienia:

```php
define('DB_HOST', 'localhost');    // Zostaw 'localhost'
define('DB_USER', 'root');         // Zmień jeśli masz innego użytkownika
define('DB_PASS', '');             // Wpisz hasło MySQL jeśli masz
define('DB_NAME', 'sprawdziany');  // Zostaw 'sprawdziany'
```

**Jeśli używasz XAMPP/WAMP:**
- `DB_USER`: `root`
- `DB_PASS`: `''` (puste - domyślnie w XAMPP)

**Jeśli masz własne hasło MySQL:**
- `DB_PASS`: `'twoje_haslo'`

---

## KROK 4: Uruchomienie aplikacji

### Opcja A: Z XAMPP/WAMP (Apache)

1. **Upewnij się, że Apache i MySQL działają** w XAMPP Control Panel
2. **Otwórz przeglądarkę:**
   ```
   http://localhost/sprawdziany/index.php
   ```
   (lub `http://localhost/project-x/project-x/index.php` jeśli skopiowałeś do innego katalogu)

### Opcja B: Wbudowany serwer PHP

1. **Otwórz PowerShell/CMD w katalogu projektu:**
   ```powershell
   cd C:\Users\gryhu\OneDrive\Pulpit\project-x\project-x
   ```

2. **Uruchom serwer PHP:**
   ```powershell
   php -S localhost:8000
   ```

3. **Otwórz przeglądarkę:**
   ```
   http://localhost:8000/index.php
   ```

4. **Aby zatrzymać serwer:** Naciśnij `Ctrl+C` w terminalu

---

## KROK 5: Test aplikacji

### Sprawdź czy wszystko działa:

1. **Otwórz stronę logowania:**
   - Powinieneś zobaczyć formularz logowania

2. **Zaloguj się jako nauczyciel:**
   - Login: `nauczyciel`
   - Hasło: `nauczyciel123`
   - Powinieneś zobaczyć panel nauczyciela z tabelą wyników

3. **Wyloguj się i zaloguj jako uczeń:**
   - Login: `uczen`
   - Hasło: `uczen123`
   - Powinieneś zobaczyć sprawdzian z 3 pytaniami

4. **Rozwiąż sprawdzian:**
   - Zaznacz odpowiedzi
   - Kliknij "Wyślij odpowiedzi"
   - Powinieneś zobaczyć komunikat o zapisaniu odpowiedzi

5. **Zaloguj się jako nauczyciel i sprawdź wyniki:**
   - Powinieneś zobaczyć odpowiedzi ucznia w tabeli

---

## Rozwiązywanie problemów

### Problem: "Błąd połączenia z bazą danych"

**Rozwiązanie:**
1. Sprawdź czy MySQL działa (XAMPP Control Panel)
2. Sprawdź ustawienia w `db.php` (użytkownik, hasło)
3. Sprawdź czy baza danych `sprawdziany` istnieje:
   ```sql
   SHOW DATABASES;
   ```

### Problem: "Call to undefined function mysqli_connect()"

**Rozwiązanie:**
- Rozszerzenie mysqli nie jest włączone w PHP
- Edytuj `php.ini` i usuń `;` przed `extension=mysqli`
- Restart Apache/PHP

### Problem: Strona nie ładuje się

**Rozwiązanie:**
1. Sprawdź czy serwer WWW działa
2. Sprawdź czy pliki są w odpowiednim katalogu
3. Sprawdź czy ścieżka w przeglądarce jest poprawna

### Problem: Błąd 404

**Rozwiązanie:**
- Sprawdź czy plik `index.php` istnieje w katalogu
- Sprawdź czy ścieżka w przeglądarce jest poprawna
- Jeśli używasz wbudowanego serwera PHP, upewnij się, że jesteś w katalogu projektu

---

## Szybki start (jeśli masz już XAMPP)

```powershell
# 1. Skopiuj pliki do htdocs
Copy-Item -Path "C:\Users\gryhu\OneDrive\Pulpit\project-x\project-x\*" -Destination "C:\xampp\htdocs\sprawdziany\" -Recurse

# 2. Zaimportuj bazę danych
mysql -u root -p sprawdziany < C:\xampp\htdocs\sprawdziany\database.sql

# 3. Otwórz w przeglądarce
# http://localhost/sprawdziany/index.php
```

---

## Konta testowe

Po zaimportowaniu `database.sql` dostępne są:

- **Nauczyciel:**
  - Login: `nauczyciel`
  - Hasło: `nauczyciel123`

- **Uczeń:**
  - Login: `uczen`
  - Hasło: `uczen123`

---

## Pomoc

Jeśli masz problemy:
1. Sprawdź czy wszystkie pliki są na miejscu
2. Sprawdź czy MySQL działa
3. Sprawdź ustawienia w `db.php`
4. Sprawdź logi błędów PHP (jeśli włączone)

**Powodzenia! 🚀**

