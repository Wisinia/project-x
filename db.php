<?php
// Konfiguracja połączenia z bazą danych
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sprawdziany');

// Funkcja do połączenia z bazą danych
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Błąd połączenia z bazą danych: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        die("Błąd połączenia: " . $e->getMessage());
    }
}

// Funkcja do zamykania połączenia
function closeDBConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}
?>

