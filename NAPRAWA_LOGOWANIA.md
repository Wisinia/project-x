# 🔧 NAPRAWA PROBLEMU Z LOGOWANIEM

## Problem
Nie możesz zalogować się ani jako nauczyciel, ani jako uczeń.

## Najczęstsze przyczyny:

1. **Baza danych nie została zaimportowana**
2. **Hasła w bazie mają nieprawidłowe hashe**
3. **Błąd w konfiguracji połączenia z bazą**

---

## KROK 1: Diagnostyka

Uruchom skrypt diagnostyczny:

```powershell
php debug_login.php
```

Skrypt sprawdzi:
- ✅ Czy baza danych istnieje
- ✅ Czy tabele są utworzone
- ✅ Czy użytkownicy istnieją
- ✅ Czy hasła są poprawne

---

## KROK 2: Naprawa haseł

Jeśli problem jest z hasłami, uruchom:

```powershell
php fix_passwords.php
```

Ten skrypt:
- ✅ Wygeneruje prawidłowe hashe dla haseł "nauczyciel123" i "uczen123"
- ✅ Zaktualizuje hasła w bazie danych
- ✅ Utworzy użytkowników jeśli nie istnieją
- ✅ Przetestuje logowanie

---

## KROK 3: Sprawdź konfigurację

Otwórz plik `db.php` i sprawdź ustawienia:

```php
define('DB_HOST', 'localhost');    // Zostaw 'localhost'
define('DB_USER', 'root');         // Twój użytkownik MySQL
define('DB_PASS', '');             // Twoje hasło MySQL (puste jeśli nie masz)
define('DB_NAME', 'sprawdziany');  // Nazwa bazy danych
```

**Jeśli masz hasło MySQL:**
- Zmień `DB_PASS` na swoje hasło

---

## KROK 4: Zaimportuj bazę danych (jeśli nie zrobiłeś tego wcześniej)

### Metoda 1: Przez phpMyAdmin
1. Otwórz: `http://localhost/phpmyadmin`
2. Kliknij zakładkę "SQL"
3. Skopiuj zawartość pliku `database.sql`
4. Wklej i kliknij "Wykonaj"

### Metoda 2: Przez wiersz poleceń
```powershell
mysql -u root -p sprawdziany < database.sql
```

---

## KROK 5: Test logowania

Po naprawie spróbuj zalogować się:

- **Nauczyciel:** `nauczyciel` / `nauczyciel123`
- **Uczeń:** `uczen` / `uczen123`

---

## Rozwiązywanie problemów

### Błąd: "Błąd połączenia z bazą danych"

**Rozwiązanie:**
1. Sprawdź czy MySQL działa (XAMPP Control Panel)
2. Sprawdź ustawienia w `db.php`
3. Sprawdź czy baza `sprawdziany` istnieje:
   ```sql
   SHOW DATABASES;
   ```

### Błąd: "Użytkownik nie istnieje"

**Rozwiązanie:**
1. Uruchom `php fix_passwords.php` - utworzy użytkowników
2. Lub zaimportuj `database.sql` ponownie

### Błąd: "Nieprawidłowa nazwa użytkownika lub hasło"

**Rozwiązanie:**
1. Uruchom `php fix_passwords.php` - naprawi hasła
2. Upewnij się, że wpisujesz:
   - Nauczyciel: `nauczyciel` / `nauczyciel123`
   - Uczeń: `uczen` / `uczen123`

---

## Szybka naprawa (wszystko naraz)

```powershell
# 1. Sprawdź co jest nie tak
php debug_login.php

# 2. Napraw hasła
php fix_passwords.php

# 3. Spróbuj zalogować się ponownie
```

---

## Jeśli nadal nie działa

1. Sprawdź czy wszystkie pliki są na miejscu
2. Sprawdź logi błędów PHP (jeśli włączone)
3. Sprawdź czy sesje PHP działają
4. Sprawdź czy rozszerzenie mysqli jest włączone w PHP

**Powodzenia! 🚀**

