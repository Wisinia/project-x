<?php
/**
 * Skrypt do naprawy haseł w bazie danych
 * Generuje prawidłowe hashe dla haseł "nauczyciel123" i "uczen123"
 * Uruchom: php fix_passwords.php
 */

require_once 'db.php';

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║     NAPRAWA HASEŁ W BAZIE DANYCH                         ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

try {
    $conn = getDBConnection();
    
    // Sprawdź czy baza istnieje
    $result = $conn->query("SHOW DATABASES LIKE 'sprawdziany'");
    if (!$result || $result->num_rows === 0) {
        echo "✗ Baza danych 'sprawdziany' nie istnieje!\n";
        echo "  → Najpierw zaimportuj database.sql\n";
        exit(1);
    }
    
    $conn->select_db('sprawdziany');
    
    // Generuj hashe dla haseł
    $passwords = [
        'nauczyciel' => 'nauczyciel123',
        'uczen' => 'uczen123'
    ];
    
    echo "Generowanie hashów haseł...\n";
    echo "────────────────────────────────────────────────────────────\n";
    
    foreach ($passwords as $username => $password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        echo "Użytkownik: $username\n";
        echo "Hasło: $password\n";
        echo "Hash: $hash\n\n";
        
        // Sprawdź czy użytkownik istnieje
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Aktualizuj hasło
            $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $updateStmt->bind_param("ss", $hash, $username);
            
            if ($updateStmt->execute()) {
                echo "✓ Hasło dla '$username' zostało zaktualizowane\n\n";
            } else {
                echo "✗ Błąd podczas aktualizacji hasła dla '$username': " . $updateStmt->error . "\n\n";
            }
            $updateStmt->close();
        } else {
            // Utwórz użytkownika jeśli nie istnieje
            $role = ($username === 'nauczyciel') ? 'nauczyciel' : 'uczen';
            $insertStmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $insertStmt->bind_param("sss", $username, $hash, $role);
            
            if ($insertStmt->execute()) {
                echo "✓ Użytkownik '$username' został utworzony\n\n";
            } else {
                echo "✗ Błąd podczas tworzenia użytkownika '$username': " . $insertStmt->error . "\n\n";
            }
            $insertStmt->close();
        }
        $stmt->close();
    }
    
    // Test logowania
    echo "\nTest logowania...\n";
    echo "────────────────────────────────────────────────────────────\n";
    
    foreach ($passwords as $username => $password) {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                echo "✓ Logowanie dla '$username' - DZIAŁA\n";
            } else {
                echo "✗ Logowanie dla '$username' - NIE DZIAŁA (hasło nie pasuje)\n";
            }
        } else {
            echo "✗ Użytkownik '$username' nie istnieje w bazie\n";
        }
        $stmt->close();
    }
    
    closeDBConnection($conn);
    
    echo "\n╔══════════════════════════════════════════════════════════╗\n";
    echo "║                    ZAKOŃCZONO                            ║\n";
    echo "╚══════════════════════════════════════════════════════════╝\n\n";
    echo "Teraz spróbuj zalogować się:\n";
    echo "  Nauczyciel: nauczyciel / nauczyciel123\n";
    echo "  Uczeń: uczen / uczen123\n";
    
} catch (Exception $e) {
    echo "✗ Błąd: " . $e->getMessage() . "\n";
    echo "\nSprawdź:\n";
    echo "  1. Czy MySQL działa\n";
    echo "  2. Czy baza danych 'sprawdziany' istnieje\n";
    echo "  3. Czy ustawienia w db.php są poprawne\n";
    exit(1);
}
?>

