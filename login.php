<?php
session_start();
require 'db.php';

// Если пользователь уже авторизован, редиректим в профиль
if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit;
}

$error = '';
$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Заполните все поля!';
    } else {
        // Ищем пользователя по email
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // password_verify сам достает соль из $user['password_hash'] и проверяет пароль
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // Фиксируем сессию и перегенерируем ID (защита от фиксации сессии)
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            header("Location: profile.php");
            exit;
        } else {
            // Намеренно не уточняем, что именно неверно (email или пароль) в целях безопасности
            $error = 'Неверный email или пароль!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
</head>
<body>
    <h2>Вход в систему</h2>
    <?php if ($msg === 'registered'): ?>
        <p style="color:green;">Вы успешно зарегистрированы! Теперь войдите.</p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Пароль" required><br><br>
        <button type="submit">Войти</button>
    </form>
    <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</body>
</html>