<?php
// Skrypt do generowania hashów haseł
// Uruchom: php generate_passwords.php

$passwords = [
    'nauczyciel123' => password_hash('nauczyciel123', PASSWORD_BCRYPT),
    'uczen123' => password_hash('uczen123', PASSWORD_BCRYPT)
];

echo "Wygenerowane hashe:\n\n";
foreach ($passwords as $password => $hash) {
    echo "$password: $hash\n";
}

echo "\nSQL INSERT:\n\n";
echo "INSERT INTO users (username, password, role) VALUES\n";
echo "('nauczyciel', '" . $passwords['nauczyciel123'] . "', 'nauczyciel'),\n";
echo "('uczen', '" . $passwords['uczen123'] . "', 'uczen');\n";
?>

