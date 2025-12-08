<?php
session_start();
require_once 'db.php';

// Sprawdzenie czy użytkownik jest zalogowany
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Tylko nauczyciele mogą widzieć ten panel
if ($_SESSION['role'] !== 'nauczyciel') {
    header('Location: test.php');
    exit;
}

$conn = getDBConnection();

// Pobierz wszystkich uczniów
$studentsResult = $conn->query("
    SELECT u.id, u.username 
    FROM users u 
    WHERE u.role = 'uczen' 
    ORDER BY u.username
");
$students = [];
while ($row = $studentsResult->fetch_assoc()) {
    $students[] = $row;
}

// Pobierz wszystkie pytania
$questionsResult = $conn->query("SELECT * FROM questions ORDER BY id");
$questions = [];
while ($row = $questionsResult->fetch_assoc()) {
    $questions[] = $row;
}

// Pobierz wszystkie odpowiedzi uczniów
$answersResult = $conn->query("
    SELECT sa.user_id, sa.question_id, sa.selected_answer, sa.submitted_at
    FROM student_answers sa
    ORDER BY sa.user_id, sa.question_id
");
$answers = [];
while ($row = $answersResult->fetch_assoc()) {
    $answers[$row['user_id']][$row['question_id']] = $row;
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Nauczyciela - Wyniki</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Panel Nauczyciela</h1>
            <p>Witaj, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
            <a href="logout.php" class="btn btn-secondary">Wyloguj się</a>
        </div>
        
        <div class="admin-container">
            <h2>Wyniki sprawdzianów</h2>
            
            <?php if (empty($students)): ?>
                <p class="no-data">Brak uczniów w systemie.</p>
            <?php else: ?>
                <div class="results-table-wrapper">
                    <table class="results-table">
                        <thead>
                            <tr>
                                <th>Uczeń</th>
                                <?php foreach ($questions as $index => $question): ?>
                                    <th>Pytanie <?php echo $index + 1; ?></th>
                                <?php endforeach; ?>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td class="student-name"><?php echo htmlspecialchars($student['username']); ?></td>
                                    <?php 
                                    $allAnswered = true;
                                    foreach ($questions as $question): 
                                        $hasAnswer = isset($answers[$student['id']][$question['id']]);
                                        if (!$hasAnswer) {
                                            $allAnswered = false;
                                        }
                                        $selected = $hasAnswer ? $answers[$student['id']][$question['id']]['selected_answer'] : '-';
                                        $isCorrect = $hasAnswer && $selected === $question['correct_answer'];
                                    ?>
                                        <td class="answer-cell <?php echo $hasAnswer ? ($isCorrect ? 'correct' : 'incorrect') : 'no-answer'; ?>">
                                            <?php if ($hasAnswer): ?>
                                                <?php echo strtoupper($selected); ?>
                                                <?php if ($isCorrect): ?>
                                                    <span class="checkmark">✓</span>
                                                <?php else: ?>
                                                    <span class="cross">✗</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="no-answer-text">-</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="status-cell">
                                        <?php if ($allAnswered): ?>
                                            <span class="status-complete">Ukończony</span>
                                        <?php else: ?>
                                            <span class="status-incomplete">W trakcie</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="legend">
                    <h3>Legenda:</h3>
                    <ul>
                        <li><span class="legend-correct">Zielone tło</span> - Poprawna odpowiedź</li>
                        <li><span class="legend-incorrect">Czerwone tło</span> - Niepoprawna odpowiedź</li>
                        <li><span class="legend-no-answer">Szare tło</span> - Brak odpowiedzi</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

