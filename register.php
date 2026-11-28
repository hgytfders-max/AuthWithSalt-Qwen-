<?php
session_start();
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Базовая валидация
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Заполните все поля!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный формат email!';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов!';
    } else {
        // Проверяем, нет ли уже такого email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким email уже существует!';
        } else {
            // ГЛАВНОЕ: Хэширование пароля (соль генерируется автоматически!)
            // PASSWORD_DEFAULT на данный момент использует алгоритм Bcrypt
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Вставляем в БД через подготовленный запрос (защита от SQL-инъекций)
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $password_hash])) {
                header("Location: login.php?msg=registered");
                exit;
            } else {
                $error = 'Ошибка при регистрации. Попробуйте позже.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
</head>
<body>
    <h2>Регистрация</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    
    <form method="POST" action="register.php">
        <input type="text" name="username" placeholder="Имя" required><br><br>
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Пароль" required><br><br>
        <button type="submit">Зарегистрироваться</button>
    </form>
    <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
</body>
</html>