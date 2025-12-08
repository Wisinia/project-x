<?php
/**
 * Skrypt sprawdzający wymagania systemowe
 * Uruchom: php check_requirements.php
 */

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║     SPRAWDZANIE WYMAGAŃ SYSTEMOWYCH                      ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

$errors = [];
$warnings = [];
$success = [];

// 1. Sprawdź wersję PHP
echo "1. SPRAWDZANIE PHP...\n";
echo "────────────────────────────────────────────────────────────\n";
$phpVersion = phpversion();
echo "   Wersja PHP: $phpVersion\n";

if (version_compare($phpVersion, '7.4.0', '>=')) {
    echo "   ✓ Wersja PHP jest odpowiednia (wymagane: 7.4+)\n";
    $success[] = "PHP $phpVersion";
} else {
    echo "   ✗ Wersja PHP jest za stara (wymagane: 7.4+, masz: $phpVersion)\n";
    $errors[] = "PHP jest za stare";
}

// 2. Sprawdź rozszerzenia PHP
echo "\n2. SPRAWDZANIE ROZSZERZEŃ PHP...\n";
echo "────────────────────────────────────────────────────────────\n";

$requiredExtensions = [
    'mysqli' => 'Połączenie z MySQL',
    'session' => 'Obsługa sesji',
    'mbstring' => 'Obsługa UTF-8'
];

foreach ($requiredExtensions as $ext => $desc) {
    if (extension_loaded($ext)) {
        echo "   ✓ $ext - $desc\n";
        $success[] = "Rozszerzenie $ext";
    } else {
        echo "   ✗ $ext - BRAK ($desc)\n";
        $errors[] = "Brak rozszerzenia $ext";
    }
}

// 3. Sprawdź pliki aplikacji
echo "\n3. SPRAWDZANIE PLIKÓW APLIKACJI...\n";
echo "────────────────────────────────────────────────────────────\n";

$requiredFiles = [
    'db.php',
    'index.php',
    'test.php',
    'admin.php',
    'logout.php',
    'style.css',
    'database.sql'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        if ($size > 0) {
            echo "   ✓ $file ({$size} bajtów)\n";
            $success[] = "Plik $file";
        } else {
            echo "   ✗ $file - PUSTY\n";
            $errors[] = "Plik $file jest pusty";
        }
    } else {
        echo "   ✗ $file - BRAK\n";
        $errors[] = "Brak pliku $file";
    }
}

// 4. Sprawdź połączenie z bazą danych
echo "\n4. SPRAWDZANIE POŁĄCZENIA Z BAZĄ DANYCH...\n";
echo "────────────────────────────────────────────────────────────\n";

if (file_exists('db.php')) {
    require_once 'db.php';
    
    try {
        $conn = getDBConnection();
        echo "   ✓ Połączenie z bazą danych - SUKCES\n";
        $success[] = "Połączenie z MySQL";
        
        // Sprawdź czy baza istnieje
        $result = $conn->query("SHOW DATABASES LIKE 'sprawdziany'");
        if ($result && $result->num_rows > 0) {
            echo "   ✓ Baza danych 'sprawdziany' istnieje\n";
            $success[] = "Baza danych sprawdziany";
            
            // Sprawdź tabele
            $conn->select_db('sprawdziany');
            $tables = ['users', 'questions', 'student_answers'];
            foreach ($tables as $table) {
                $result = $conn->query("SHOW TABLES LIKE '$table'");
                if ($result && $result->num_rows > 0) {
                    echo "   ✓ Tabela '$table' istnieje\n";
                    $success[] = "Tabela $table";
                } else {
                    echo "   ⚠ Tabela '$table' nie istnieje\n";
                    $warnings[] = "Brak tabeli $table - zaimportuj database.sql";
                }
            }
            
            // Sprawdź przykładowych użytkowników
            $result = $conn->query("SELECT COUNT(*) as count FROM users");
            if ($result) {
                $row = $result->fetch_assoc();
                if ($row['count'] > 0) {
                    echo "   ✓ Znaleziono {$row['count']} użytkowników w bazie\n";
                    $success[] = "Użytkownicy w bazie";
                } else {
                    echo "   ⚠ Brak użytkowników w bazie - zaimportuj database.sql\n";
                    $warnings[] = "Brak użytkowników - zaimportuj database.sql";
                }
            }
        } else {
            echo "   ⚠ Baza danych 'sprawdziany' nie istnieje\n";
            echo "      → Zaimportuj plik database.sql do MySQL\n";
            $warnings[] = "Baza danych nie istnieje - zaimportuj database.sql";
        }
        
        closeDBConnection($conn);
    } catch (Exception $e) {
        echo "   ✗ Błąd połączenia: " . $e->getMessage() . "\n";
        echo "      → Sprawdź ustawienia w db.php\n";
        $errors[] = "Błąd połączenia z MySQL: " . $e->getMessage();
    }
} else {
    echo "   ✗ Nie można sprawdzić - brak pliku db.php\n";
    $errors[] = "Brak pliku db.php";
}

// Podsumowanie
echo "\n╔══════════════════════════════════════════════════════════╗\n";
echo "║                    PODSUMOWANIE                          ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

echo "Sukcesy: " . count($success) . "\n";
echo "Ostrzeżenia: " . count($warnings) . "\n";
echo "Błędy: " . count($errors) . "\n\n";

if (empty($errors)) {
    echo "✓✓✓ WSZYSTKIE WYMAGANIA SPEŁNIONE! ✓✓✓\n\n";
    
    if (empty($warnings)) {
        echo "Aplikacja jest gotowa do uruchomienia!\n\n";
        echo "Uruchom serwer:\n";
        echo "  php -S localhost:8000\n\n";
        echo "Następnie otwórz w przeglądarce:\n";
        echo "  http://localhost:8000/index.php\n";
    } else {
        echo "Aplikacja jest prawie gotowa, ale:\n";
        foreach ($warnings as $warning) {
            echo "  ⚠ $warning\n";
        }
        echo "\nNapraw te problemy przed uruchomieniem.\n";
    }
    exit(0);
} else {
    echo "✗✗✗ ZNALEZIONO PROBLEMY ✗✗✗\n\n";
    foreach ($errors as $error) {
        echo "  ✗ $error\n";
    }
    if (!empty($warnings)) {
        echo "\nOstrzeżenia:\n";
        foreach ($warnings as $warning) {
            echo "  ⚠ $warning\n";
        }
    }
    echo "\nNapraw te problemy przed uruchomieniem aplikacji.\n";
    echo "Zobacz plik INSTALACJA.md po szczegółowe instrukcje.\n";
    exit(1);
}
?>

