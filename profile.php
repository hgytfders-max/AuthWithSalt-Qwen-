<?php
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль</title>
</head>
<body>
    <h2>Добро пожаловать, <?= $username ?>!</h2>
    <p>Это закрытая зона, доступная только после авторизации.</p>
    <a href="logout.php">Выйти из аккаунта</a>
</body>