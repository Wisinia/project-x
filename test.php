<?php
session_start();
require_once 'db.php';

// Sprawdzenie czy użytkownik jest zalogowany
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Tylko uczniowie mogą widzieć ten panel
if ($_SESSION['role'] !== 'uczen') {
    header('Location: admin.php');
    exit;
}

$conn = getDBConnection();
$message = '';
$messageType = '';

// Obsługa wysłania odpowiedzi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answers'])) {
    $user_id = $_SESSION['user_id'];
    $allSubmitted = true;
    
    // Pobierz wszystkie pytania
    $questionsResult = $conn->query("SELECT id FROM questions");
    $questions = [];
    while ($row = $questionsResult->fetch_assoc()) {
        $questions[] = $row['id'];
    }
    
    // Sprawdź czy wszystkie odpowiedzi zostały zaznaczone
    foreach ($questions as $question_id) {
        if (!isset($_POST['question_' . $question_id])) {
            $allSubmitted = false;
            break;
        }
    }
    
    if ($allSubmitted) {
        // Usuń poprzednie odpowiedzi użytkownika (jeśli istnieją)
        $deleteStmt = $conn->prepare("DELETE FROM student_answers WHERE user_id = ?");
        $deleteStmt->bind_param("i", $user_id);
        $deleteStmt->execute();
        $deleteStmt->close();
        
        // Zapisz nowe odpowiedzi
        $insertStmt = $conn->prepare("INSERT INTO student_answers (user_id, question_id, selected_answer) VALUES (?, ?, ?)");
        $success = true;
        
        foreach ($questions as $question_id) {
            $selected_answer = $_POST['question_' . $question_id];
            if (!in_array($selected_answer, ['a', 'b', 'c', 'd'])) {
                $success = false;
                break;
            }
            $insertStmt->bind_param("iis", $user_id, $question_id, $selected_answer);
            if (!$insertStmt->execute()) {
                $success = false;
                break;
            }
        }
        
        $insertStmt->close();
        
        if ($success) {
            // Oblicz wynik (automatyczne sprawdzanie)
            $scoreStmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) as correct
                FROM student_answers sa
                JOIN questions q ON sa.question_id = q.id
                WHERE sa.user_id = ?
            ");
            $scoreStmt->bind_param("i", $user_id);
            $scoreStmt->execute();
            $scoreResult = $scoreStmt->get_result();
            $scoreRow = $scoreResult->fetch_assoc();
            $scoreStmt->close();
            
            // Sprawdź czy wynik został zwrócony (zabezpieczenie przed false)
            if ($scoreRow !== false && $scoreRow !== null) {
                $totalQuestions = $scoreRow['total'] ?? 0;
                $correctAnswers = $scoreRow['correct'] ?? 0;
            } else {
                $totalQuestions = 0;
                $correctAnswers = 0;
            }
            $percentage = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100) : 0;
            
            // Określ ocenę
            $grade = '';
            if ($percentage >= 90) $grade = '5 (Bardzo dobry)';
            elseif ($percentage >= 75) $grade = '4+ (Dobry plus)';
            elseif ($percentage >= 70) $grade = '4 (Dobry)';
            elseif ($percentage >= 60) $grade = '3+ (Dostateczny plus)';
            elseif ($percentage >= 50) $grade = '3 (Dostateczny)';
            else $grade = '2 (Niedostateczny)';
            
            $message = "Odpowiedzi zostały zapisane! Wynik: $correctAnswers/$totalQuestions ($percentage%) - Ocena: $grade";
            $messageType = 'success';
            $testCompleted = true; // Oznacz test jako ukończony
        } else {
            $message = 'Wystąpił błąd podczas zapisywania odpowiedzi.';
            $messageType = 'error';
        }
    } else {
        $message = 'Proszę odpowiedzieć na wszystkie pytania.';
        $messageType = 'error';
    }
}

// Sprawdź czy uczeń już ukończył test (BLOKADA PO JEDNYM PODEJŚCIU)
$checkCompleted = $conn->prepare("SELECT COUNT(*) as count FROM student_answers WHERE user_id = ?");
$checkCompleted->bind_param("i", $_SESSION['user_id']);
$checkCompleted->execute();
$completedResult = $checkCompleted->get_result();
$completedRow = $completedResult->fetch_assoc();
$testCompleted = $completedRow['count'] > 0;
$checkCompleted->close();

// Pobierz pytania W LOSOWEJ KOLEJNOŚCI
$questionsResult = $conn->query("SELECT * FROM questions ORDER BY RAND()");
$questions = [];
while ($row = $questionsResult->fetch_assoc()) {
    $questions[] = $row;
}

// Sprawdź czy użytkownik już odpowiedział (tylko do wyświetlenia, jeśli test nie został ukończony)
$answered = [];
if (!$testCompleted) {
    $answeredStmt = $conn->prepare("SELECT question_id, selected_answer FROM student_answers WHERE user_id = ?");
    $answeredStmt->bind_param("i", $_SESSION['user_id']);
    $answeredStmt->execute();
    $answeredResult = $answeredStmt->get_result();
    while ($row = $answeredResult->fetch_assoc()) {
        $answered[$row['question_id']] = $row['selected_answer'];
    }
    $answeredStmt->close();
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sprawdzian - Panel Ucznia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <button class="dark-mode-toggle" onclick="toggleDarkMode()">🌙 Tryb ciemny</button>
    <div class="container">
        <div class="header">
            <h1>Panel Ucznia</h1>
            <p>Witaj, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
            <a href="logout.php" class="btn btn-secondary">Wyloguj się</a>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="test-container">
            <h2>Sprawdzian</h2>
            
            <?php if ($testCompleted): ?>
                <div class="message success">
                    <h3>✓ Test został już ukończony!</h3>
                    <p>Nie możesz ponownie rozwiązywać tego sprawdzianu.</p>
                    <p>Twój wynik został zapisany i jest widoczny dla nauczyciela.</p>
                </div>
            <?php else: ?>
                <div class="test-info">
                    <p>Proszę odpowiedzieć na wszystkie pytania i kliknąć "Wyślij".</p>
                    <div class="timer-container">
                        <div class="timer" id="timer">
                            <span class="timer-label">Pozostały czas:</span>
                            <span class="timer-value" id="timerValue">10:00</span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="" id="testForm">
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-box">
                        <h3>Pytanie <?php echo $index + 1; ?>:</h3>
                        <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>
                        
                        <div class="options">
                            <label class="option">
                                <input type="radio" name="question_<?php echo $question['id']; ?>" value="a" 
                                    <?php echo (isset($answered[$question['id']]) && $answered[$question['id']] === 'a') ? 'checked' : ''; ?> required>
                                <span>A) <?php echo htmlspecialchars($question['option_a']); ?></span>
                            </label>
                            
                            <label class="option">
                                <input type="radio" name="question_<?php echo $question['id']; ?>" value="b"
                                    <?php echo (isset($answered[$question['id']]) && $answered[$question['id']] === 'b') ? 'checked' : ''; ?> required>
                                <span>B) <?php echo htmlspecialchars($question['option_b']); ?></span>
                            </label>
                            
                            <label class="option">
                                <input type="radio" name="question_<?php echo $question['id']; ?>" value="c"
                                    <?php echo (isset($answered[$question['id']]) && $answered[$question['id']] === 'c') ? 'checked' : ''; ?> required>
                                <span>C) <?php echo htmlspecialchars($question['option_c']); ?></span>
                            </label>
                            
                            <label class="option">
                                <input type="radio" name="question_<?php echo $question['id']; ?>" value="d"
                                    <?php echo (isset($answered[$question['id']]) && $answered[$question['id']] === 'd') ? 'checked' : ''; ?> required>
                                <span>D) <?php echo htmlspecialchars($question['option_d']); ?></span>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                    <div class="form-actions">
                        <button type="submit" name="submit_answers" class="btn btn-primary" id="submitBtn">Wyślij odpowiedzi</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Licznik czasu (10 minut = 600 sekund)
        let timeLeft = 600; // 10 minut w sekundach
        const timerElement = document.getElementById('timerValue');
        const testForm = document.getElementById('testForm');
        const submitBtn = document.getElementById('submitBtn');
        
        function updateTimer() {
            if (timeLeft <= 0) {
                // Automatyczne wysłanie formularza po upływie czasu
                if (testForm && !document.querySelector('.message.success')) {
                    alert('Czas minął! Formularz zostanie automatycznie wysłany.');
                    testForm.submit();
                }
                return;
            }
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            // Zmień kolor gdy zostaje mało czasu
            if (timeLeft <= 60) {
                timerElement.style.color = '#dc3545';
                timerElement.style.fontWeight = 'bold';
            }
            
            timeLeft--;
        }
        
        // Wykrywanie nieaktywności (zmiana zakładki)
        let isPageVisible = true;
        
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                isPageVisible = false;
                console.log('Uczeń przełączył kartę');
                // Możesz dodać ostrzeżenie
                if (confirm('Wykryto zmianę zakładki! Czy chcesz kontynuować test?')) {
                    isPageVisible = true;
                }
            } else {
                isPageVisible = true;
            }
        });
        
        // Zapobiegaj przypadkowemu zamknięciu strony
        window.addEventListener('beforeunload', function(e) {
            if (testForm && !document.querySelector('.message.success')) {
                e.preventDefault();
                e.returnValue = 'Czy na pewno chcesz opuścić stronę? Twoje odpowiedzi mogą zostać utracone.';
                return e.returnValue;
            }
        });
        
        // Uruchom timer jeśli formularz istnieje
        if (testForm) {
            setInterval(updateTimer, 1000);
            updateTimer(); // Pierwsze wywołanie
        }
        
        // Tryb ciemny
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDark);
            event.target.textContent = isDark ? '☀️ Tryb jasny' : '🌙 Tryb ciemny';
        }
        
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
            const toggleBtn = document.querySelector('.dark-mode-toggle');
            if (toggleBtn) toggleBtn.textContent = '☀️ Tryb jasny';
        }
    </script>
</body>
</html>

