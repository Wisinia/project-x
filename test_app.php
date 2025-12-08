<?php
/**
 * Skrypt testowy do weryfikacji struktury aplikacji
 * Uruchom: php test_app.php
 */

echo "=== Test struktury aplikacji ===\n\n";

$files = [
    'db.php' => 'Plik połączenia z bazą danych',
    'index.php' => 'Strona logowania',
    'test.php' => 'Panel ucznia',
    'admin.php' => 'Panel nauczyciela',
    'logout.php' => 'Wylogowanie',
    'style.css' => 'Style CSS',
    'database.sql' => 'Struktura bazy danych'
];

$errors = [];
$warnings = [];

// Sprawdź czy wszystkie pliki istnieją
echo "1. Sprawdzanie plików...\n";
foreach ($files as $file => $description) {
    if (file_exists($file)) {
        $size = filesize($file);
        if ($size > 0) {
            echo "   ✓ $file ($description) - OK ({$size} bajtów)\n";
        } else {
            $errors[] = "$file jest pusty!";
            echo "   ✗ $file ($description) - PUSTY!\n";
        }
    } else {
        $errors[] = "$file nie istnieje!";
        echo "   ✗ $file ($description) - BRAK!\n";
    }
}

echo "\n2. Sprawdzanie składni PHP...\n";
$phpFiles = ['db.php', 'index.php', 'test.php', 'admin.php', 'logout.php'];
foreach ($phpFiles as $file) {
    if (file_exists($file) && filesize($file) > 0) {
        $output = [];
        $return_var = 0;
        exec("php -l $file 2>&1", $output, $return_var);
        if ($return_var === 0) {
            echo "   ✓ $file - składnia OK\n";
        } else {
            $errors[] = "$file ma błędy składniowe!";
            echo "   ✗ $file - błędy składni:\n";
            foreach ($output as $line) {
                echo "      $line\n";
            }
        }
    }
}

echo "\n3. Sprawdzanie wymaganych funkcji...\n";
$requiredFunctions = [
    'session_start',
    'mysqli',
    'password_verify',
    'password_hash'
];

foreach ($requiredFunctions as $func) {
    if (function_exists($func) || class_exists($func)) {
        echo "   ✓ $func - dostępna\n";
    } else {
        $warnings[] = "$func może nie być dostępna";
        echo "   ⚠ $func - sprawdź czy jest dostępna\n";
    }
}

echo "\n4. Sprawdzanie struktury bazy danych w SQL...\n";
if (file_exists('database.sql') && filesize('database.sql') > 0) {
    $sql = file_get_contents('database.sql');
    $requiredTables = ['users', 'questions', 'student_answers'];
    foreach ($requiredTables as $table) {
        if (stripos($sql, "CREATE TABLE") !== false && stripos($sql, $table) !== false) {
            echo "   ✓ Tabela '$table' znaleziona w SQL\n";
        } else {
            $errors[] = "Tabela '$table' nie znaleziona w database.sql!";
            echo "   ✗ Tabela '$table' - BRAK!\n";
        }
    }
    
    // Sprawdź czy są przykładowe dane
    if (stripos($sql, "INSERT INTO users") !== false) {
        echo "   ✓ Przykładowi użytkownicy w SQL\n";
    } else {
        $warnings[] = "Brak przykładowych użytkowników w SQL";
        echo "   ⚠ Brak przykładowych użytkowników\n";
    }
    
    if (stripos($sql, "INSERT INTO questions") !== false) {
        echo "   ✓ Przykładowe pytania w SQL\n";
    } else {
        $warnings[] = "Brak przykładowych pytań w SQL";
        echo "   ⚠ Brak przykładowych pytań\n";
    }
}

echo "\n=== Podsumowanie ===\n";
if (empty($errors) && empty($warnings)) {
    echo "✓ Wszystkie testy przeszły pomyślnie!\n";
    echo "\nAplikacja jest gotowa do użycia.\n";
    echo "Następne kroki:\n";
    echo "1. Zaimportuj database.sql do MySQL\n";
    echo "2. Skonfiguruj db.php z danymi dostępowymi\n";
    echo "3. Uruchom serwer WWW (np. php -S localhost:8000)\n";
    echo "4. Otwórz http://localhost:8000/index.php w przeglądarce\n";
    exit(0);
} else {
    if (!empty($errors)) {
        echo "✗ Znaleziono błędy:\n";
        foreach ($errors as $error) {
            echo "  - $error\n";
        }
    }
    if (!empty($warnings)) {
        echo "⚠ Ostrzeżenia:\n";
        foreach ($warnings as $warning) {
            echo "  - $warning\n";
        }
    }
    exit(1);
}
?>

