<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("127.0.0.1", "root", "", "smart_semester");

if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

$email = "SB147@admin.com";
$name = "Snehasish Admin";
$plainPassword = "SNEHASISH_123";
$hash = password_hash($plainPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare("
    INSERT INTO users (name, email, password, role, photo, department, semester, is_active)
    VALUES (?, ?, ?, 'admin', NULL, NULL, NULL, 1)
    ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        password = VALUES(password),
        role = 'admin',
        photo = NULL,
        department = NULL,
        semester = NULL,
        is_active = 1
");

$stmt->bind_param("sss", $name, $email, $hash);

if (!$stmt->execute()) {
    die("Update failed: " . $stmt->error);
}

echo "<h2>Admin fixed successfully</h2>";
echo "Email: <b>SB147@admin.com</b><br>";
echo "Password: <b>SNEHASISH_123</b><br><br>";

echo "Generated hash:<br>";
echo "<textarea style='width:100%;height:80px;'>$hash</textarea>";

$stmt->close();
$conn->close();
