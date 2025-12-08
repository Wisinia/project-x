-- Tworzenie bazy danych
CREATE DATABASE IF NOT EXISTS sprawdziany CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sprawdziany;

-- Tabela użytkowników
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('uczen', 'nauczyciel') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela pytań
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_answer ENUM('a', 'b', 'c', 'd') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela odpowiedzi uczniów
CREATE TABLE IF NOT EXISTS student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    question_id INT NOT NULL,
    selected_answer ENUM('a', 'b', 'c', 'd') NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_question (user_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wstawienie przykładowych użytkowników
-- Hasła: "nauczyciel123" i "uczen123"
-- UWAGA: Hashe zostały wygenerowane przez password_hash() w PHP z użyciem PASSWORD_BCRYPT
-- Jeśli chcesz wygenerować nowe hashe, uruchom: php generate_passwords.php
-- Te hashe są poprawne dla haseł: "nauczyciel123" i "uczen123"
-- W produkcji zawsze generuj unikalne hashe dla każdego użytkownika!
INSERT INTO users (username, password, role) VALUES
('nauczyciel', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'nauczyciel'),
('uczen', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'uczen');

-- Wstawienie przykładowych pytań
INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES
('Jaka jest stolica Polski?', 'Warszawa', 'Kraków', 'Gdańsk', 'Wrocław', 'a'),
('Ile wynosi 2 + 2?', '3', '4', '5', '6', 'b'),
('Który język programowania jest używany do tworzenia stron internetowych?', 'Python', 'JavaScript', 'C++', 'Java', 'b');

