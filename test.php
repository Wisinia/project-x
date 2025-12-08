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
            $message = 'Odpowiedzi zostały zapisane pomyślnie!';
            $messageType = 'success';
        } else {
            $message = 'Wystąpił błąd podczas zapisywania odpowiedzi.';
            $messageType = 'error';
        }
    } else {
        $message = 'Proszę odpowiedzieć na wszystkie pytania.';
        $messageType = 'error';
    }
}

// Pobierz pytania
$questionsResult = $conn->query("SELECT * FROM questions ORDER BY id");
$questions = [];
while ($row = $questionsResult->fetch_assoc()) {
    $questions[] = $row;
}

// Sprawdź czy użytkownik już odpowiedział
$answeredResult = $conn->query("SELECT question_id, selected_answer FROM student_answers WHERE user_id = " . $_SESSION['user_id']);
$answered = [];
while ($row = $answeredResult->fetch_assoc()) {
    $answered[$row['question_id']] = $row['selected_answer'];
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
            <p>Proszę odpowiedzieć na wszystkie pytania i kliknąć "Wyślij".</p>
            
            <form method="POST" action="">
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
                    <button type="submit" name="submit_answers" class="btn btn-primary">Wyślij odpowiedzi</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

