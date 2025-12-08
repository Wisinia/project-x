<?php
session_start();
require_once 'db.php';

// Przekierowanie jeśli użytkownik jest już zalogowany
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'nauczyciel') {
        header('Location: admin.php');
    } else {
        header('Location: test.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Proszę wypełnić wszystkie pola';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Weryfikacja hasła
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                if ($user['role'] === 'nauczyciel') {
                    header('Location: admin.php');
                } else {
                    header('Location: test.php');
                }
                exit;
            } else {
                $error = 'Nieprawidłowa nazwa użytkownika lub hasło. Uruchom fix_passwords.php aby naprawić hasła.';
            }
        } else {
            $error = 'Użytkownik nie istnieje. Upewnij się, że zaimportowałeś database.sql.';
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie - System Sprawdzianów</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <button class="dark-mode-toggle" onclick="toggleDarkMode()">🌙 Tryb ciemny</button>
    <div class="container">
        <div class="login-box">
            <h1>System Sprawdzianów</h1>
            <h2>Logowanie</h2>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Nazwa użytkownika:</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Hasło:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Zaloguj się</button>
            </form>
            
            <div class="info-box">
                <p><strong>Przykładowe konta:</strong></p>
                <p>Nauczyciel: <code>nauczyciel</code> / <code>nauczyciel123</code></p>
                <p>Uczeń: <code>uczen</code> / <code>uczen123</code></p>
            </div>
        </div>
    </div>
    
    <script>
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDark);
            event.target.textContent = isDark ? '☀️ Tryb jasny' : '🌙 Tryb ciemny';
        }
        
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
            document.querySelector('.dark-mode-toggle').textContent = '☀️ Tryb jasny';
        }
    </script>
</body>
</html>

