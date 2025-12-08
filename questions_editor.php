<?php
session_start();
require_once 'db.php';

// Sprawdzenie czy użytkownik jest zalogowany i jest nauczycielem
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'nauczyciel') {
    header('Location: index.php');
    exit;
}

$conn = getDBConnection();
$message = '';
$messageType = '';

// Obsługa CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_question'])) {
        // Dodaj pytanie
        $stmt = $conn->prepare("INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", 
            $_POST['question_text'],
            $_POST['option_a'],
            $_POST['option_b'],
            $_POST['option_c'],
            $_POST['option_d'],
            $_POST['correct_answer']
        );
        if ($stmt->execute()) {
            $message = 'Pytanie zostało dodane pomyślnie!';
            $messageType = 'success';
        } else {
            $message = 'Błąd podczas dodawania pytania: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    } elseif (isset($_POST['edit_question'])) {
        // Edytuj pytanie
        $stmt = $conn->prepare("UPDATE questions SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ? WHERE id = ?");
        $stmt->bind_param("ssssssi",
            $_POST['question_text'],
            $_POST['option_a'],
            $_POST['option_b'],
            $_POST['option_c'],
            $_POST['option_d'],
            $_POST['correct_answer'],
            $_POST['question_id']
        );
        if ($stmt->execute()) {
            $message = 'Pytanie zostało zaktualizowane!';
            $messageType = 'success';
        } else {
            $message = 'Błąd podczas aktualizacji pytania: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    } elseif (isset($_POST['delete_question'])) {
        // Usuń pytanie
        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->bind_param("i", $_POST['question_id']);
        if ($stmt->execute()) {
            $message = 'Pytanie zostało usunięte!';
            $messageType = 'success';
        } else {
            $message = 'Błąd podczas usuwania pytania: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Pobierz wszystkie pytania
$questionsResult = $conn->query("SELECT * FROM questions ORDER BY id");
$questions = [];
while ($row = $questionsResult->fetch_assoc()) {
    $questions[] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edytor Pytań - Panel Nauczyciela</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <button class="dark-mode-toggle" onclick="toggleDarkMode()">🌙 Tryb ciemny</button>
    
    <div class="container">
        <div class="header">
            <h1>📝 Edytor Pytań</h1>
            <div>
                <a href="admin.php" class="btn btn-secondary">← Powrót do panelu</a>
                <a href="logout.php" class="btn btn-secondary">Wyloguj się</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Formularz dodawania pytania -->
        <div class="admin-container">
            <h2>Dodaj nowe pytanie</h2>
            <form method="POST" action="" class="question-form">
                <div class="form-group">
                    <label for="question_text">Treść pytania:</label>
                    <textarea id="question_text" name="question_text" rows="3" required></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="option_a">Opcja A:</label>
                        <input type="text" id="option_a" name="option_a" required>
                    </div>
                    <div class="form-group">
                        <label for="option_b">Opcja B:</label>
                        <input type="text" id="option_b" name="option_b" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="option_c">Opcja C:</label>
                        <input type="text" id="option_c" name="option_c" required>
                    </div>
                    <div class="form-group">
                        <label for="option_d">Opcja D:</label>
                        <input type="text" id="option_d" name="option_d" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="correct_answer">Poprawna odpowiedź:</label>
                    <select id="correct_answer" name="correct_answer" required>
                        <option value="a">A</option>
                        <option value="b">B</option>
                        <option value="c">C</option>
                        <option value="d">D</option>
                    </select>
                </div>
                
                <button type="submit" name="add_question" class="btn btn-primary">Dodaj pytanie</button>
            </form>
        </div>
        
        <!-- Lista istniejących pytań -->
        <div class="admin-container">
            <h2>Istniejące pytania (<?php echo count($questions); ?>)</h2>
            
            <?php if (empty($questions)): ?>
                <p class="no-data">Brak pytań w bazie.</p>
            <?php else: ?>
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-edit-box">
                        <h3>Pytanie <?php echo $index + 1; ?> (ID: <?php echo $question['id']; ?>)</h3>
                        
                        <form method="POST" action="" class="question-edit-form">
                            <input type="hidden" name="question_id" value="<?php echo $question['id']; ?>">
                            
                            <div class="form-group">
                                <label>Treść pytania:</label>
                                <textarea name="question_text" rows="2" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Opcja A:</label>
                                    <input type="text" name="option_a" value="<?php echo htmlspecialchars($question['option_a']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Opcja B:</label>
                                    <input type="text" name="option_b" value="<?php echo htmlspecialchars($question['option_b']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Opcja C:</label>
                                    <input type="text" name="option_c" value="<?php echo htmlspecialchars($question['option_c']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Opcja D:</label>
                                    <input type="text" name="option_d" value="<?php echo htmlspecialchars($question['option_d']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Poprawna odpowiedź:</label>
                                <select name="correct_answer" required>
                                    <option value="a" <?php echo $question['correct_answer'] === 'a' ? 'selected' : ''; ?>>A</option>
                                    <option value="b" <?php echo $question['correct_answer'] === 'b' ? 'selected' : ''; ?>>B</option>
                                    <option value="c" <?php echo $question['correct_answer'] === 'c' ? 'selected' : ''; ?>>C</option>
                                    <option value="d" <?php echo $question['correct_answer'] === 'd' ? 'selected' : ''; ?>>D</option>
                                </select>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="edit_question" class="btn btn-primary">Zapisz zmiany</button>
                                <button type="submit" name="delete_question" class="btn btn-danger" onclick="return confirm('Czy na pewno chcesz usunąć to pytanie?');">Usuń</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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

