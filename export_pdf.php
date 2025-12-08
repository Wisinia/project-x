<?php
session_start();
require_once 'db.php';

// Sprawdzenie czy użytkownik jest zalogowany i jest nauczycielem
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'nauczyciel') {
    header('Location: index.php');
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

// Pobierz odpowiedzi i oblicz wyniki
$results = [];
foreach ($students as $student) {
    $scoreStmt = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN sa.selected_answer = q.correct_answer THEN 1 ELSE 0 END) as correct
        FROM student_answers sa
        JOIN questions q ON sa.question_id = q.id
        WHERE sa.user_id = ?
    ");
    $scoreStmt->bind_param("i", $student['id']);
    $scoreStmt->execute();
    $scoreResult = $scoreStmt->get_result();
    $scoreRow = $scoreResult->fetch_assoc();
    $scoreStmt->close();
    
    // Sprawdź czy wynik został zwrócony (zabezpieczenie przed false)
    if ($scoreRow !== false && $scoreRow !== null) {
        $total = $scoreRow['total'] ?? 0;
        $correct = $scoreRow['correct'] ?? 0;
        $percentage = $total > 0 ? round(($correct / $total) * 100) : 0;
        
        // Określ ocenę
        $grade = '';
        if ($percentage >= 90) $grade = '5';
        elseif ($percentage >= 75) $grade = '4+';
        elseif ($percentage >= 70) $grade = '4';
        elseif ($percentage >= 60) $grade = '3+';
        elseif ($percentage >= 50) $grade = '3';
        else $grade = '2';
        
        $results[] = [
            'username' => $student['username'],
            'total' => $total,
            'correct' => $correct,
            'percentage' => $percentage,
            'grade' => $grade
        ];
    } else {
        // Jeśli nie ma wyników, dodaj pusty wpis
        $results[] = [
            'username' => $student['username'],
            'total' => 0,
            'correct' => 0,
            'percentage' => 0,
            'grade' => '-'
        ];
    }
}

closeDBConnection($conn);

// Generuj prosty HTML jako PDF (można użyć biblioteki jak TCPDF lub FPDF)
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Wyniki sprawdzianów - Eksport PDF</title>
    <style>
        @media print {
            body { margin: 0; padding: 20px; }
            .no-print { display: none; }
        }
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        h1 { color: #667eea; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #667eea;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .grade-5 { color: green; font-weight: bold; }
        .grade-4 { color: blue; font-weight: bold; }
        .grade-3 { color: orange; font-weight: bold; }
        .grade-2 { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer;">
            🖨️ Drukuj / Zapisz jako PDF
        </button>
        <a href="admin.php" style="margin-left: 10px; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;">
            ← Powrót
        </a>
    </div>
    
    <h1>Wyniki sprawdzianów</h1>
    <p><strong>Data wygenerowania:</strong> <?php echo date('d.m.Y H:i'); ?></p>
    
    <table>
        <thead>
            <tr>
                <th>Lp.</th>
                <th>Uczeń</th>
                <th>Poprawne odpowiedzi</th>
                <th>Wynik procentowy</th>
                <th>Ocena</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($results)): ?>
                <tr>
                    <td colspan="5" style="text-align: center;">Brak wyników</td>
                </tr>
            <?php else: ?>
                <?php foreach ($results as $index => $result): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($result['username']); ?></strong></td>
                        <td><?php echo $result['correct']; ?>/<?php echo $result['total']; ?></td>
                        <td><?php echo $result['percentage']; ?>%</td>
                        <td class="grade-<?php echo $result['grade'][0]; ?>"><?php echo $result['grade']; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if (!empty($results)): ?>
        <div style="margin-top: 30px;">
            <h2>Statystyki</h2>
            <p><strong>Liczba uczniów:</strong> <?php echo count($results); ?></p>
            <p><strong>Średnia ocena:</strong> 
                <?php 
                $avgPercentage = array_sum(array_column($results, 'percentage')) / count($results);
                echo round($avgPercentage, 2); 
                ?>%
            </p>
        </div>
    <?php endif; ?>
</body>
</html>

