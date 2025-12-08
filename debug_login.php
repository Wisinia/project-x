<?php
/**
 * Skrypt debugujący problemy z logowaniem
 * Uruchom: php debug_login.php
 */

require_once 'db.php';

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║     DEBUGOWANIE LOGOWANIA                                ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

// Test 1: Połączenie z bazą
echo "1. TEST POŁĄCZENIA Z BAZĄ DANYCH...\n";
echo "────────────────────────────────────────────────────────────\n";
try {
    $conn = getDBConnection();
    echo "✓ Połączenie z bazą danych - OK\n";
    
    // Sprawdź czy baza istnieje
    $result = $conn->query("SHOW DATABASES LIKE 'sprawdziany'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Baza danych 'sprawdziany' istnieje\n";
        $conn->select_db('sprawdziany');
    } else {
        echo "✗ Baza danych 'sprawdziany' NIE istnieje!\n";
        echo "  → Zaimportuj database.sql\n";
        closeDBConnection($conn);
        exit(1);
    }
} catch (Exception $e) {
    echo "✗ Błąd połączenia: " . $e->getMessage() . "\n";
    echo "  → Sprawdź ustawienia w db.php\n";
    exit(1);
}

// Test 2: Sprawdź tabele
echo "\n2. SPRAWDZANIE TABEL...\n";
echo "────────────────────────────────────────────────────────────\n";
$tables = ['users', 'questions', 'student_answers'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Tabela '$table' istnieje\n";
    } else {
        echo "✗ Tabela '$table' NIE istnieje!\n";
        echo "  → Zaimportuj database.sql\n";
    }
}

// Test 3: Sprawdź użytkowników
echo "\n3. SPRAWDZANIE UŻYTKOWNIKÓW...\n";
echo "────────────────────────────────────────────────────────────\n";
$result = $conn->query("SELECT id, username, role, LENGTH(password) as pass_length FROM users");
if ($result && $result->num_rows > 0) {
    echo "Znaleziono użytkowników:\n";
    while ($row = $result->fetch_assoc()) {
        echo "  - {$row['username']} (rola: {$row['role']}, długość hasła: {$row['pass_length']})\n";
    }
} else {
    echo "✗ Brak użytkowników w bazie!\n";
    echo "  → Zaimportuj database.sql lub uruchom fix_passwords.php\n";
}

// Test 4: Test logowania
echo "\n4. TEST LOGOWANIA...\n";
echo "────────────────────────────────────────────────────────────\n";

$testUsers = [
    ['username' => 'nauczyciel', 'password' => 'nauczyciel123'],
    ['username' => 'uczen', 'password' => 'uczen123']
];

foreach ($testUsers as $test) {
    $username = $test['username'];
    $password = $test['password'];
    
    echo "\nTest logowania: $username\n";
    
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    if (!$stmt) {
        echo "  ✗ Błąd przygotowania zapytania: " . $conn->error . "\n";
        continue;
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo "  ✗ Użytkownik '$username' nie istnieje w bazie!\n";
        echo "     → Uruchom fix_passwords.php aby go utworzyć\n";
    } else {
        $user = $result->fetch_assoc();
        echo "  ✓ Użytkownik znaleziony (ID: {$user['id']}, rola: {$user['role']})\n";
        
        // Test weryfikacji hasła
        if (password_verify($password, $user['password'])) {
            echo "  ✓ Hasło '$password' jest POPRAWNE\n";
            echo "  ✓ Logowanie powinno działać!\n";
        } else {
            echo "  ✗ Hasło '$password' jest NIEPOPRAWNE!\n";
            echo "     Hash w bazie: " . substr($user['password'], 0, 30) . "...\n";
            echo "     → Uruchom fix_passwords.php aby naprawić hasła\n";
        }
    }
    $stmt->close();
}

// Test 5: Sprawdź funkcje PHP
echo "\n5. SPRAWDZANIE FUNKCJI PHP...\n";
echo "────────────────────────────────────────────────────────────\n";
if (function_exists('password_verify')) {
    echo "✓ password_verify() - dostępna\n";
} else {
    echo "✗ password_verify() - NIE dostępna!\n";
    echo "  → Zainstaluj PHP 5.5+ lub włącz rozszerzenie password\n";
}

if (function_exists('password_hash')) {
    echo "✓ password_hash() - dostępna\n";
} else {
    echo "✗ password_hash() - NIE dostępna!\n";
    echo "  → Zainstaluj PHP 5.5+ lub włącz rozszerzenie password\n";
}

closeDBConnection($conn);

echo "\n╔══════════════════════════════════════════════════════════╗\n";
echo "║                    PODSUMOWANIE                         ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";
echo "Jeśli widzisz błędy:\n";
echo "  1. Zaimportuj database.sql do MySQL\n";
echo "  2. Uruchom: php fix_passwords.php (naprawi hasła)\n";
echo "  3. Spróbuj zalogować się ponownie\n";
?>

