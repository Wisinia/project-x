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

// Obsługa CRUD pytań
$crudMessage = '';
$crudMessageType = '';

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
            $crudMessage = 'Pytanie zostało dodane pomyślnie!';
            $crudMessageType = 'success';
        } else {
            $crudMessage = 'Błąd podczas dodawania pytania: ' . $stmt->error;
            $crudMessageType = 'error';
        }
        $stmt->close();
    } elseif (isset($_POST['delete_question'])) {
        // Usuń pytanie
        $stmt = $conn->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->bind_param("i", $_POST['question_id']);
        if ($stmt->execute()) {
            $crudMessage = 'Pytanie zostało usunięte!';
            $crudMessageType = 'success';
        } else {
            $crudMessage = 'Błąd podczas usuwania pytania: ' . $stmt->error;
            $crudMessageType = 'error';
        }
        $stmt->close();
    }
}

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

// STATYSTYKI
// Średnia ocena w klasie
$statsResult = $conn->query("
    SELECT 
        COUNT(DISTINCT sa.user_id) as students_count,
        COUNT(sa.id) as total_answers,
        SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) as correct_answers,
        ROUND(AVG(CASE WHEN sa.selected_answer = q.correct_answer THEN 100 ELSE 0 END), 2) as avg_score
    FROM student_answers sa
    JOIN questions q ON sa.question_id = q.id
");
$stats = $statsResult->fetch_assoc();

// Które pytanie sprawiło największą trudność
$difficultyResult = $conn->query("
    SELECT 
        q.id,
        q.question_text,
        COUNT(sa.id) as total_answers,
        SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) as correct_answers,
        ROUND((SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) / COUNT(sa.id)) * 100, 2) as success_rate
    FROM questions q
    LEFT JOIN student_answers sa ON q.id = sa.question_id
    GROUP BY q.id, q.question_text
    ORDER BY success_rate ASC
");
$difficulty = [];
while ($row = $difficultyResult->fetch_assoc()) {
    $difficulty[] = $row;
}

// Wyniki uczniów z ocenami
$studentScores = [];
foreach ($students as $student) {
    $scoreResult = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) as correct
        FROM student_answers sa
        JOIN questions q ON sa.question_id = q.id
        WHERE sa.user_id = {$student['id']}
    ");
    if ($scoreRow = $scoreResult->fetch_assoc()) {
        $total = $scoreRow['total'];
        $correct = $scoreRow['correct'];
        $percentage = $total > 0 ? round(($correct / $total) * 100) : 0;
        
        // Określ ocenę
        $grade = '';
        if ($percentage >= 90) $grade = '5';
        elseif ($percentage >= 75) $grade = '4+';
        elseif ($percentage >= 70) $grade = '4';
        elseif ($percentage >= 60) $grade = '3+';
        elseif ($percentage >= 50) $grade = '3';
        else $grade = '2';
        
        $studentScores[$student['id']] = [
            'total' => $total,
            'correct' => $correct,
            'percentage' => $percentage,
            'grade' => $grade
        ];
    }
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <button class="dark-mode-toggle" onclick="toggleDarkMode()">🌙 Tryb ciemny</button>
    
    <div class="container">
        <div class="header">
            <h1>Panel Nauczyciela</h1>
            <p>Witaj, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
            <div>
                <a href="questions_editor.php" class="btn btn-secondary">📝 Edytor pytań</a>
                <a href="export_pdf.php" class="btn btn-secondary">📄 Eksport PDF</a>
                <a href="logout.php" class="btn btn-secondary">Wyloguj się</a>
            </div>
        </div>
        
        <?php if ($crudMessage): ?>
            <div class="message <?php echo $crudMessageType; ?>">
                <?php echo htmlspecialchars($crudMessage); ?>
            </div>
        <?php endif; ?>
        
        <!-- STATYSTYKI -->
        <div class="admin-container">
            <h2>📊 Statystyki w czasie rzeczywistym</h2>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Średnia ocena</h3>
                    <p class="stat-value"><?php echo $stats['avg_score'] ?? 0; ?>%</p>
                </div>
                <div class="stat-card">
                    <h3>Ukończonych testów</h3>
                    <p class="stat-value"><?php echo $stats['students_count'] ?? 0; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Poprawnych odpowiedzi</h3>
                    <p class="stat-value"><?php echo $stats['correct_answers'] ?? 0; ?>/<?php echo $stats['total_answers'] ?? 0; ?></p>
                </div>
            </div>
            
            <!-- Wykres trudności pytań -->
            <div class="chart-container">
                <h3>Trudność pytań (najtrudniejsze na górze)</h3>
                <canvas id="difficultyChart"></canvas>
            </div>
        </div>
        
        <!-- WYNIKI UCZNIÓW -->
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
                                <th>Wynik</th>
                                <th>Ocena</th>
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
                                    <td class="score-cell">
                                        <?php if (isset($studentScores[$student['id']])): ?>
                                            <?php echo $studentScores[$student['id']]['correct']; ?>/<?php echo $studentScores[$student['id']]['total']; ?>
                                            (<?php echo $studentScores[$student['id']]['percentage']; ?>%)
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="grade-cell">
                                        <?php if (isset($studentScores[$student['id']])): ?>
                                            <strong><?php echo $studentScores[$student['id']]['grade']; ?></strong>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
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
    
    <script>
        // Wykres trudności pytań
        const difficultyData = <?php echo json_encode($difficulty); ?>;
        const ctx = document.getElementById('difficultyChart');
        
        if (ctx && difficultyData.length > 0) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: difficultyData.map(q => 'Pytanie ' + q.id),
                    datasets: [{
                        label: 'Procent poprawnych odpowiedzi',
                        data: difficultyData.map(q => q.success_rate || 0),
                        backgroundColor: difficultyData.map(q => {
                            const rate = q.success_rate || 0;
                            if (rate >= 70) return 'rgba(40, 167, 69, 0.8)';
                            if (rate >= 50) return 'rgba(255, 193, 7, 0.8)';
                            return 'rgba(220, 53, 69, 0.8)';
                        }),
                        borderColor: difficultyData.map(q => {
                            const rate = q.success_rate || 0;
                            if (rate >= 70) return 'rgba(40, 167, 69, 1)';
                            if (rate >= 50) return 'rgba(255, 193, 7, 1)';
                            return 'rgba(220, 53, 69, 1)';
                        }),
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Poprawność: ' + context.parsed.y.toFixed(2) + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Tryb ciemny
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDark);
            event.target.textContent = isDark ? '☀️ Tryb jasny' : '🌙 Tryb ciemny';
        }
        
        // Załaduj tryb ciemny z localStorage
        if (localStorage.getItem('darkMode') === 'true') {
            document.body.classList.add('dark-mode');
            document.querySelector('.dark-mode-toggle').textContent = '☀️ Tryb jasny';
        }
    </script>
</body>
</html>
