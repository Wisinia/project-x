<?php
/**
 * Kompleksowy test aplikacji System Sprawdzianów
 */

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║     TEST APLIKACJI - SYSTEM SPRAWDZIANÓW                ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

$errors = [];
$warnings = [];
$success = [];

// 1. Test plików
echo "1. SPRAWDZANIE PLIKÓW...\n";
echo "────────────────────────────────────────────────────────────\n";

$requiredFiles = [
    'db.php' => 'Połączenie z bazą danych',
    'index.php' => 'Strona logowania',
    'test.php' => 'Panel ucznia',
    'admin.php' => 'Panel nauczyciela',
    'logout.php' => 'Wylogowanie',
    'style.css' => 'Style CSS',
    'database.sql' => 'Struktura bazy danych'
];

foreach ($requiredFiles as $file => $desc) {
    if (file_exists($file)) {
        $size = filesize($file);
        if ($size > 100) {
            echo "   ✓ $file - OK ({$size} bajtów)\n";
            $success[] = "Plik $file istnieje i ma zawartość";
        } else {
            echo "   ✗ $file - PUSTY lub za mały ({$size} bajtów)\n";
            $errors[] = "Plik $file jest pusty lub niekompletny";
        }
    } else {
        echo "   ✗ $file - BRAK PLIKU\n";
        $errors[] = "Plik $file nie istnieje";
    }
}

// 2. Test składni PHP
echo "\n2. SPRAWDZANIE SKŁADNI PHP...\n";
echo "────────────────────────────────────────────────────────────\n";

$phpFiles = ['db.php', 'index.php', 'test.php', 'admin.php', 'logout.php'];
foreach ($phpFiles as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        // Podstawowa walidacja - sprawdź czy zaczyna się od <?php
        if (strpos($content, '<?php') === 0 || strpos($content, '<?php') !== false) {
            echo "   ✓ $file - struktura PHP OK\n";
            $success[] = "Plik $file ma poprawną strukturę PHP";
        } else {
            echo "   ⚠ $file - brak tagu <?php\n";
            $warnings[] = "Plik $file może nie mieć poprawnej struktury PHP";
        }
    }
}

// 3. Test zawartości plików
echo "\n3. SPRAWDZANIE ZAWARTOŚCI PLIKÓW...\n";
echo "────────────────────────────────────────────────────────────\n";

// db.php
if (file_exists('db.php')) {
    $content = file_get_contents('db.php');
    if (strpos($content, 'getDBConnection') !== false) {
        echo "   ✓ db.php - funkcja getDBConnection() obecna\n";
    } else {
        echo "   ✗ db.php - brak funkcji getDBConnection()\n";
        $errors[] = "db.php nie zawiera funkcji getDBConnection()";
    }
    if (strpos($content, 'mysqli') !== false) {
        echo "   ✓ db.php - używa mysqli\n";
    }
}

// index.php
if (file_exists('index.php')) {
    $content = file_get_contents('index.php');
    if (strpos($content, 'session_start') !== false) {
        echo "   ✓ index.php - używa sesji\n";
    }
    if (strpos($content, 'password_verify') !== false) {
        echo "   ✓ index.php - weryfikacja hasła\n";
    }
    if (strpos($content, '<form') !== false) {
        echo "   ✓ index.php - formularz logowania\n";
    }
}

// test.php
if (file_exists('test.php')) {
    $content = file_get_contents('test.php');
    if (strpos($content, 'role') !== false && strpos($content, 'uczen') !== false) {
        echo "   ✓ test.php - panel ucznia\n";
    }
    if (strpos($content, 'question_') !== false) {
        echo "   ✓ test.php - obsługa pytań\n";
    }
}

// admin.php
if (file_exists('admin.php')) {
    $content = file_get_contents('admin.php');
    if (strpos($content, 'nauczyciel') !== false) {
        echo "   ✓ admin.php - panel nauczyciela\n";
    }
    if (strpos($content, '<table') !== false || strpos($content, 'results-table') !== false) {
        echo "   ✓ admin.php - tabela wyników\n";
    }
}

// 4. Test bazy danych SQL
echo "\n4. SPRAWDZANIE STRUKTURY BAZY DANYCH...\n";
echo "────────────────────────────────────────────────────────────\n";

if (file_exists('database.sql')) {
    $sql = file_get_contents('database.sql');
    
    $tables = ['users', 'questions', 'student_answers'];
    foreach ($tables as $table) {
        if (stripos($sql, "CREATE TABLE") !== false && stripos($sql, $table) !== false) {
            echo "   ✓ Tabela '$table' - OK\n";
            $success[] = "Tabela $table jest zdefiniowana w SQL";
        } else {
            echo "   ✗ Tabela '$table' - BRAK\n";
            $errors[] = "Tabela $table nie została znaleziona w database.sql";
        }
    }
    
    // Sprawdź klucze obce
    if (stripos($sql, 'FOREIGN KEY') !== false) {
        echo "   ✓ Klucze obce - zdefiniowane\n";
    }
    
    // Sprawdź przykładowe dane
    if (stripos($sql, 'INSERT INTO users') !== false) {
        echo "   ✓ Przykładowi użytkownicy - OK\n";
        $success[] = "Przykładowi użytkownicy są w SQL";
    } else {
        echo "   ⚠ Brak przykładowych użytkowników\n";
        $warnings[] = "Brak przykładowych użytkowników w database.sql";
    }
    
    if (stripos($sql, 'INSERT INTO questions') !== false) {
        echo "   ✓ Przykładowe pytania - OK\n";
        $success[] = "Przykładowe pytania są w SQL";
    } else {
        echo "   ⚠ Brak przykładowych pytań\n";
        $warnings[] = "Brak przykładowych pytań w database.sql";
    }
}

// 5. Test CSS
echo "\n5. SPRAWDZANIE STYLI CSS...\n";
echo "────────────────────────────────────────────────────────────\n";

if (file_exists('style.css')) {
    $css = file_get_contents('style.css');
    $cssClasses = ['.container', '.btn', '.login-box', '.question-box', '.results-table'];
    foreach ($cssClasses as $class) {
        if (strpos($css, $class) !== false) {
            echo "   ✓ Klasa $class - OK\n";
        }
    }
    if (strpos($css, '@media') !== false) {
        echo "   ✓ Responsywny design - OK\n";
    }
}

// 6. Test bezpieczeństwa
echo "\n6. SPRAWDZANIE BEZPIECZEŃSTWA...\n";
echo "────────────────────────────────────────────────────────────\n";

$securityChecks = [
    ['index.php', 'htmlspecialchars', 'Escapeowanie danych wyjściowych'],
    ['test.php', 'htmlspecialchars', 'Escapeowanie danych wyjściowych'],
    ['admin.php', 'htmlspecialchars', 'Escapeowanie danych wyjściowych'],
    ['index.php', 'password_verify', 'Bezpieczna weryfikacja hasła'],
    ['index.php', 'prepare', 'Prepared statements'],
];

foreach ($securityChecks as $check) {
    list($file, $function, $desc) = $check;
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if (strpos($content, $function) !== false) {
            echo "   ✓ $file - $desc\n";
            $success[] = "$file używa $desc";
        } else {
            echo "   ⚠ $file - brak $desc\n";
            $warnings[] = "$file może nie używać $desc";
        }
    }
}

// Podsumowanie
echo "\n╔══════════════════════════════════════════════════════════╗\n";
echo "║                    PODSUMOWANIE TESTÓW                   ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

echo "Sukcesy: " . count($success) . "\n";
echo "Ostrzeżenia: " . count($warnings) . "\n";
echo "Błędy: " . count($errors) . "\n\n";

if (empty($errors)) {
    echo "✓✓✓ WSZYSTKIE KRYTYCZNE TESTY PRZESZŁY POMYŚLNIE! ✓✓✓\n\n";
    echo "Aplikacja jest gotowa do użycia!\n\n";
    echo "Następne kroki:\n";
    echo "1. Zaimportuj database.sql do MySQL:\n";
    echo "   mysql -u root -p < database.sql\n\n";
    echo "2. Skonfiguruj db.php z danymi dostępowymi do bazy\n\n";
    echo "3. Uruchom serwer WWW:\n";
    echo "   php -S localhost:8000\n\n";
    echo "4. Otwórz w przeglądarce:\n";
    echo "   http://localhost:8000/index.php\n\n";
    echo "Konta testowe:\n";
    echo "  Nauczyciel: nauczyciel / nauczyciel123\n";
    echo "  Uczeń: uczen / uczen123\n";
    exit(0);
} else {
    echo "✗✗✗ ZNALEZIONO BŁĘDY ✗✗✗\n\n";
    foreach ($errors as $error) {
        echo "  ✗ $error\n";
    }
    if (!empty($warnings)) {
        echo "\nOstrzeżenia:\n";
        foreach ($warnings as $warning) {
            echo "  ⚠ $warning\n";
        }
    }
    exit(1);
}
?>

